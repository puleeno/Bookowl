<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\ContextLoader;

use PrestoWorld\Core\AssetManager;
use PrestoWorld\Gutenberg\Gutenberg;
use PrestoWorld\Gutenberg\Kernel\Kernel;
use PrestoWorld\Gutenberg\Contracts\ParserInterface;
use Witals\Framework\Contracts\Container;
use PrestoWorld\Modules\BookPress\Contracts\BookPressTemplateRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\ContextBuilder\BlockRegistry;
use PrestoWorld\Modules\ContextBuilder\ContextLoader as BaseContextLoader;
use PrestoWorld\Modules\ContextBuilder\ContextType;

/**
 * BookPressContextLoader — renders BookPress sub-site pages using the
 * gutenberg-core context loader architecture.
 *
 * MULTI-TENANCY: 1 store owner có nhiều BookPress subsites. Mỗi subsite
 * (được định danh bởi $subsiteId) thuộc về 1 store owner và có theme
 * WordPress riêng, layout riêng (STORAGE → THEME → fallback).
 *
 * Layout được load/save qua flat file .html (STORAGE → THEME → fallback),
 * render đi qua BlockRenderer/BlockParser của vendor/prestoworld/gutenberg-core.
 *
 * Mỗi subsite có thể chọn theme WordPress riêng (qua ThemeRepository),
 * theme directory được set động qua setThemeDir() trước khi render.
 */
final class BookPressContextLoader
{
    public function __construct(
        private BlockRegistry $registry,
        private BaseContextLoader $baseLoader,
        private ContextType $bookPressContextType,
        private ?ThemeRepositoryInterface $themeRepository = null,
        private ?Kernel $kernel = null,
        private ?Container $container = null,
        private ?ParserInterface $blockParser = null,
    ) {}

    /**
     * Render a BookPress sub-site page with theme/layout from storage.
     *
     * Resolve order: storage/user-edited layout → theme default → fallback canvas.
     * Render engine: gutenberg-core BlockRenderer + BlockParser.
     *
     * @param string $subsiteId BookPress subsite id (định danh 1 subsite của 1 store owner)
     * @param string $pageType Context page type (home, catalog, vouchers, about)
     * @param array<string, mixed> $data
     * @return string
     */
    public function renderSubsite(string $subsiteId, string $pageType, array $data = []): string
    {
        $themeDir = $this->resolveThemeDir($subsiteId);
        $themeSlug = basename($themeDir);

        // Switch theme dir cho subsite này (per-subsite theme).
        $this->baseLoader->setThemeDir($themeDir);

        $previousTemplateRepo = $this->kernel?->renderContext()->get('template_repository');

        // Re-key the gutenberg kernel's TemplateRepository/PatternRegistry to
        // the same theme dir. The kernel is a singleton booted once with a
        // fixed themeDir, so without this the kernel's sources stay pointed at
        // the boot-time theme and template-part/pattern blocks resolve to
        // nothing (the observed blank page).
        if ($this->kernel !== null) {
            $this->kernel->setThemeDir($themeDir);
            $dbTemplates = $this->templateRepository();
            if ($dbTemplates !== null) {
                $this->kernel->renderContext()->set(
                    'template_repository',
                    new \PrestoWorld\Gutenberg\Templates\TemplateRepository(
                        new BookPressGutenbergTemplateSource(
                            $subsiteId,
                            $themeSlug,
                            $themeDir,
                            $dbTemplates,
                        )
                    ),
                );
            }
        }

        try {
            $theme = isset($data['theme']) && is_string($data['theme']) ? $data['theme'] : 'amber';
            $contextType = $this->contextType($subsiteId, $pageType);

            // 1. Database -> subsite_id -> theme -> template (highest priority for BookPress Gutenberg)
            $dbHtml = $this->renderDatabaseTemplate($subsiteId, $themeSlug, $pageType, $themeDir, array_merge($data, [
                'theme' => $theme,
            ]));

            if ($dbHtml !== null) {
                $html = $this->wrapWithCanvas($dbHtml, $subsiteId, $pageType, $data);
            } else {
                // 2. Legacy layout.html override (SiteLayoutController) if present.
                $layout = $this->baseLoader->loadLayout($contextType);

                if ($layout !== []) {
                    $html = $this->baseLoader->render($contextType, array_merge($data, [
                        'theme' => $theme,
                        'regions' => $layout,
                    ]));
                } else {
                    // 3. Default theme template: themes/<theme name>/templates/<template>.html
                    // Pass absolute path so global storage/contexts/ never leaks across BookPress subsites.
                    $templatePath = $this->resolveTemplatePath($pageType, $themeDir);
                    if ($templatePath !== null) {
                        $fullThemePath = $themeDir . '/templates/' . $templatePath;
                        $html = $this->baseLoader->renderTemplate($fullThemePath, array_merge($data, [
                            'theme' => $theme,
                        ]));

                        $html = $this->wrapWithCanvas($html, $subsiteId, $pageType, $data);
                    } else {
                        // 4. Final fallback: legacy canvas include.
                        $canvasPath = $this->resolveSubsiteCanvas($subsiteId);
                        ob_start();
                        $BP_HEAD_CSS = $this->collectHeadCss();
                        $BP_ADMIN_BAR = $this->renderAdminBar($subsiteId, $pageType);
                        include $canvasPath;
                        $html = (string) ob_get_clean();
                    }
                }
            }

            // Always substitute {{ VAR }} placeholders and apply theme styles.
            $html = $this->substitutePlaceholders($html, $data);
            $this->applyThemeStyles($html, $theme);

            return $html;
        } finally {
            if ($this->kernel !== null && $previousTemplateRepo !== null) {
                $this->kernel->renderContext()->set('template_repository', $previousTemplateRepo);
            }
        }
    }

    private function substitutePlaceholders(string $html, array $data): string
    {
        $replacements = [];

        foreach ($data as $key => $value) {
            if (is_string($value) || is_int($value) || is_float($value)) {
                $replacements['{{ ' . $key . ' }}'] = (string) $value;
            } elseif (is_array($value)) {
                foreach ($value as $subKey => $subValue) {
                    if (is_string($subValue) || is_int($subValue) || is_float($subValue)) {
                        $replacements['{{ ' . $key . '.' . $subKey . ' }}'] = (string) $subValue;
                    }
                }
            }
        }

        // Add common convenience aliases
        $replacements['{{ STORE_NAME }}'] = (string) ($data['store_name'] ?? '');
        $replacements['{{ STORE_SLOGAN }}'] = (string) ($data['store_slogan'] ?? '');
        $replacements['{{ STORE_DOMAIN }}'] = (string) ($data['store_domain'] ?? '');
        $replacements['{{ STORE_BANNER }}'] = (string) ($data['store_banner'] ?? '');
        $replacements['{{ STORE_LOGO }}'] = (string) ($data['store_logo'] ?? '');
        $replacements['{{ PAGE_TITLE }}'] = (string) ($data['page_type'] ?? 'home');
        $replacements['{{ SSL_BADGE }}'] = '';
        $replacements['{{ BOOKPRESS_JS }}'] = $this->getBookPressJsUrl();

        foreach ($replacements as $placeholder => $replacement) {
            $html = str_replace($placeholder, $replacement, $html);
        }

        // Remove any remaining unreplaced {{ VAR }} placeholders
        $html = preg_replace('/\{\{[^}]+\}\}/', '', $html);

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

        $storagePath = $this->baseLoader->getStorageDir() . '/bookpress_' . $subsiteId . '_' . $pageType . '/layout.html';
        if (is_file($storagePath)) {
            return $storagePath;
        }

        $themePath = $themeDir . '/templates/bookpress_' . $pageType . '/layout.html';
        if (is_file($themePath)) {
            return $themePath;
        }

        return null;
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
            $themeDir . '/templates/bookpress/template-canvas.php',
            $themeDir . '/templates/template-canvas.php',
            __DIR__ . '/../Views/Routes/template-canvas.php',
        ];

        foreach ($paths as $path) {
            if ($path !== null && is_file($path)) {
                return $path;
            }
        }

        return __DIR__ . '/../Views/Routes/template-canvas.php';
    }

    /**
     * Wrap rendered block HTML in the sub-site's template-canvas.php shell.
     *
     * template-canvas.php is the WordPress-style HTML wrapper
     * (<!DOCTYPE html><html><head><body>...) and expects the page content
     * exposed as $BP_CONTENT (or $regions['content'] / $data['content']).
     * renderTemplate() returns only the inner block markup, so branch 2 of
     * renderSubsite() must wrap it explicitly — branches 1 and 3 already
     * include the canvas themselves.
     */
    private function wrapWithCanvas(string $html, string $subsiteId, string $pageType, array $data): string
    {
        $canvasPath = $this->resolveSubsiteCanvas($subsiteId);

        if ($canvasPath === null || !is_file($canvasPath)) {
            return $html;
        }

        $storefrontUrl = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::class;
        $host = $storefrontUrl::hostFromHeaders(
            $_SERVER['HTTP_HOST'] ?? null,
            $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
        );
        $domainMap = $storefrontUrl::domainMapFromFile();
        $subsite = ['subsite_id' => $subsiteId];
        if ($this->container !== null) {
            $resolverClass = \PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface::class;
            if ($this->container->has($resolverClass)) {
                $resolved = $this->container->make($resolverClass)->resolveBySiteId($subsiteId);
                if (is_array($resolved)) {
                    $subsite = $resolved;
                }
            }
        }

        $BP_STOREFRONT_CONFIG = [
            'subsiteId' => $subsiteId,
            'origin' => $storefrontUrl::basePath($subsite, $host, $domainMap),
            'apiUrl' => $storefrontUrl::publicUrl('/api', $subsite, $host, $domainMap),
        ];

        ob_start();
        $BP_CONTENT = $html;
        $BP_HEAD_CSS = $this->collectHeadCss();
        $BP_ADMIN_BAR = $this->renderAdminBar($subsiteId, $pageType);
        /** @psalm-suppress MixedArgument */
        include $canvasPath;

        return (string) ob_get_clean();
    }

    /**
     * Collect the theme's compiled CSS (theme.json + base styles + queued
     * wp_enqueue_style assets) for inclusion in the canvas <head>.
     *
     * The kernel's themeCss() is keyed to its themeDir, so it must be read
     * AFTER the per-subsite re-key in renderSubsite() — which is why this is
     * called from the canvas include, not eagerly at the top of renderSubsite().
     */
    private function collectHeadCss(): string
    {
        $css = '';

        $kernel = Gutenberg::kernel();
        if ($kernel !== null) {
            $css .= '<style id="gutenberg-theme-css">' . "\n"
                . $kernel->themeCss() . "\n</style>\n";
        }

        foreach (AssetManager::queuedStyles() as $handle => $asset) {
            $src = (string) ($asset['src'] ?? '');
            $inline = $asset['inline'] ?? null;

            if (is_string($inline) && $inline !== '') {
                $css .= '<style id="' . htmlspecialchars($handle, ENT_QUOTES) . '-inline-css">' . "\n"
                    . $inline . "\n</style>\n";
                continue;
            }

            if ($src !== '') {
                $css .= '<link rel="stylesheet" id="'
                    . htmlspecialchars($handle, ENT_QUOTES)
                    . '-css" href="' . htmlspecialchars($src, ENT_QUOTES) . '" />\n';
            }
        }

        return $css;
    }

    /**
     * Front-end admin bar (logged-in users) injected into the canvas <body>,
     * mirroring ContentRenderer::injectAdminBar() which runs on the PageService
     * path. BookPress subsite routes bypass PageService entirely, so the bar
     * must be rendered here to be visible on /bookpress/<site>/ pages.
     */
    /**
     * Build the admin-bar "Context Builder" href for a BookPress page.
     *
     * The SiteEditorController resolves its context type from the URL path
     * (/bookpress/<siteId>/site-editor/<contextType>), so the bar item must
     * carry the current page type as the target context — editing the home
     * page must open the home context, not the global default.
     *
     * The href is built bare (/bookpress/<siteId>/site-editor/<pageType>) to
     * match the other bar items (/, /post-new) and the router's own
     * /bookpress/{siteId}/site-editor route; LocaleMiddleware re-applies the
     * locale on the next request from the cookie / Accept-Language.
     */
    private function buildEditorHref(string $subsiteId, string $pageType): string
    {
        $siteId = trim($subsiteId);
        $pageType = trim($pageType);
        $path = '/site-editor/' . ($pageType !== '' ? $pageType : 'home');

        if ($siteId === '' || $this->container === null) {
            return $path;
        }

        $resolverClass = \PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface::class;
        if (!$this->container->has($resolverClass)) {
            return $path;
        }

        $subsite = $this->container->make($resolverClass)->resolveBySiteId($siteId);
        if (!is_array($subsite)) {
            return $path;
        }

        $host = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::hostFromHeaders(
            $_SERVER['HTTP_HOST'] ?? null,
            $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
        );

        return \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::publicUrl(
            $path,
            $subsite,
            $host,
            \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::domainMapFromFile(),
        );
    }

    private function renderAdminBar(string $subsiteId, string $pageType): string
    {
        if ($this->container === null) {
            return '';
        }

        $rendererClass = \PrestoWorld\Admin\AdminBar\AdminBarRenderer::class;
        if (!class_exists($rendererClass)) {
            return '';
        }

        $user = $this->currentAdminBarUser();
        if ($user === null) {
            return '';
        }

        $contextClass = \PrestoWorld\Contracts\Admin\AdminBar\AdminBarContext::class;
        if (!$this->container->has($contextClass)) {
            return '';
        }

        $renderer = new $rendererClass(
            $this->container->make($contextClass),
        );

        // On a BookPress subsite page the "Context Builder" item must point at
        // /bookpress/<siteId>/site-editor/<pageType> so editing targets the
        // current page's context (not the global site editor). Build the href
        // directly — the loader knows the site id and page type, and the URL
        // must carry the app's locale prefix (/en/..., /vi/...) and any query
        // string, which parsing $_SERVER['REQUEST_URI'] alone cannot do.
        $contextBuilderHref = $this->buildEditorHref($subsiteId, $pageType);

        $bar = $renderer->render(
            $user,
            null,
            null,
            $contextBuilderHref,
        );

        return '<style>body{padding-top:32px}</style>'
            . '<style id="presto-admin-bar-css">'
            . '#presto-adminbar{position:fixed;top:0;left:0;right:0;height:32px;z-index:99999;background:#1d2327;color:#f0f0f1;font:13px/32px -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;box-shadow:0 1px 2px rgba(0,0,0,.2)}'
            . '#presto-adminbar .presto-admin-bar-inner{display:flex;justify-content:space-between;align-items:center;height:32px;padding:0 12px}'
            . '#presto-adminbar ul{display:flex;align-items:center;gap:2px;margin:0;padding:0;list-style:none}'
            . '#presto-adminbar .presto-admin-bar-item{display:flex}'
            . '#presto-adminbar .presto-admin-bar-link{display:flex;align-items:center;gap:6px;color:#f0f0f1;text-decoration:none;padding:0 10px;height:32px;border-radius:0;white-space:nowrap}'
            . '#presto-adminbar .presto-admin-bar-link:hover{background:#2c3338;color:#72aee6}'
            . '#presto-adminbar .presto-admin-bar-username{opacity:.9}'
            . '#presto-adminbar .presto-admin-bar-avatar{width:20px;height:20px;border-radius:50%}'
            . '</style>'
            . $bar;
    }

    /**
     * Current admin-bar user from the auth token cookie ('token') + TokenStorage.
     */
    private function currentAdminBarUser(): ?array
    {
        $tokenId = $_COOKIE['token'] ?? null;
        if (!is_string($tokenId) || $tokenId === '') {
            return null;
        }

        $storageClass = \Witals\Framework\Contracts\Auth\TokenStorageInterface::class;
        if ($this->container === null || !$this->container->has($storageClass)) {
            return null;
        }

        $token = $this->container->make($storageClass)->load($tokenId);
        if ($token === null) {
            return null;
        }

        $payload = $token->getPayload();

        return [
            'name' => $payload['name'] ?? ($payload['email'] ?? 'Admin'),
        ];
    }

    /**
     * Resolve theme directory for a sub-site.
     * Reads theme from ThemeRepository (subsite's selected WordPress theme)
     * or falls back to PW_THEME_DIR env / content/themes/bookpress.
     */
    public function resolveThemeDir(string $subsiteId): string
    {
        $envThemeDir = getenv('PW_THEME_DIR');
        if ($envThemeDir && is_dir($envThemeDir)) {
            return $envThemeDir;
        }

        $basePath = dirname(__DIR__, 3);

        if ($subsiteId !== '' && $this->container !== null) {
            try {
                if ($this->container->has(RouteResolverInterface::class)) {
                    $resolver = $this->container->make(RouteResolverInterface::class);
                    if ($resolver instanceof RouteResolverInterface) {
                        $subsite = $resolver->resolveBySiteId($subsiteId);
                        $slug = is_array($subsite) ? trim((string) ($subsite['theme'] ?? '')) : '';
                        if ($slug !== '' && is_dir($basePath . '/content/themes/' . $slug)) {
                            return $basePath . '/content/themes/' . $slug;
                        }
                    }
                }
            } catch (\Throwable) {
                // fall through
            }
        }

        if ($this->themeRepository !== null) {
            // Try to find subsite's theme from repository.
            $theme = $this->themeRepository->findByStore('', $subsiteId);
            if ($theme !== null && isset($theme['slug']) && $theme['slug'] !== '') {
                $candidate = $basePath . '/content/themes/' . $theme['slug'];
                if (is_dir($candidate)) {
                    return $candidate;
                }
            }
        }

        return $basePath . '/content/themes/timeless';
    }

    /**
     * Resolve the exact template slug currently rendered for a BookPress subsite pageType.
     *
     * Mirrors the render priority in renderSubsite():
     *   For each candidate in hierarchy (bookpress_{mapped}, {mapped}, index):
     *     DB override (subsite_id -> theme -> slug) OR theme file (themes/{theme}/templates/{slug}.html)
     */
    public function resolveRenderedTemplateSlug(string $subsiteId, string $pageType): string
    {
        $themeDir = $this->resolveThemeDir($subsiteId);
        $themeSlug = basename($themeDir);
        $mapped = $this->mapPageTypeToSlug($pageType);
        $dbTemplates = $this->templateRepository();

        foreach (['bookpress_' . $mapped, $mapped, 'index'] as $slug) {
            if ($dbTemplates !== null) {
                $row = $dbTemplates->findTemplate(
                    $subsiteId,
                    $themeSlug,
                    BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
                    $slug,
                );
                if ($row !== null && trim((string) ($row['content'] ?? '')) !== '') {
                    return $slug;
                }
            }

            if (is_file($themeDir . '/templates/' . $slug . '.html')) {
                return $slug;
            }
        }

        $rel = $this->resolveTemplatePath($pageType, $themeDir);
        if ($rel !== null) {
            return basename($rel, '.html');
        }

        return 'index';
    }

    private function mapPageTypeToSlug(string $pageType): string
    {
        $pageType = trim($pageType) !== '' ? trim($pageType) : 'home';
        $pageTypeMap = ['product' => 'book-detail'];

        return $pageTypeMap[$pageType] ?? $pageType;
    }

    /**
     * Render a DB-stored template if one exists for the resolved hierarchy candidate.
     *
     * Stops as soon as a specific theme template exists on disk without a DB override
     * so an override on `index` never shadows `home.html`.
     *
     * @param array<string, mixed> $data
     */
    private function renderDatabaseTemplate(
        string $subsiteId,
        string $themeSlug,
        string $pageType,
        string $themeDir,
        array $data,
    ): ?string {
        $dbTemplates = $this->templateRepository();
        if ($dbTemplates === null || $this->kernel === null) {
            return null;
        }

        $mapped = $this->mapPageTypeToSlug($pageType);

        foreach (['bookpress_' . $mapped, $mapped, 'index'] as $slug) {
            $row = $dbTemplates->findTemplate(
                $subsiteId,
                $themeSlug,
                BookPressTemplateRepositoryInterface::TYPE_TEMPLATE,
                $slug,
            );
            if ($row !== null && isset($row['content'])) {
                $blocks = $this->kernel->parser()->parse((string) $row['content']);
                return \App\Gutenberg\Responsive\ResponsiveCss::render(
                    fn (): string => $this->kernel->renderer()->render($blocks, $data)
                );
            }

            // Theme ships this specific template without a DB override — let
            // branch 3 render the theme file instead of falling through to DB `index`.
            if ($slug !== 'index' && is_file($themeDir . '/templates/' . $slug . '.html')) {
                return null;
            }
        }

        return null;
    }

    private function templateRepository(): ?BookPressTemplateRepositoryInterface
    {
        if ($this->container === null) {
            return null;
        }

        try {
            if ($this->container->has(BookPressTemplateRepositoryInterface::class)) {
                $repo = $this->container->make(BookPressTemplateRepositoryInterface::class);
                return $repo instanceof BookPressTemplateRepositoryInterface ? $repo : null;
            }
        } catch (\Throwable) {
        }

        return null;
    }

    /**
     * Resolve template file path for a page type within a theme.
     *
     * Returns a path relative to {$themeDir}/templates/ (so that
     * BaseContextLoader::renderTemplate() can resolve it via
     * themeDir/templates/{name} — renderTemplate re-resolves internally,
     * so a full absolute path would break it).
     *
     * @return string|null
     */
    protected function resolveTemplatePath(string $pageType, string $themeDir): ?string
    {
        // Map internal page types to their theme template names.
        // 'product' maps to 'book-detail' because the theme ships book-detail.html
        // as the product detail layout; there is no product.html in timeless.
        $pageTypeMap = ['product' => 'book-detail'];
        $mapped = $pageTypeMap[$pageType] ?? $pageType;

        $candidates = [
            'bookpress_' . $mapped . '/render.php',
            'bookpress/' . $mapped . '.html',
            'bookpress_' . $mapped . '.html',
            $mapped . '.html',
            'index.html',
        ];

        foreach ($candidates as $rel) {
            if (is_file($themeDir . '/templates/' . $rel)) {
                return $rel;
            }
        }

        return null;
    }

    /**
     * Save layout (layout.html) for a sub-site page type to STORAGE.
     * Used by gutenberg editor full-site-edit.
     *
     * @param array<string, array<array<string, mixed>>>|mixed $layout
     */
    /**
     * Build a subsite-scoped ContextType so each sub-site keeps its own
     * layout in storage ({subsiteId}/{pageType}/layout.html) instead of a
     * single global path shared by every sub-site.
     */
    private function contextType(string $subsiteId, string $pageType): ContextType
    {
        $name = 'bookpress_' . ($subsiteId !== '' ? $subsiteId . '_' : '') . $pageType;

        return new ContextType(
            $name,
            'BookPress ' . ucfirst($pageType),
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        );
    }

    public function saveLayout(string $subsiteId, string $pageType, $layout): bool
    {
        if (is_string($layout)) {
            // Gutenberg HTML block markup — wrap as content region
            $layout = ['content' => $layout];
        }

        if (!is_array($layout)) {
            return false;
        }

        // Ensure regions are arrays where expected
        $normalized = $layout;
        foreach ($normalized as $region => $value) {
            if (is_string($value)) {
                if (str_contains($value, '<!-- wp:')) {
                    $normalized[$region] = [
                        [
                            'type' => 'core/html',
                            'attributes' => [],
                            'content' => $value,
                        ],
                    ];
                } elseif ($value !== '') {
                    $normalized[$region] = [
                        [
                            'type' => 'core/html',
                            'attributes' => [],
                            'content' => $value,
                        ],
                    ];
                } else {
                    $normalized[$region] = [];
                }
            }
        }

        // Try to save to DB for BookPress/OwlPress (site_id 0 for OwlPress)
        try {
            if ($this->container && $this->container->has(ContextRepositoryInterface::class)) {
                $repo = $this->container->make(ContextRepositoryInterface::class);
                if ($repo instanceof ContextRepositoryInterface) {
                    $businessId = $this->container->has('app') ? ($this->container->make('app')->config('bookpress.headless.business_id', '') ?: $this->container->make('app')->config('owlpress.headless.business_id', '')) : '';
                    if ($businessId === '' && function_exists('app')) {
                        $businessId = app()->config('bookpress.headless.business_id', '') ?: app()->config('owlpress.headless.business_id', '');
                    }
                    $storeId = $subsiteId === 'owlpress' || $subsiteId === '0' ? '0' : ($this->resolveStoreId($subsiteId) ?: '0');
                    $contextType = $this->contextType($subsiteId, $pageType)->getName();
                    $repo->save((string)$businessId, (string)$storeId, $subsiteId === 'owlpress' ? '0' : $subsiteId, $pageType, $contextType, ['layout' => $normalized]);
                }
            }
        } catch (\Throwable $e) {
            // fall through to file storage
        }

        return $this->baseLoader->saveLayout($this->contextType($subsiteId, $pageType), $normalized);
    }

    private function resolveStoreId(string $subsiteId): ?string
    {
        if ($this->container === null) {
            return null;
        }
        try {
            if ($this->container->has(\PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface::class)) {
                $repo = $this->container->make(\PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface::class);
                $businessId = $this->container->has('app') ? ($this->container->make('app')->config('bookpress.headless.business_id', '')) : '';
                if ($businessId === '' && function_exists('app')) {
                    $businessId = app()->config('bookpress.headless.business_id', '');
                }
                if (method_exists($repo, 'findById')) {
                    $sub = $repo->findById((string)$businessId, $subsiteId);
                    if (is_array($sub) && isset($sub['store_id'])) {
                        return (string)$sub['store_id'];
                    }
                }
            }
        } catch (\Throwable $e) {
        }
        return null;
    }

    /**
     * Load layout (layout.html) for a sub-site page type.
     * Used by gutenberg editor full-site-edit.
     *
     * Resolve order: storage/user-edited layout.html → theme layout.html → theme template file (home.html, catalog.html, etc.)
     *
     * @return array<string, array<array<string, mixed>>>
     */
    public function getLayout(string $subsiteId, string $pageType): array
    {
        $themeDir = $this->resolveThemeDir($subsiteId);
        $this->baseLoader->setThemeDir($themeDir);

        $contextType = $this->contextType($subsiteId, $pageType);
        $layout = $this->baseLoader->loadLayout($contextType);

        if ($layout !== []) {
            return $layout;
        }

        $templatePath = $this->resolveTemplatePath($pageType, $themeDir);
        if ($templatePath !== null) {
            $fullPath = $themeDir . '/templates/' . $templatePath;
            if (is_file($fullPath)) {
                $content = (string) file_get_contents($fullPath);
                if ($content !== '') {
                    return ['content' => $this->parseHtmlToBlocks($content)];
                }
            }
        }

        return [];
    }

    /**
     * Parse HTML with Gutenberg block comments into block array format.
     *
     * @return array<array<string, mixed>>
     */
    private function parseHtmlToBlocks(string $html): array
    {
        $nodes = [];

        if ($this->blockParser !== null) {
            $nodes = $this->blockParser->parse($html);
        } elseif (class_exists(\PrestoWorld\Gutenberg\Parser\BlockSerializer::class)) {
            $parser = new \PrestoWorld\Gutenberg\Parser\BlockSerializer();
            $nodes = $parser->parse($html);
        }

        $blocks = [];
        foreach ($nodes as $node) {
            $blocks[] = $this->nodeToBlockArray($node);
        }

        if ($blocks === []) {
            return [
                [
                    'type' => 'core/html',
                    'attributes' => [],
                    'content' => $html,
                    'blocks' => [],
                ],
            ];
        }

        return $blocks;
    }

    /**
     * Convert a parsed node to the layout block array format.
     *
     * @param \PrestoWorld\Gutenberg\Parser\Node\ParsedNodeInterface $node
     * @return array<string, mixed>
     */
    private function nodeToBlockArray(\PrestoWorld\Gutenberg\Parser\Node\ParsedNodeInterface $node): array
    {
        $array = $node->toArray();

        if ($array['blockName'] === null) {
            return [
                'type' => 'core/html',
                'attributes' => [],
                'content' => $array['innerHTML'],
                'blocks' => [],
            ];
        }

        $innerBlocks = array_map([$this, 'nodeToBlockArray'], $array['innerBlocks']);

        return [
            'type' => $array['blockName'],
            'attributes' => $array['attrs'],
            'content' => $innerBlocks === [] ? $array['innerHTML'] : '',
            'blocks' => $innerBlocks,
        ];
    }

    public function resolveThemeDirForSubsite(string $subsiteId): string
    {
        return $this->resolveThemeDir($subsiteId);
    }

    private function applyThemeStyles(string &$html, string $theme): void
    {
        $themeClasses = [
            'timeless' => 'theme-timeless',
            'amber' => 'theme-amber',
            'blue' => 'theme-blue',
            'emerald' => 'theme-emerald',
            'rose' => 'theme-rose',
            'dark' => 'theme-dark',
        ];

        $class = $themeClasses[$theme] ?? 'theme-amber';
        $html = str_replace('<body', '<body class="' . $class . '"', $html);
    }

    private function getBookPressJsUrl(): string
    {
        $manifestPath = base_path('public/assets/modules/BookPress/.vite/manifest.json');
        if (!is_file($manifestPath)) {
            return '';
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            return '';
        }

        foreach ($manifest as $node) {
            if (isset($node['isEntry']) && $node['isEntry'] === true && isset($node['file'])) {
                return '/assets/modules/BookPress/' . ltrim($node['file'], '/');
            }
        }

        return '';
    }
}
