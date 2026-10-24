<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\ContextLoader;

use PrestoWorld\Modules\ContextBuilder\BlockRegistry;
use PrestoWorld\Modules\ContextBuilder\ContextLoader as BaseContextLoader;
use PrestoWorld\Modules\ContextBuilder\ContextType;

/**
 * OwlPressContextLoader — renders the single OwlPress distribution page using
 * the gutenberg-core context loader architecture (shared with BookPress).
 *
 * SINGLE-INSTANCE: Chỉ có duy nhất 1 OwlPress cho toàn hệ thống, thuộc sở
 * hữu của `root`. Không có khái niệm subsite/multi-tenant như BookPress.
 *
 * Layout được load/save qua flat file .html (STORAGE → THEME → fallback),
 * render đi qua BlockRenderer/BlockParser của vendor/prestoworld/gutenberg-core.
 *
 * Chỉ cho phép `root` role thao tác (edit/save layout, chọn theme).
 */
final class OwlPressContextLoader
{
    public function __construct(
        private BlockRegistry $registry,
        private BaseContextLoader $baseLoader,
        private ContextType $owlPressContextType,
    ) {}

    /**
     * Render the single OwlPress page with theme/layout from storage.
     *
     * @param string $pageType Context page type (home, catalog, about, distribution)
     * @param array<string, mixed> $data
     * @return string
     */
    public function renderPage(string $pageType, array $data = []): string
    {
        $themeDir = getenv('PW_THEME_DIR');
        if (!is_string($themeDir) || $themeDir === '' || !is_dir($themeDir)) {
            $themeDir = dirname(__DIR__, 3) . '/content/themes/' . ($data['theme'] ?? 'amber');
        }

        // Switch theme dir cho OwlPress site duy nhất này.
        $this->baseLoader->setThemeDir($themeDir);

        $theme = isset($data['theme']) && is_string($data['theme']) ? $data['theme'] : 'timeless';
        $contextTypeName = 'owlpress_' . $pageType;

        $contextType = new ContextType(
            $contextTypeName,
            'OwlPress ' . ucfirst($pageType),
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        );

        $layout = $this->baseLoader->loadLayout($contextType);

        if ($layout !== []) {
            return $this->baseLoader->render($contextType, array_merge($data, [
                'theme' => $theme,
                'regions' => $layout,
            ]));
        }

        $templatePath = $this->resolveTemplatePath($pageType, $themeDir);
        if ($templatePath !== null) {
            return $this->baseLoader->renderTemplate($templatePath, array_merge($data, [
                'theme' => $theme,
            ]));
        }

        $canvasPath = $this->resolveCanvasPath($themeDir);
        ob_start();
        include $canvasPath;
        $html = (string) ob_get_clean();

        $this->applyThemeStyles($html, $theme);

        return $html;
    }

    /**
     * Save layout (layout.html) cho OwlPress page type vào STORAGE.
     * Chỉ gọi được khi user có role `root`.
     *
     * @param array<string, array<array<string, mixed>>> $layout
     */
    public function saveLayout(string $pageType, array $layout): bool
    {
        $contextType = new ContextType(
            'owlpress_' . $pageType,
            'OwlPress ' . ucfirst($pageType),
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        );

        return $this->baseLoader->saveLayout($contextType, $layout);
    }

    /**
     * Load layout (layout.html) cho OwlPress page type.
     *
     * @return array<string, array<array<string, mixed>>>
     */
    public function getLayout(string $pageType): array
    {
        $contextType = new ContextType(
            'owlpress_' . $pageType,
            'OwlPress ' . ucfirst($pageType),
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        );

        return $this->baseLoader->loadLayout($contextType);
    }

    /**
     * Kiểm tra xem current user có phải `root` không (chỉ root được thao tác OwlPress).
     */
    public static function isRoot(): bool
    {
        if (!function_exists('wp_get_current_user')) {
            return false;
        }

        $user = wp_get_current_user();
        if ($user->ID === 0) {
            return false;
        }

        return in_array('root', (array) $user->roles, true) || (string) ($user->user_login ?? '') === 'root';
    }

    protected function resolveTemplatePath(string $pageType, string $themeDir): ?string
    {
        $candidates = [
            $themeDir . '/templates/owlpress_' . $pageType . '/render.php',
            $themeDir . '/templates/owlpress/' . $pageType . '.html',
            $themeDir . '/templates/owlpress_' . $pageType . '.html',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function resolveCanvasPath(string $themeDir): string
    {
        $paths = [
            $themeDir . '/templates/owlpress/template-canvas.php',
            $themeDir . '/templates/template-canvas.php',
            __DIR__ . '/../Views/Routes/template-canvas.php',
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return __DIR__ . '/../Views/Routes/template-canvas.php';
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
