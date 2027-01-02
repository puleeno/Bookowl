<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress;

use App\Http\Controllers\AuthController;
use App\Http\Routing\Contracts\RouteRegistryInterface;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardWidgetRepository;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use PrestoWorld\Gutenberg\Kernel\Kernel;
use PrestoWorld\Modules\ContextBuilder\Gutenberg\GutenbergIntegration;
use PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\BookPressTemplateRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesLinkRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesMappingRuleRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\DomainRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\BookPress\Controllers\Http\BookPressController;
use PrestoWorld\Modules\BookPress\Controllers\Http\BookPressWpAdminController;
use PrestoWorld\Modules\BookPress\Controllers\Http\CrossSalesController;
use PrestoWorld\Modules\BookPress\Controllers\Http\FacebookAccountController;
use PrestoWorld\Modules\BookPress\Controllers\Http\NhanhAccountController;
use PrestoWorld\Modules\BookPress\Controllers\Http\ProductAuditController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteCartController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteCatalogController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteDashboardController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteLayoutController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteSettingsController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteThemesController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SubsiteController;
use PrestoWorld\Modules\BookPress\Headless\BookPressProvider;
use PrestoWorld\Modules\BookPress\Service\CatalogImportService;
use PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension;
use PrestoWorld\Modules\BookPress\Service\CrossSalesAutoLinkService;
use PrestoWorld\Modules\BookPress\Service\CrossSalesStockSyncService;
use PrestoWorld\Modules\BookPress\Service\DomainProvisioningAgent;
use PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookPress\Service\Url\UrlRewriteStrategyFactory;
use PrestoWorld\Modules\BookPress\Storage\BookPress\BookPressTemplateRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\CrossSalesLinkRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\CrossSalesMappingRuleRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\DomainRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\RouteResolverRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\StoreRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\SubsiteRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\TagRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ThemeRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\VoucherRepository;
use PrestoWorld\Modules\ContextBuilder\BlockRegistry;
use PrestoWorld\Modules\ContextBuilder\ContextLoader;
use PrestoWorld\Modules\ContextBuilder\ContextRegistry;
use PrestoWorld\Modules\ContextBuilder\ContextType;
use PrestoWorld\Modules\ContextBuilder\Block\HeadingBlock;
use PrestoWorld\Modules\ContextBuilder\Block\ParagraphBlock;
use PrestoWorld\Modules\ContextBuilder\Block\ImageBlock;
use PrestoWorld\Modules\ContextBuilder\Block\QueryLoopBlock;
use Witals\Framework\Application;
use Witals\Framework\Module\Module as WitalsModule;

class Module extends WitalsModule
{
    public function __construct(
        protected Application $app,
        protected string $path = '',
        protected array $metadata = [],
    ) {
        if ($path === '') {
            $path = __DIR__;
        }

        if ($metadata === []) {
            $metadata = ['name' => 'bookpress'];
        }

        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        // Framework-level multi-site isolation. The Site value object +
        // SiteContext live in framework/presto/Site; bind them here (the
        // SiteModule is not in an auto-discovered path) so every layer that
        // needs to scope data by site can resolve it from the container.
        if (!$this->app->has(\PrestoWorld\Site\Contracts\SiteContextInterface::class)) {
            $this->app->singleton(
                \PrestoWorld\Site\Contracts\SiteContextInterface::class,
                fn () => new \PrestoWorld\Site\NullSiteContext(),
            );
            $this->app->alias(\PrestoWorld\Site\Contracts\SiteContextInterface::class, 'site.context');
        }

        $this->bindRepositories();

        // BookPress contribution to NhanhDataConnector's generic options
        // extension point (import only products from enabled categories).
        // NhanhDataConnector itself never depends on BookPress; the soft
        // registration below is a no-op when its registry is not bound.
        $this->registerNhanhImportExtension();

        // SSR product catalog provider — turns the storefront's hardcoded
        // demo products / categories / sort into real sub-site data.
        $this->app->singleton(ProductCatalogProvider::class, function (Application $app): ProductCatalogProvider {
            return new ProductCatalogProvider(
                $this->resolve($app, ProductRepositoryInterface::class),
                $this->resolve($app, CategoryRepositoryInterface::class),
                $this->resolveDatabase($app),
                $this->tablePrefix($app),
            );
        });

        $this->app->singleton(BookPressProvider::class, function (Application $app): BookPressProvider {
            return new BookPressProvider(
                $this->resolve($app, StoreRepositoryInterface::class),
                $this->resolve($app, SubsiteRepositoryInterface::class),
                $this->resolve($app, DomainRepositoryInterface::class),
                $this->resolve($app, VoucherRepositoryInterface::class),
                $this->resolve($app, ThemeRepositoryInterface::class),
                $this->headlessBusinessId($app),
            );
        });

        $this->app->singleton(RouteResolverInterface::class, function (Application $app): RouteResolverRepository {
            return new RouteResolverRepository(
                $this->resolveDatabase($app),
                $this->tablePrefix($app),
                $app->basePath('config/domains.json'),
            );
        });

        $this->registerContextBuilder();

        // Bind BookPressWpAdminController so it can be resolved by the router.
        $this->app->singleton(BookPressWpAdminController::class, function (Application $app): BookPressWpAdminController {
            $widgetRepo = $app->has(DashboardWidgetRepository::class)
                ? $app->make(DashboardWidgetRepository::class)
                : $app->make(\PrestoWorld\Admin\WidgetRepository::class);
            $auth = $app->has(\Witals\Framework\Contracts\Auth\AuthContextInterface::class)
                ? $app->make(\Witals\Framework\Contracts\Auth\AuthContextInterface::class)
                : null;
            $contextRepo = $app->has(\PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface::class)
                ? $app->make(\PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface::class)
                : null;
            $themeRepo = $app->has(ThemeRepositoryInterface::class)
                ? $app->make(ThemeRepositoryInterface::class)
                : null;
            $subsiteRepo = $app->has(SubsiteRepositoryInterface::class)
                ? $app->make(SubsiteRepositoryInterface::class)
                : null;

            return new BookPressWpAdminController(
                $app,
                $this->resolve($app, MenuContextRepository::class),
                $widgetRepo,
                $this->resolve($app, SiteContextResolver::class),
                $auth,
                $contextRepo,
                $themeRepo,
                $subsiteRepo,
            );
        });

        // Bind SiteThemesController so the router can resolve it.
        $this->app->singleton(SiteThemesController::class, function (Application $app): SiteThemesController {
            return new SiteThemesController(
                $this->resolve($app, SiteContextResolver::class),
                $this->resolve($app, ThemeRepositoryInterface::class),
            );
        });

        // Bind DomainProvisioningAgent — agent-driven nginx + SSL provisioning
        // for BookPress custom domains. Called from SiteSettingsController when
        // a custom domain is saved or cleared.
        $this->app->singleton(DomainProvisioningAgent::class, function (Application $app): DomainProvisioningAgent {
            return new DomainProvisioningAgent(
                $app->storagePath('..'), // app root (one level above storage/)
            );
        });

        // Bind SiteSettingsController so the router can resolve it with the
        // DomainProvisioningAgent injected for automatic server configuration.
        $this->app->singleton(SiteSettingsController::class, function (Application $app): SiteSettingsController {
            return new SiteSettingsController(
                $this->resolve($app, SiteContextResolver::class),
                $this->resolve($app, StoreRepositoryInterface::class),
                $this->resolve($app, SubsiteRepositoryInterface::class),
                $this->resolve($app, VoucherRepositoryInterface::class),
                $app->has(DomainRepositoryInterface::class) ? $app->make(DomainRepositoryInterface::class) : null,
                $app->has(DomainProvisioningAgent::class) ? $app->make(DomainProvisioningAgent::class) : null,
            );
        });

        // Always register BookPressContextLoader — context-builder may or may not
        // be loaded, but BookPress needs its own context loader regardless.
        $this->app->singleton(BookPressContextLoader::class, function (Application $app): BookPressContextLoader {
            $blockRegistry = $this->resolve($app, BlockRegistry::class);

            // Ensure ContextLoader base is available (from context-builder if loaded,
            // otherwise created directly without gutenberg kernel).
            if ($this->app->has(ContextLoader::class)) {
                $baseLoader = $this->resolve($app, ContextLoader::class);
            } else {
                $baseLoader = new ContextLoader(
                    $blockRegistry,
                    $this->app->basePath('storage/contexts'),
                    getenv('PW_THEME_DIR') ?: $this->app->basePath('content/themes/' . $this->app->config('theme.active', 'timeless')),
                );
            }

            $contextType = new ContextType(
                'bookpress',
                'BookPress Subsite',
                ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
            );

            // Resolve the gutenberg kernel (bound by context-builder) so the
            // loader can re-key its template/pattern sources per subsite.
            $kernel = $this->app->has(Kernel::class) ? $this->resolve($app, Kernel::class) : null;

            $parser = $kernel !== null ? $kernel->parser() : null;

            return new BookPressContextLoader(
                $blockRegistry,
                $baseLoader,
                $contextType,
                $this->resolve($app, ThemeRepositoryInterface::class),
                $kernel,
                $app,
                $parser,
            );
        });
    }

    /**
     * Register gutenberg-core context builder services for BookPress:
     * context types, blocks, and the context loader bound with the
     * gutenberg BlockRenderer/BlockParser.
     */
    protected function registerContextBuilder(): void
    {
        // Ensure BlockRegistry exists (from context-builder if loaded, otherwise direct).
        if (!$this->app->has(BlockRegistry::class)) {
            $this->app->singleton(BlockRegistry::class, function () {
                return new BlockRegistry();
            });
        }

        // Ensure ContextRegistry exists (from context-builder if loaded, otherwise direct).
        if (!$this->app->has(ContextRegistry::class)) {
            $this->app->singleton(ContextRegistry::class, function () {
                return new ContextRegistry();
            });
        }

        $blockRegistry = $this->resolve($this->app, BlockRegistry::class);
        $blockRegistry->register(new HeadingBlock());
        $blockRegistry->register(new ParagraphBlock());
        $blockRegistry->register(new ImageBlock());
        $blockRegistry->register(new QueryLoopBlock());

        $contextRegistry = $this->resolve($this->app, ContextRegistry::class);
        $contextRegistry->register(new ContextType(
            'bookpress_home',
            'BookPress Home',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'bookpress_catalog',
            'BookPress Catalog',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'bookpress_vouchers',
            'BookPress Vouchers',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'bookpress_about',
            'BookPress About',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));

        // Bind PrestoWorld\\Modules\\ContextBuilder\\ContextLoader with gutenberg-core engine
        // ONLY if context-builder's Kernel is available.
        if ($this->app->has(Kernel::class)) {
            $this->app->singleton(ContextLoader::class, function (): ContextLoader {
                $kernel = $this->app->make(Kernel::class);
                $themeDir = getenv('PW_THEME_DIR');
                if (!is_string($themeDir) || $themeDir === '') {
                    $themeDir = $this->app->basePath('content/themes/' . $this->app->config('theme.active', 'timeless'));
                }

                $loader = new ContextLoader(
                    $this->app->make(BlockRegistry::class),
                    $this->app->basePath('storage/contexts'),
                    $themeDir,
                );
                $loader->setBlockRenderer($kernel->renderer());
                $loader->setBlockParser($kernel->parser());

                return $loader;
            });

            // Enqueue gutenberg editor assets for layout editing.
            GutenbergIntegration::enqueueEditorAssets();
        }
    }

    public function boot(): void
    {
        $this->registerCustomDomainRewrite();
        $this->registerRoutes();

        $this->registerNhanhScreen();
        $this->registerSiteScreens();
        $this->registerSharedAdminBridge();
    }

    /**
     * Register the BookPress site-dashboard screens (catalog, layout, settings)
     * into the marketing subsystem menu. They reuse the same dashboard SPA
     * bundle; the React app decides which screen to render from
     * window.__BOOKPRESS_SITE__ / the route.
     */
    private function registerSiteScreens(): void
    {
        if (
            !$this->app->has(DashboardScreenRegistryInterface::class)
            || !class_exists(\PrestoWorld\Admin\Screen\Screen::class)
        ) {
            return;
        }

        $registry = $this->app->make(DashboardScreenRegistryInterface::class);

        $screens = [
            [
                'id' => 'bookpress-site-dashboard',
                'title' => 'Tổng quan',
                'icon' => 'Layout',
                'position' => 10,
                'url' => '#/bookpress-site-dashboard',
            ],
            [
                'id' => 'bookpress-catalog',
                'title' => 'Sản phẩm',
                'icon' => 'Package',
                'position' => 20,
                'url' => '#/bookpress-catalog',
            ],
            [
                'id' => 'bookpress-categories',
                'title' => 'Danh mục sản phẩm',
                'icon' => 'Tag',
                'position' => 22,
                'url' => '#/bookpress-categories',
            ],
            [
                'id' => 'bookpress-orders',
                'title' => 'Đơn hàng',
                'icon' => 'ShoppingCart',
                'position' => 25,
                'url' => '#/bookpress-orders',
            ],
            [
                'id' => 'bookpress-order-create',
                'title' => 'Soạn đơn mới',
                'icon' => 'Edit3',
                'position' => 26,
                'url' => '#/bookpress-order-create',
            ],
            // bookpress-order-detail menu removed — screen kept, accessed via order list
            [
                'id' => 'bookpress-messages',
                'title' => 'Tin nhắn & Đơn đa kênh',
                'icon' => 'MessageCircle',
                'position' => 27,
                'url' => '#/bookpress-messages',
            ],
            [
                'id' => 'bookpress-rental',
                'title' => 'Cho thuê sách',
                'icon' => 'BookOpen',
                'position' => 30,
                'url' => '#/bookpress-rental',
            ],
            [
                'id' => 'bookpress-posts',
                'title' => 'Bài viết',
                'icon' => 'FileText',
                'position' => 40,
                'url' => '#/bookpress-posts',
            ],
            [
                'id' => 'bookpress-pages',
                'title' => 'Trang',
                'icon' => 'File',
                'position' => 45,
                'url' => '#/bookpress-pages',
            ],
            [
                'id' => 'bookpress-pos-overview',
                'title' => 'Tổng quan',
                'icon' => 'LayoutDashboard',
                'position' => 61,
                'url' => '#/bookpress-pos-overview',
            ],
            [
                'id' => 'bookpress-pos-products',
                'title' => 'Liên kết Sản phẩm',
                'icon' => 'Link',
                'position' => 62,
                'url' => '#/bookpress-pos-products',
            ],
            [
                'id' => 'bookpress-pos-categories',
                'title' => 'Danh mục & Thương hiệu',
                'icon' => 'Tags',
                'position' => 63,
                'url' => '#/bookpress-pos-categories',
            ],
            [
                'id' => 'bookpress-pos-orders',
                'title' => 'Liên kết Đơn hàng',
                'icon' => 'ShoppingCart',
                'position' => 64,
                'url' => '#/bookpress-pos-orders',
            ],
            [
                'id' => 'bookpress-pos-customers',
                'title' => 'Khách hàng',
                'icon' => 'Users',
                'position' => 65,
                'url' => '#/bookpress-pos-customers',
            ],
            [
                'id' => 'bookpress-pos-logs',
                'title' => 'Nhật ký & Tra soát',
                'icon' => 'ScrollText',
                'position' => 66,
                'url' => '#/bookpress-pos-logs',
            ],
            [
                'id' => 'bookpress-pos-config',
                'title' => 'Cấu hình',
                'icon' => 'Cog',
                'position' => 67,
                'url' => '#/bookpress-pos-config',
            ],
            [
                'id' => 'bookpress-facebook',
                'title' => 'Kết nối Facebook',
                'icon' => 'ToolSvg',
                'position' => 65,
                'url' => '#/bookpress-facebook',
            ],
            // bookpress-facebook-crawl menu removed — screen kept, accessed via Facebook screen
            [
                'id' => 'bookpress-layout',
                'title' => 'Giao diện & Trình chỉnh sửa',
                'icon' => 'Edit',
                'position' => 70,
                'url' => '#/bookpress-layout',
            ],
            [
                'id' => 'bookpress-audit',
                'title' => 'Kiểm duyệt sản phẩm',
                'icon' => 'Shield',
                'position' => 80,
                'url' => '#/bookpress-audit',
            ],
            [
                'id' => 'bookpress-cross-sales',
                'title' => 'Cross-sales & Mapping',
                'icon' => 'Link',
                'position' => 85,
                'url' => '#/bookpress-cross-sales',
            ],
            [
                'id' => 'bookpress-settings',
                'title' => 'Thông tin cửa hàng & Voucher',
                'icon' => 'Settings',
                'position' => 90,
                'url' => '#/bookpress-settings',
            ],
            [
                'id' => 'bookpress-vi-tri-sach',
                'title' => 'Vị trí sách trong kho',
                'icon' => 'Package',
                'position' => 95,
                'url' => '#/bookpress-vi-tri-sach',
            ],
        ];

        foreach ($screens as $spec) {
            if ($registry->getScreen($spec['id']) === null) {
                $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
                    id: $spec['id'],
                    title: $spec['title'],
                    icon: $spec['icon'],
                    position: $spec['position'],
                    component: null,
                    source: 'module',
                ));
            }
        }

        // bookpress-themes moved to interface group (was in sales)
        if ($registry->getScreen('bookpress-themes') === null) {
            $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
                id: 'bookpress-themes',
                title: 'Cài đặt giao diện',
                icon: 'Palette',
                position: 75,
                component: null,
                source: 'module',
            ));
        }

        if (!$this->app->has(MenuContextRepository::class)) {
            return;
        }

        $menu = $this->app->make(MenuContextRepository::class);
        if (!$menu instanceof MenuContextRepository) {
            return;
        }

        foreach ($screens as $spec) {
            $menu->registerItem(
                'marketing',
                $spec['title'],
                $spec['url'],
                icon: $spec['icon'],
                priority: $spec['position'],
                id: $spec['id'],
                screenId: $spec['id'],
            );
        }
    }

    /**
     * Nhanh.vn dashboard screen + menu entry intentionally not registered.
     * The per-account Nhanh.vn connection is managed from POS > Tổng quan
     * (see also the removed admin page in registerSharedAdminBridge()).
     */
    private function registerNhanhScreen(): void
    {
        // Intentionally empty: no nhanh dashboard screen/menu is registered.
    }

    public function getName(): string
    {
        return 'BookPress';
    }

    private bool $customDomainRewriteRegistered = false;

    /**
     * Host-based storefront routing for custom domains.
     *
     * In production nginx rewrites sachcugiare.vn/cart to
     * /bookpress/cheephub/cart before the app sees the request. When the
     * app is reached directly on a BookPress tenant host (custom domain
     * from the dashboard, a config/domains.json host, or a
     * {siteId}.bookowl.org subdomain) the clean path arrives untouched —
     * rewrite it here, before routing, to the prefixed shape the
     * /bookpress/{siteId}/… routes expect. Pass-through prefixes (static
     * assets, global API, wp-json, dashboard, …) are left alone, and the
     * main host is never rewritten.
     */
    private function registerCustomDomainRewrite(): void
    {
        if ($this->customDomainRewriteRegistered) {
            return;
        }
        $this->customDomainRewriteRegistered = true;

        $this->app->beforeRequest(function (\Witals\Framework\Http\Request $request): void {
            try {
                $path = $request->path();
                if ($path === '/bookpress' || str_starts_with($path, '/bookpress/')) {
                    return;
                }

                foreach (['/assets/', '/content/', '/uploads/', '/owlpress/', '/owlroyalty/', '/install/'] as $prefix) {
                    if (str_starts_with($path, $prefix)) {
                        return;
                    }
                }
                foreach (['/sso', '/auth', '/oauth'] as $prefix) {
                    if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                        // /sso/callback is the tenant-facing BookPress SSO
                        // callback; /sso/init stays on the main host only.
                        if ($path !== '/sso/callback') {
                            return;
                        }
                    }
                }

                $host = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::hostFromHeaders(
                    $request->header('Host') ?? $request->server('HTTP_HOST'),
                    $request->header('X-Forwarded-Host'),
                );
                $canonicalHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost($host);
                $mainHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost(
                    \App\Services\Url\UrlManager::make()->getMainHost()
                );
                $isMainHost = $canonicalHost === null
                    || $canonicalHost === 'localhost'
                    || $canonicalHost === '127.0.0.1'
                    || ($mainHost !== null && $canonicalHost === $mainHost);

                // Keep the global admin dashboard on the main host only.
                if ($isMainHost && ($path === '/dashboard' || str_starts_with($path, '/dashboard/'))) {
                    return;
                }

                if ($host === null || $isMainHost) {
                    return;
                }

                $siteId = '';
                $domainMap = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::domainMapFromFile();
                $canonical = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost($host);
                if ($canonical !== null && isset($domainMap[$canonical])) {
                    $siteId = (string) $domainMap[$canonical];
                }

                if ($siteId === '' && $this->app->has(RouteResolverInterface::class)) {
                    $resolver = $this->app->make(RouteResolverInterface::class);
                    $subsite = $resolver->resolveByDomain($host);
                    if (is_array($subsite)) {
                        $siteId = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::siteIdOf($subsite);
                    }
                }

                // Fallback for {siteId}.bookowl.org / {siteId}.bookpress.vn.
                if ($siteId === '' && $canonical !== null && preg_match('/^([a-z0-9-]+)\.(?:bookowl\.org|bookpress\.vn)$/', $canonical, $m)) {
                    $siteId = (string) $m[1];
                }

                if ($siteId === '' || $siteId === 'main') {
                    return;
                }

                // OwlPress is a single dedicated site served by OwlPress routes
                // (/owlpress/*). Nginx already maps its tenant domains to
                // $tenant_prefix=/owlpress; do not rewrite to BookPress.
                if ($siteId === 'owlpress') {
                    return;
                }

                // Tenant custom domains/subdomains: rewrite clean storefront
                // and dashboard paths to the internal /bookpress/{siteId}/...
                // shape. Nginx may do this in some deployments, but the app
                // must also handle direct requests.
                // Do not rewrite system/global endpoints.
                $isSystem = str_starts_with($path, '/bookowl-api/')
                    || str_starts_with($path, '/assets/')
                    || str_starts_with($path, '/storage/')
                    || str_starts_with($path, '/livewire/')
                    || str_starts_with($path, '/_')
                    || $path === '/test';
                if ($isSystem) {
                    return;
                }

                $query = parse_url($request->uri(), PHP_URL_QUERY);
                $querySuffix = is_string($query) && $query !== '' ? '?' . $query : '';

                if ($path === '/api' || str_starts_with($path, '/api/')) {
                    // Clean tenant API: /api/nhanh/… → /bookpress/api/nhanh/…,
                    // /api/catalog/… → /bookpress/api/{siteId}/catalog/…,
                    // global /api/admin/… etc. are left alone.
                    $newUri = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::internalPath(
                        $path . $querySuffix,
                        $siteId,
                    );
                    if ($newUri === null) {
                        return;
                    }
                } else {
                    $newPath = '/bookpress/' . rawurlencode($siteId) . ($path === '/' ? '' : $path);
                    $newUri = $newPath . $querySuffix;
                }

                $prop = new \ReflectionProperty($request, 'uri');
                $prop->setAccessible(true);
                $prop->setValue($request, $newUri);
                $_SERVER['REQUEST_URI'] = $newUri;
            } catch (\Throwable) {
                // Never let domain resolution break unrelated requests.
            }
        });
    }

    private function registerRoutes(): void
    {
        if (!$this->app->has(RouteRegistryInterface::class)) {
            return;
        }

        $cachePath = $this->app->storagePath('framework/cache/routes.php');
        if (is_file($cachePath)) {
            @unlink($cachePath);
        }

        $registry = $this->app->make(RouteRegistryInterface::class);

        // Account-scoped Nhanh.vn API first: the generic /bookpress/{siteId}/…
        // routes would otherwise swallow /bookpress/api/nhanh/… paths.
        $this->registerNhanhRoutes($registry);

        // Account-scoped product audit API (no siteId in the path either).
        $this->registerAuditRoutes($registry);

        // Account-scoped cross-sales link + stock sync API.
        $this->registerCrossSalesRoutes($registry);

        // Account-scoped Facebook Graph API (OAuth callback + connection CRUD).
        $this->registerFacebookRoutes($registry);

        // Per-subsite BookPress site dashboard + owner-scoped APIs. These must
        // be registered BEFORE the /bookpress/{siteId} catch-all routes below.
        $this->registerSiteApiRoutes($registry);

        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/dashboard',
            [SiteDashboardController::class, '__invoke'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // SSO callback for cross-domain auth (tenant → main → tenant).
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/sso/callback',
            [\App\Http\Controllers\AuthController::class, 'ssoCallback'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // Screen ids may be path-style ("owlroyalty/sites"), so the segment
        // class also accepts "/" — single-level namespaced screens only.
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/dashboard/{screenId::[a-z0-9\\-/]+}',
            [SiteDashboardController::class, '__invoke'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // WordPress-style admin at /bookpress/{siteId}/wp-admin (and sub-routes).
        // Must be registered BEFORE the generic /bookpress/{siteId}/{pageType}
        // catch-all so "wp-admin" is not captured as a pageType.
        $this->registerWpAdminRoutes($registry);

        // BookPress subsite site editor — must be registered BEFORE the generic
        // /bookpress/{siteId}/{pageType}/{slug} catch-all, otherwise
        // /bookpress/<siteId>/site-editor/<pageType> is captured as
        // pageType=site-editor and the editor never opens. The controller
        // needs the siteId too, so it can resolve the subsite-scoped context
        // type (bookpress_<siteId>_<pageType>) instead of the global one.
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/site-editor',
            [\App\Http\Controllers\SiteEditorController::class, 'show'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/site-editor/{contextType::[a-z0-9_\-]+}',
            [\App\Http\Controllers\SiteEditorController::class, 'show'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/site-editor/assets/{path::.*}',
            [\App\Http\Controllers\SiteEditorController::class, 'asset'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // BookPress subsite WP REST API — /bookpress/{siteId}/wp-json/*
        // Mirrors the global /wp-json/ endpoints so the Site Editor can use
        // a subsite-scoped REST root (e.g. /bookpress/cheephub/wp-json/).
        $this->registerWpRestRoutes($registry);

        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/layout/{pageType}',
            [SiteLayoutController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'PUT',
            '/bookpress/{siteId}/layout/{pageType}',
            [SiteLayoutController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'POST',
            '/bookpress/{siteId}/layout/{pageType}',
            [SiteLayoutController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'POST',
            '/bookpress/{siteId}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // Subsite login / logout — must be registered BEFORE the
        // /bookpress/{siteId}/{pageType} catch-all so "login" / "logout"
        // are not captured as pageType. Custom-domain hosts rewrite clean
        // /login → /bookpress/{siteId}/login via the before-request handler.
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/login',
            [AuthController::class, 'showLogin'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'POST',
            '/bookpress/{siteId}/login',
            [AuthController::class, 'handleLogin'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/logout',
            [AuthController::class, 'handleLogout'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/{pageType}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/{pageType}/{slug}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/product/{sku}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $this->registerApiRoutes($registry);
    }

    /**
     * Register WordPress-style wp-admin routes scoped to a BookPress sub-site.
     *
     * URL patterns:
     *   /bookpress/{siteId}/wp-admin
     *   /bookpress/{siteId}/wp-admin/index.php
     *   /bookpress/{siteId}/wp-admin/edit.php
     *   /bookpress/{siteId}/wp-admin/post-new.php
     *   ... (same screens as the global /wp-admin from wp-bridge)
     *
     * These routes are registered BEFORE the generic /bookpress/{siteId}/{pageType}
     * catch-all so that "wp-admin" is not captured as a pageType.
     */
    private function registerWpAdminRoutes(RouteRegistryInterface $registry): void
    {
        $action = [BookPressWpAdminController::class, '__invoke'];

        // Canonical wp-admin URL without trailing slash
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/wp-admin',
            $action,
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // All WordPress admin sub-routes — same paths as the global /wp-admin group.
        $routes = [
            '/wp-admin/',
            '/wp-admin/index.php',
            '/wp-admin/admin.php',
            '/wp-admin/edit.php',
            '/wp-admin/post-new.php',
            '/wp-admin/post.php',
            '/wp-admin/upload.php',
            '/wp-admin/media-new.php',
            '/wp-admin/edit-pages.php',
            '/wp-admin/edit-comments.php',
            '/wp-admin/themes.php',
            '/wp-admin/widgets.php',
            '/wp-admin/nav-menus.php',
            '/wp-admin/customize.php',
            '/wp-admin/theme-editor.php',
            '/wp-admin/plugins.php',
            '/wp-admin/plugin-install.php',
            '/wp-admin/plugin-editor.php',
            '/wp-admin/users.php',
            '/wp-admin/user-new.php',
            '/wp-admin/user-edit.php',
            '/wp-admin/profile.php',
            '/wp-admin/tools.php',
            '/wp-admin/import.php',
            '/wp-admin/export.php',
            '/wp-admin/site-health.php',
            '/wp-admin/site-health-info.php',
            '/wp-admin/options-general.php',
            '/wp-admin/options-writing.php',
            '/wp-admin/options-reading.php',
            '/wp-admin/options-discussion.php',
            '/wp-admin/options-media.php',
            '/wp-admin/options-permalink.php',
            '/wp-admin/options-privacy.php',
            '/wp-admin/update-core.php',
        ];

        foreach ($routes as $route) {
            $registry->addRoute(
                'GET',
                '/bookpress/{siteId}' . $route,
                $action,
                RouteRegistryInterface::PRIORITY_MODULE,
            );
        }

        // POST routes (same as global wp-admin)
        $postRoutes = [
            '/wp-admin/post-new.php',
            '/wp-admin/post.php',
            '/wp-admin/themes.php',
            '/wp-admin/options-general.php',
            '/wp-admin/options-writing.php',
            '/wp-admin/options-reading.php',
            '/wp-admin/options-discussion.php',
            '/wp-admin/options-media.php',
            '/wp-admin/options-permalink.php',
            '/wp-admin/options-privacy.php',
        ];

        foreach ($postRoutes as $route) {
            $registry->addRoute(
                'POST',
                '/bookpress/{siteId}' . $route,
                $action,
                RouteRegistryInterface::PRIORITY_MODULE,
            );
        }

        // AJAX
        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}/wp-admin/admin-ajax.php',
            [BookPressWpAdminController::class, 'adminAjax'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'POST',
            '/bookpress/{siteId}/wp-admin/admin-ajax.php',
            [BookPressWpAdminController::class, 'adminAjax'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
    }

    /**
     * Register WP REST API routes scoped to a BookPress sub-site.
     *
     * URL patterns:
     *   /bookpress/{siteId}/wp-json/wp/v2/types
     *   /bookpress/{siteId}/wp-json/wp/v2/themes
     *   /bookpress/{siteId}/wp-json/wp/v2/templates
     *   ... (mirrors all global /wp-json/ endpoints)
     *
     * These routes allow the Site Editor to use a subsite-scoped REST root
     * (e.g. /bookpress/cheephub/wp-json/) instead of the global /wp-json/.
     */
    private function registerWpRestRoutes(RouteRegistryInterface $registry): void
    {
        // Import all the WP REST controllers
        $rootController = [\App\Http\Controllers\WpRest\RootController::class, 'index'];
        $settingsController = [\App\Http\Controllers\WpRest\RootController::class, 'settings'];
        $saveSettingsController = [\App\Http\Controllers\WpRest\RootController::class, 'saveSettings'];
        $viewConfigController = [\App\Http\Controllers\WpRest\RootController::class, 'viewConfig'];
        $usersController = [\App\Http\Controllers\WpRest\RootController::class, 'users'];
        $meController = [\App\Http\Controllers\WpRest\RootController::class, 'me'];
        $themesController = [\App\Http\Controllers\WpRest\ThemesController::class, 'index'];
        $themeShowController = [\App\Http\Controllers\WpRest\ThemesController::class, 'show'];
        $typesController = [\App\Http\Controllers\WpRest\TypesController::class, 'types'];
        $typeController = [\App\Http\Controllers\WpRest\TypesController::class, 'type'];
        $taxonomiesController = [\App\Http\Controllers\WpRest\TypesController::class, 'taxonomies'];
        $taxonomyController = [\App\Http\Controllers\WpRest\TypesController::class, 'taxonomy'];
        $templatesController = [\PrestoWorld\Modules\BookPress\Controllers\Http\BookPressTemplatesController::class, 'index'];
        $templatesLookupController = [\PrestoWorld\Modules\BookPress\Controllers\Http\BookPressTemplatesController::class, 'lookup'];
        $revisionsController = [\App\Http\Controllers\WpRest\RevisionsController::class, 'index'];
        $templateShowController = [\PrestoWorld\Modules\BookPress\Controllers\Http\BookPressTemplatesController::class, 'show'];
        $templateCreateController = [\PrestoWorld\Modules\BookPress\Controllers\Http\BookPressTemplatesController::class, 'create'];
        $templateMutateController = [\PrestoWorld\Modules\BookPress\Controllers\Http\BookPressTemplatesController::class, 'mutate'];
        $templatePartsController = [\App\Http\Controllers\WpRest\TemplatePartsController::class, 'index'];
        $templatePartsLookupController = [\App\Http\Controllers\WpRest\TemplatePartsController::class, 'lookup'];
        $templatePartsRevisionsController = [\App\Http\Controllers\WpRest\RevisionsController::class, 'index'];
        $templatePartsShowController = [\App\Http\Controllers\WpRest\TemplatePartsController::class, 'show'];
        $templatePartsCreateController = [\App\Http\Controllers\WpRest\TemplatePartsController::class, 'create'];
        $templatePartsMutateController = [\App\Http\Controllers\WpRest\TemplatePartsController::class, 'mutate'];
        $globalStylesRevisionsController = [\App\Http\Controllers\WpRest\RevisionsController::class, 'index'];
        $globalStylesController = [\App\Http\Controllers\WpRest\GlobalStylesController::class, 'show'];
        $globalStylesMutateController = [\App\Http\Controllers\WpRest\GlobalStylesController::class, 'mutate'];
        $globalStylesBaseStylesController = [\App\Http\Controllers\WpRest\GlobalStylesController::class, 'baseStyles'];
        $globalStylesVariationsController = [\App\Http\Controllers\WpRest\GlobalStylesController::class, 'variations'];
        $patternsController = [\App\Http\Controllers\WpRest\PatternsController::class, 'patterns'];
        $patternsCategoriesController = [\App\Http\Controllers\WpRest\PatternsController::class, 'categories'];
        $blockEditorSettingsController = [\App\Http\Controllers\WpRest\BlockEditorController::class, 'settings'];
        $blockEditorAssetsController = [\App\Http\Controllers\WpRest\BlockEditorController::class, 'assets'];
        $blockEditorExportController = [\App\Http\Controllers\WpRest\BlockEditorController::class, 'export'];
        $blockEditorNavigationFallbackController = [\App\Http\Controllers\WpRest\BlockEditorController::class, 'navigationFallback'];
        $contentController = [\App\Http\Controllers\WpRest\ContentController::class, 'index'];
        $contentShowController = [\App\Http\Controllers\WpRest\ContentController::class, 'show'];
        $revisionsContentController = [\App\Http\Controllers\WpRest\RevisionsController::class, 'index'];
        $optionsController = [\PrestoWorld\Modules\BookPress\Controllers\Http\BookPressOptionsController::class, 'handle'];

        // Define all routes with the BookPress prefix
        $routes = [
            // Root
            ['GET', '/wp-json', $rootController],
            // Settings
            ['GET', '/wp-json/wp/v2/settings', $settingsController],
            ['POST', '/wp-json/wp/v2/settings', $saveSettingsController],
            ['GET', '/wp-json/wp/v2/view-config', $viewConfigController],
            ['GET', '/wp-json/wp/v2/users', $usersController],
            ['GET', '/wp-json/wp/v2/users/me', $meController],
            // Themes
            ['GET', '/wp-json/wp/v2/themes', $themesController],
            ['GET', '/wp-json/wp/v2/themes/{stylesheet}', $themeShowController],
            // Types / Taxonomies
            ['GET', '/wp-json/wp/v2/types', $typesController],
            ['GET', '/wp-json/wp/v2/types/{slug}', $typeController],
            ['GET', '/wp-json/wp/v2/taxonomies', $taxonomiesController],
            ['GET', '/wp-json/wp/v2/taxonomies/{slug}', $taxonomyController],
            // Templates
            ['GET', '/wp-json/wp/v2/templates', $templatesController],
            ['GET', '/wp-json/wp/v2/templates/lookup', $templatesLookupController],
            ['GET', '/wp-json/wp/v2/templates/{id::.+}/revisions', $revisionsController],
            ['GET', '/wp-json/wp/v2/templates/{id::.*}', $templateShowController],
            ['POST', '/wp-json/wp/v2/templates', $templateCreateController],
            ['POST', '/wp-json/wp/v2/templates/{id::.*}', $templateMutateController],
            // Template Parts
            ['GET', '/wp-json/wp/v2/template-parts', $templatePartsController],
            ['GET', '/wp-json/wp/v2/template-parts/lookup', $templatePartsLookupController],
            ['GET', '/wp-json/wp/v2/template-parts/{id::.+}/revisions', $templatePartsRevisionsController],
            ['GET', '/wp-json/wp/v2/template-parts/{id::.*}', $templatePartsShowController],
            ['POST', '/wp-json/wp/v2/template-parts', $templatePartsCreateController],
            ['POST', '/wp-json/wp/v2/template-parts/{id::.*}', $templatePartsMutateController],
            // Global Styles
            ['GET', '/wp-json/wp/v2/global-styles/{id}/revisions', $globalStylesRevisionsController],
            ['GET', '/wp-json/wp/v2/global-styles/{id}', $globalStylesController],
            ['POST', '/wp-json/wp/v2/global-styles/{id}', $globalStylesMutateController],
            ['GET', '/wp-json/wp/v2/global-styles/themes/{stylesheet}', $globalStylesBaseStylesController],
            ['GET', '/wp-json/wp/v2/global-styles/themes/{stylesheet}/variations', $globalStylesVariationsController],
            // Block Patterns
            ['GET', '/wp-json/wp/v2/block-patterns/patterns', $patternsController],
            ['GET', '/wp-json/wp/v2/block-patterns/categories', $patternsCategoriesController],
            // Block Editor
            ['GET', '/wp-json/wp-block-editor/v1/settings', $blockEditorSettingsController],
            ['GET', '/wp-json/wp-block-editor/v1/assets', $blockEditorAssetsController],
            ['GET', '/wp-json/wp-block-editor/v1/export', $blockEditorExportController],
            ['GET', '/wp-json/wp-block-editor/v1/navigation-fallback', $blockEditorNavigationFallbackController],
            // Content (posts, pages, blocks, etc.)
            ['GET', '/wp-json/wp/v2/{restBase}', $contentController],
            ['GET', '/wp-json/wp/v2/{restBase}/{id}', $contentShowController],
            ['GET', '/wp-json/wp/v2/{restBase}/{id}/revisions', $revisionsContentController],
            // Options (catch-all)
            ['OPTIONS', '/wp-json/{restPath::.+}', $optionsController],
        ];

        foreach ($routes as [$method, $path, $action]) {
            $registry->addRoute(
                $method,
                '/bookpress/{siteId}' . $path,
                $action,
                RouteRegistryInterface::PRIORITY_MODULE,
            );
        }
    }

    /**
     * Owner-scoped site APIs for a BookPress sub-site: dashboard, layout,
     * catalog (products/categories/tags) and site settings.
     *
     * All paths are under {prefix}/api/{siteId}/… so they never collide with
     * the Nhanh.vn account API ({prefix}/api/nhanh/…) which is registered
     * first — that one is static (no path params) and wins anyway.
     */
    private function registerSiteApiRoutes(RouteRegistryInterface $registry): void
    {
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base = $prefix . '/api';

        $siteCatalog = [SiteCatalogController::class, 'handle'];
        $siteSettings = [SiteSettingsController::class, 'handle'];
        $siteThemes = [SiteThemesController::class, 'handle'];

        $registry->addRoute('GET', $base . '/{siteId}', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);

        // Explicit /site + /domain tails: SiteSettingsController dispatches
        // on the tail after /bookpress/api/{siteId}, so the bare {siteId}
        // routes above alone could never reach showSite()/updateSite().
        $registry->addRoute('GET', $base . '/{siteId}/site', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/site', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/site', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/domain', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/domain', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/domain', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', $base . '/{siteId}/domain', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);

        // Theme management (list / activate / install) for this sub-site.
        $registry->addRoute('GET', $base . '/{siteId}/themes', $siteThemes, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/themes/installed', $siteThemes, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/themes/activate', $siteThemes, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/themes/install', $siteThemes, RouteRegistryInterface::PRIORITY_MODULE);

        $registry->addRoute('GET', $base . '/{siteId}/catalog/products', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/catalog/products', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/catalog/products/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/catalog/products/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', $base . '/{siteId}/catalog/products/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/catalog/product-links', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/catalog/orders', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/catalog/logs', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', $base . '/{siteId}/catalog/logs', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/catalog/customers', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);

        $registry->addRoute('GET', $base . '/{siteId}/catalog/categories', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/catalog/categories/tree', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/catalog/categories', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/catalog/categories/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', $base . '/{siteId}/catalog/categories/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);

        $registry->addRoute('GET', $base . '/{siteId}/catalog/tags', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/catalog/tags', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/catalog/tags/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', $base . '/{siteId}/catalog/tags/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);

        $registry->addRoute('POST', $base . '/{siteId}/catalog/import', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);

        $registry->addRoute('POST', $base . '/{siteId}/catalog/preview', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);

        $registry->addRoute('GET', $base . '/{siteId}/catalog/import-settings', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/catalog/import-settings', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/catalog/import-settings', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);

        // Storefront cart & checkout — open to all visitors (guests + logged-in users).
        $siteCart = [SiteCartController::class, 'handle'];
        $registry->addRoute('GET', $base . '/{siteId}/cart', $siteCart, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/cart/items', $siteCart, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PATCH', $base . '/{siteId}/cart/items/{itemKey}', $siteCart, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/cart/items/{itemKey}', $siteCart, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', $base . '/{siteId}/cart/items/{itemKey}', $siteCart, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/checkout', $siteCart, RouteRegistryInterface::PRIORITY_MODULE);
    }

    private function registerApiRoutes(RouteRegistryInterface $registry): void
    {
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $apiPrefix = $prefix . '/api';
        $controller = BookPressController::class;

        $routes = [
            ['GET', rtrim($apiPrefix, '/'), [$controller, 'index']],
            ['POST', rtrim($apiPrefix, '/'), [$controller, 'store']],
            ['GET', rtrim($apiPrefix, '/') . '/{id}', [$controller, 'show']],
            ['PUT', rtrim($apiPrefix, '/') . '/{id}', [$controller, 'update']],
            ['DELETE', rtrim($apiPrefix, '/') . '/{id}', [$controller, 'delete']],
        ];

        foreach ($routes as [$method, $path, $action]) {
            $registry->addRoute($method, $path, $action, RouteRegistryInterface::PRIORITY_MODULE);
        }
    }

    /**
     * Per-account Nhanh.vn endpoints (connection CRUD, test, sync, jobs).
     * Auth + scope come from the request's auth token inside the controller.
     */
    private function registerNhanhRoutes(RouteRegistryInterface $registry): void
    {
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base = $prefix . '/api/nhanh';
        $action = [NhanhAccountController::class, 'handle'];

        $routes = [
            ['GET', $base . '/connection'],
            ['POST', $base . '/connection'],
            ['PUT', $base . '/connection'],
            ['DELETE', $base . '/connection'],
            ['POST', $base . '/connection/test'],
            ['POST', $base . '/connection/oauth-prepare'],
            ['GET', $base . '/resources'],
            ['POST', $base . '/sync'],
            ['GET', $base . '/jobs'],
            ['GET', $base . '/jobs/{job}'],
            ['POST', $base . '/jobs/{job}/cancel'],
        ];

        foreach ($routes as [$method, $path]) {
            $registry->addRoute($method, $path, $action, RouteRegistryInterface::PRIORITY_MODULE);
        }

        // Site-scoped OAuth callback (with {siteId} in URL)
        $registry->addRoute(
            'GET',
            $prefix . '/{siteId}/api/nhanh/oauth-callback',
            [NhanhAccountController::class, 'oauthCallback'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'GET',
            $base . '/oauth-callback',
            $action,
            RouteRegistryInterface::PRIORITY_MODULE,
        );
    }

    /**
     * Per-account product audit endpoints (locked/pending list + manual
     * unlock). Account-scoped like the Nhanh API — ownership is resolved
     * from stores.owner_id inside the repository query.
     */
    private function registerAuditRoutes(RouteRegistryInterface $registry): void
    {
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base = $prefix . '/api/audit';
        $action = [ProductAuditController::class, 'handle'];

        $routes = [
            ['GET', $base . '/products'],
            ['POST', $base . '/products/{id}/unlock'],
        ];

        foreach ($routes as [$method, $path]) {
            $registry->addRoute($method, $path, $action, RouteRegistryInterface::PRIORITY_MODULE);
        }
    }

    /**
     * Cross-sales link + stock sync endpoints.
     *
     * Site-scoped like other BookPress site APIs: /bookpress/api/{siteId}/cross-sales/...
     * The siteId resolves to a business_id via SiteContextResolver, which scopes
     * all link CRUD and stock sync operations.
     */
    private function registerCrossSalesRoutes(RouteRegistryInterface $registry): void
    {
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base = $prefix . '/api/{siteId}/cross-sales';
        $action = [CrossSalesController::class, 'handle'];

        $routes = [
            ['GET',  $base . '/links'],
            ['POST', $base . '/links'],
            ['DELETE', $base . '/links/{linkId}'],
            ['PATCH', $base . '/links/{linkId}/status'],
            ['GET',  $base . '/rules'],
            ['POST', $base . '/rules'],
            ['DELETE', $base . '/rules/{ruleId}'],
            ['PATCH', $base . '/rules/{ruleId}/status'],
            ['POST', $base . '/sync'],
            ['POST', $base . '/reconcile'],
        ];

        foreach ($routes as [$method, $path]) {
            $registry->addRoute($method, $path, $action, RouteRegistryInterface::PRIORITY_MODULE);
        }
    }

    /**
     * Per-account Facebook Graph API endpoints (connection CRUD, OAuth
     * callback, pages, posts, comments). Account-scoped like the Nhanh API.
     */
    private function registerFacebookRoutes(RouteRegistryInterface $registry): void
    {
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base = $prefix . '/api/facebook';
        $action = [FacebookAccountController::class, 'handle'];

        $routes = [
            ['GET', $base . '/connection'],
            ['POST', $base . '/connection'],
            ['PUT', $base . '/connection'],
            ['DELETE', $base . '/connection'],
            ['POST', $base . '/connection/test'],
            ['GET', $base . '/oauth-callback'],
            ['GET', $base . '/pages'],
            ['GET', $base . '/posts'],
            ['GET', $base . '/comments'],
            ['POST', $base . '/posts/{postId}/comment'],
        ];

        foreach ($routes as [$method, $path]) {
            $registry->addRoute($method, $path, $action, RouteRegistryInterface::PRIORITY_MODULE);
        }
    }

    /**
     * Register the BookPress product-import extension into
     * NhanhDataConnector's options registry when that module is present.
     * Soft dependency: no registry bound (module disabled / bare install)
     * means Nhanh imports run unfiltered, exactly as before. Idempotent —
     * the registry dedupes by extension key.
     */
    private function registerNhanhImportExtension(): void
    {
        $registryClass = 'PrestoWorld\\Modules\\NhanhSync\\Extension\\SyncOptionsExtensionRegistry';
        if (!class_exists($registryClass)) {
            return;
        }

        try {
            if (!$this->app->has($registryClass)) {
                return;
            }
            $registry = $this->app->make($registryClass);
            if ($registry instanceof \PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry) {
                $registry->register($this->resolve($this->app, BookPressProductImportExtension::class));
            }
        } catch (\Throwable) {
            // NhanhDataConnector unavailable: BookPress keeps working,
            // its catalog import simply runs without the category filter.
        }
    }

    private function bindRepositories(): void
    {
        $prefix = fn (Application $app): string => (string) ($app->config('bookpress.table_prefix', 'pw_') ?: 'pw_');
        $db = fn (Application $app): DatabaseInterface => $this->resolveDatabase($app);

        $bindings = [
            StoreRepositoryInterface::class => StoreRepository::class,
            SubsiteRepositoryInterface::class => SubsiteRepository::class,
            DomainRepositoryInterface::class => DomainRepository::class,
            VoucherRepositoryInterface::class => VoucherRepository::class,
            ThemeRepositoryInterface::class => ThemeRepository::class,
            ProductRepositoryInterface::class => ProductRepository::class,
            CategoryRepositoryInterface::class => CategoryRepository::class,
            TagRepositoryInterface::class => TagRepository::class,
            CrossSalesLinkRepositoryInterface::class => CrossSalesLinkRepository::class,
            CrossSalesMappingRuleRepositoryInterface::class => CrossSalesMappingRuleRepository::class,
            BookPressTemplateRepositoryInterface::class => BookPressTemplateRepository::class,
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }

        $this->app->singleton(\PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface::class, fn (Application $app) => new \PrestoWorld\Modules\BookPress\Storage\BookPress\ContextRepository($db($app), $prefix($app)));

        // Site context resolver: single place that resolves a sub-site + store
        // and exposes the owner id for authorization.
        $this->app->singleton(SiteContextResolver::class, function (Application $app) {
            return new SiteContextResolver(
                $app,
                $this->resolve($app, RouteResolverInterface::class),
                $this->resolveDatabase($app),
            );
        });

        // Nhanh.vn → BookPress catalog importer (writes into pw_products).
        $this->app->singleton(CatalogImportService::class, function (Application $app) {
            return new CatalogImportService(
                new \PrestoWorld\Modules\BookPress\Service\EcommerceNhanhProductSource(
                    $this->resolve($app, \PrestoWorld\Modules\Ecommerce\Services\NhanhClient::class)
                ),
                $this->resolve($app, ProductRepositoryInterface::class),
                $app,
                null,
                null,
                $this->resolve($app, \Cycle\Database\DatabaseInterface::class),
            );
        });

        // Nhanh product-import options extension (categories filter).
        $this->app->singleton(BookPressProductImportExtension::class, function (Application $app) {
            return new BookPressProductImportExtension(
                $this->resolve($app, CategoryRepositoryInterface::class),
                $app,
            );
        });

        // Cross-sales stock sync service — links products between subsites
        // and keeps stock in sync when a sale happens on either side.
        $this->app->singleton(CrossSalesStockSyncService::class, function (Application $app) {
            return new CrossSalesStockSyncService(
                $this->resolve($app, CrossSalesLinkRepositoryInterface::class),
                $this->resolve($app, ProductVariantRepositoryInterface::class),
            );
        });

        // Auto-link service — used by the CLI command and by the Nhanh.vn
        // product puller so freshly imported cheephub (BOL) products are
        // linked to bookowl in the same sync job.
        $this->app->singleton(CrossSalesAutoLinkService::class, function (Application $app) {
            return new CrossSalesAutoLinkService(
                $this->resolve($app, SubsiteRepositoryInterface::class),
                $this->resolve($app, ProductRepositoryInterface::class),
                $this->resolve($app, CrossSalesLinkRepositoryInterface::class),
                $this->resolve($app, CrossSalesMappingRuleRepositoryInterface::class),
            );
        });
    }

    private function headlessBusinessId(Application $app): string
    {
        $value = $app->config('bookpress.headless.business_id', '');

        if (is_string($value)) {
            return $value;
        }

        return is_int($value) || is_float($value) ? (string) $value : '';
    }

    private function tablePrefix(Application $app): string
    {
        $prefix = $app->config('bookpress.table_prefix');

        if (is_string($prefix) && $prefix !== '') {
            return $prefix;
        }

        $fallback = $app->config('book-catalog.table_prefix', 'pw_');

        return is_string($fallback) && $fallback !== '' ? $fallback : 'pw_';
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $abstract
     *
     * @return T
     */
    private function resolve(Application $app, string $abstract): object
    {
        $instance = $app->make($abstract);

        if (!$instance instanceof $abstract) {
            throw new \RuntimeException(sprintf('%s is not bound in the container.', $abstract));
        }

        return $instance;
    }

    private function resolveDatabase(Application $app): DatabaseInterface
    {
        $db = $app->make(DatabaseInterface::class);

        if (!$db instanceof DatabaseInterface) {
            throw new \RuntimeException('DatabaseInterface is not bound in the container.');
        }

        return $db;
    }

private function registerSharedAdminBridge(): void
    {
        if (!class_exists(\PrestoWorld\Bridge\WordPress\Admin\Integration\SharedAdminBridge::class)) {
            return;
        }
        if (!$this->app->has(\Witals\Framework\Contracts\Container::class)) {
            return;
        }

        try {
            $bridge = new \PrestoWorld\Bridge\WordPress\Admin\Integration\SharedAdminBridge($this->app);
            if (!$bridge->hasSharedManager()) {
                return;
            }

            $adapterClass = \PrestoWorld\Bridge\WordPress\Admin\Integration\WpAdminPageAdapter::class;
            if (!class_exists($adapterClass)) {
                return;
            }

            // Register main pages

            $pages = [
                ['slug' => 'bookpress-site-dashboard', 'title' => 'Tổng quan sub-site', 'menuTitle' => 'Tổng quan sub-site', 'icon' => 'dashicons-dashboard', 'position' => 62, 'component' => 'bookpress-site-dashboard'],
                ['slug' => 'bookpress-catalog', 'title' => 'Sản phẩm & Danh mục', 'menuTitle' => 'Sản phẩm & Danh mục', 'icon' => 'dashicons-cart', 'position' => 63, 'component' => 'bookpress-catalog'],
                ['slug' => 'bookpress-orders', 'title' => 'Đơn hàng', 'menuTitle' => 'Đơn hàng', 'icon' => 'dashicons-cart', 'position' => 63, 'component' => 'bookpress-orders'],
                ['slug' => 'bookpress-order-detail', 'title' => 'Chi tiết đơn hàng', 'menuTitle' => 'Chi tiết đơn hàng', 'icon' => 'dashicons-cart', 'position' => 63, 'component' => 'bookpress-order-detail'],
                ['slug' => 'bookpress-layout', 'title' => 'Giao diện & Trình chỉnh sửa', 'menuTitle' => 'Giao diện & Trình chỉnh sửa', 'icon' => 'dashicons-edit', 'position' => 64, 'component' => 'bookpress-layout'],
                ['slug' => 'bookpress-themes', 'title' => 'Cài đặt giao diện', 'menuTitle' => 'Cài đặt giao diện', 'icon' => 'dashicons-art', 'position' => 64, 'component' => 'bookpress-themes'],
                ['slug' => 'bookpress-settings', 'title' => 'Thông tin cửa hàng & Voucher', 'menuTitle' => 'Thông tin cửa hàng & Voucher', 'icon' => 'dashicons-admin-settings', 'position' => 65, 'component' => 'bookpress-settings'],
                ['slug' => 'bookpress-facebook', 'title' => 'Kết nối Facebook', 'menuTitle' => 'Kết nối Facebook', 'icon' => 'dashicons-share', 'position' => 67, 'component' => 'bookpress-facebook'],
                ['slug' => 'bookpress-facebook-crawl', 'title' => 'Facebook Crawl (CDP)', 'menuTitle' => 'Facebook Crawl (CDP)', 'icon' => 'dashicons-browser', 'position' => 68, 'component' => 'bookpress-facebook-crawl'],
                ['slug' => 'bookpress-rental', 'title' => 'Cho thuê sách', 'menuTitle' => 'Cho thuê sách', 'icon' => 'dashicons-book-alt', 'position' => 67, 'component' => 'bookpress-rental'],
            ];

            foreach ($pages as $p) {
                $bridge->registerPage(new $adapterClass(
                    slug: $p['slug'],
                    title: $p['title'],
                    menuTitle: $p['menuTitle'],
                    capability: 'manage_options',
                    parentSlug: 'bookpress',
                    icon: $p['icon'],
                    position: $p['position'],
                    renderCallback: function () use ($p) {
                        echo '<div id="presto-admin-root" data-page="' . htmlspecialchars($p['slug'], ENT_QUOTES) . '" data-context="wp-admin"></div>';
                    },
                    spaComponent: $p['component']
                ));
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

}
