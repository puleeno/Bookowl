<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\ContextLoader;

use PrestoWorld\Modules\ContextBuilder\BlockRegistry;
use PrestoWorld\Modules\ContextBuilder\ContextLoader as BaseContextLoader;
use PrestoWorld\Modules\ContextBuilder\ContextType;

/**
 * BookPressContextLoader — extends ContextLoader to support multi-tenant
 * sub-site rendering. Each sub-site can have its own theme/layout, resolved
 * from the bookpress_subsites table.
 */
final class BookPressContextLoader
{
    public function __construct(
        private BlockRegistry $registry,
        private BaseContextLoader $baseLoader,
        private ContextType $bookPressContextType,
    ) {}

    /**
     * Render a BookPress sub-site page with theme/layout from storage.
     *
     * @param string $subsiteId
     * @param string $pageType Context page type (home, catalog, vouchers, about)
     * @param array<string, mixed> $data
     * @return string
     */
    public function renderSubsite(string $subsiteId, string $pageType, array $data = []): string
    {
        $layoutPath = $this->resolveSubsiteLayout($subsiteId, $pageType);
        $canvasPath = $this->resolveSubsiteCanvas($subsiteId);

        ob_start();
        include $canvasPath;
        $html = (string) ob_get_clean();

        $theme = isset($data['theme']) && is_string($data['theme']) ? $data['theme'] : 'amber';
        $this->applyThemeStyles($html, $theme);

        return $html;
    }

    /**
     * Resolve layout path for a specific sub-site and page type.
     * Priority: storage/user-edited → theme default → fallback.
     *
     * @return string|null
     */
    public function resolveSubsiteLayout(string $subsiteId, string $pageType): ?string
    {
        $themeDir = $this->resolveThemeDir($subsiteId);

        $paths = [
            "bookpress/subsites/{$subsiteId}/layouts/{$pageType}.html",
            "bookpress/subsites/{$subsiteId}/layout.html",
            "bookpress/{$pageType}.html",
        ];

        foreach ($paths as $path) {
            $fullPath = $this->baseLoader->supports($path)
                ? $this->resolveFull($path, $themeDir)
                : null;
            if ($fullPath !== null && is_file($fullPath)) {
                return $fullPath;
            }
        }

        return $themeDir !== '' ? $themeDir . '/templates/bookpress/' . $pageType . '.html' : null;
    }

    /**
     * Resolve canvas template for a sub-site.
     *
     * @return string
     */
    public function resolveSubsiteCanvas(string $subsiteId): string
    {
        $themeDir = $this->resolveThemeDir($subsiteId);

        $paths = [
            "bookpress/subsites/{$subsiteId}/template-canvas.php",
            'templates/bookpress/template-canvas.php',
            'templates/template-canvas.php',
        ];

        foreach ($paths as $path) {
            $fullPath = $themeDir !== '' ? $themeDir . '/' . $path : null;
            if ($fullPath !== null && is_file($fullPath)) {
                return $fullPath;
            }

            $localPath = __DIR__ . '/../Views/Routes/' . $path;
            if (is_file($localPath)) {
                return $localPath;
            }
        }

        return __DIR__ . '/../Views/Routes/template-canvas.php';
    }

    public function resolveThemeDir(string $subsiteId): string
    {
        $themeDir = getenv('PW_THEME_DIR');

        if ($themeDir && is_dir($themeDir)) {
            return $themeDir;
        }

        $basePath = dirname(__DIR__, 3);

        return $basePath . '/content/themes/' . 'bookpress';
    }

    private function resolveFull(string $template, string $themeDir): ?string
    {
        if ($themeDir !== '') {
            $candidates = [
                $themeDir . '/templates/' . $template,
                $themeDir . '/' . $template,
            ];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function applyThemeStyles(string &$html, string $theme): void
    {
        $themeClasses = [
            'amber' => 'theme-amber',
            'blue' => 'theme-blue',
            'emerald' => 'theme-emerald',
            'rose' => 'theme-rose',
            'dark' => 'theme-dark',
        ];

        $class = $themeClasses[$theme] ?? 'theme-amber';
        $html = str_replace('<body', '<body class="' . $class . '"', $html);
    }
}
