<?php

declare(strict_types=1);

namespace App\Services\Frontend;

/**
 * Minimal PHP view renderer for the BookOwl SSR frontend.
 *
 * Templates live in resources/views/frontend and receive the renderer as
 * `$view` plus any extracted data. No framework view engine is involved —
 * plain `require` inside an output buffer.
 */
final class BookowlView
{
    /** @var array<string, string>|null */
    private ?array $icons = null;

    public function __construct(
        private readonly string $basePath,
    ) {}

    /**
     * Render a template (path relative to resources/views/frontend, no ".php").
     *
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $file = $this->basePath . '/' . ltrim($template, '/') . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException("BookowlView: template not found [{$file}]");
        }

        $view = $this;
        extract($data, EXTR_SKIP);

        ob_start();
        try {
            require $file;
        } finally {
            $output = (string) ob_get_clean();
        }

        return $output;
    }

    /**
     * Render a partial under resources/views/frontend/partials.
     *
     * @param array<string, mixed> $data
     */
    public function partial(string $name, array $data = []): string
    {
        return $this->render('partials/' . $name, $data);
    }

    /**
     * Render a Lucide icon SVG with extra classes injected into its class attribute.
     */
    public function icon(string $name, string $class = ''): string
    {
        $svg = $this->icons()[$name] ?? null;

        if ($svg === null) {
            return '';
        }

        if ($class !== '') {
            $svg = (string) preg_replace(
                '/class="([^"]*)"/',
                'class="$1 ' . htmlspecialchars($class, ENT_QUOTES) . '"',
                $svg,
                1,
            );
        }

        return $svg;
    }

    /**
     * HTML-escape helper for templates.
     */
    public function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @return array<string, string>
     */
    private function icons(): array
    {
        if ($this->icons !== null) {
            return $this->icons;
        }

        $file = $this->basePath . '/icons.php';
        $loaded = is_file($file) ? require $file : [];

        $icons = [];
        if (is_array($loaded)) {
            foreach ($loaded as $name => $svg) {
                if (is_string($name) && is_string($svg)) {
                    $icons[$name] = $svg;
                }
            }
        }

        $this->icons = $icons;

        return $this->icons;
    }
}
