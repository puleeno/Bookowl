<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Gutenberg\Kernel\Kernel;
use PrestoWorld\Modules\ContextBuilder\Gutenberg\GutenbergIntegration;
use PrestoWorld\Modules\OwlPress\ContextLoader\OwlPressContextLoader;
use PrestoWorld\Modules\OwlPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Contracts\DomainRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\OwlPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Controllers\Http\OwlPressController;
use PrestoWorld\Modules\OwlPress\Controllers\Http\NhanhAccountController;
use PrestoWorld\Modules\OwlPress\Controllers\Http\SiteCatalogController;
use PrestoWorld\Modules\OwlPress\Controllers\Http\SiteDashboardController;
use PrestoWorld\Modules\OwlPress\Controllers\Http\SiteLayoutController;
use PrestoWorld\Modules\OwlPress\Controllers\Http\SiteSettingsController;
use PrestoWorld\Modules\OwlPress\Controllers\Http\SubsiteController;
use PrestoWorld\Modules\OwlPress\Headless\OwlPressProvider;
use PrestoWorld\Modules\OwlPress\Service\CatalogImportService;
use PrestoWorld\Modules\OwlPress\Service\SiteContextResolver;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\CategoryRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\DomainRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\ProductRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\RouteResolverRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\StoreRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\SubsiteRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\TagRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\ThemeRepository;
use PrestoWorld\Modules\OwlPress\Storage\OwlPress\VoucherRepository;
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
            $metadata = ['name' => 'owlpress'];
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

        $this->app->singleton(OwlPressProvider::class, function (Application $app): OwlPressProvider {
            return new OwlPressProvider(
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
            );
        });

        $this->registerContextBuilder();

        // Always register OwlPressContextLoader — context-builder may or may not
        // be loaded, but OwlPress needs its own context loader regardless.
        $this->app->singleton(OwlPressContextLoader::class, function (Application $app): OwlPressContextLoader {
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
                'owlpress',
                'OwlPress Site',
                ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
            );

            // Resolve the gutenberg kernel (bound by context-builder) so the
            // loader can re-key its template/pattern sources per subsite.
            $kernel = $this->app->has(Kernel::class) ? $this->resolve($app, Kernel::class) : null;

            return new OwlPressContextLoader(
                $blockRegistry,
                $baseLoader,
                $contextType,
                $this->resolve($app, ThemeRepositoryInterface::class),
                $kernel,
                $app,
            );
        });
    }

    /**
     * Register gutenberg-core context builder services for OwlPress:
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
            'owlpress_home',
            'OwlPress Home',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'owlpress_catalog',
            'OwlPress Catalog',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'owlpress_vouchers',
            'OwlPress Vouchers',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'owlpress_about',
            'OwlPress About',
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
        $this->registerRoutes();

        DashboardSubsystem::register(
            $this->app,
            'marketing',
            'Phân phối OwlPress',
            'OwlPress Sub-site, Voucher, Hội sách',
            'Globe',
            60,
        );

        $this->registerNhanhScreen();
        $this->registerSiteScreens();
        $this->registerSharedAdminBridge();
    }

    /**
     * Register the OwlPress site-dashboard screens (catalog, layout, settings)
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
                'id' => 'owlpress-site-dashboard',
                'title' => 'Tổng quan sub-site',
                'icon' => 'Layout',
                'position' => 62,
                'url' => '#/owlpress-site-dashboard',
            ],
            [
                'id' => 'owlpress-catalog',
                'title' => 'Sản phẩm & Danh mục',
                'icon' => 'Package',
                'position' => 63,
                'url' => '#/owlpress-catalog',
            ],
            [
                'id' => 'owlpress-layout',
                'title' => 'Giao diện & Trình chỉnh sửa',
                'icon' => 'Edit',
                'position' => 64,
                'url' => '#/owlpress-layout',
            ],
            [
                'id' => 'owlpress-settings',
                'title' => 'Thông tin cửa hàng & Voucher',
                'icon' => 'Settings',
                'position' => 65,
                'url' => '#/owlpress-settings',
            ],
            [
                'id' => 'owlpress-rental',
                'title' => 'Cho thuê sách',
                'icon' => 'BookOpen',
                'position' => 66,
                'url' => '#/owlpress-rental',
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
     * Dashboard screen + menu entry for the per-account Nhanh.vn connection.
     * The screen id must match the "screens" key in manifest.json so the SPA
     * resolves the bundle from /assets/modules/OwlPress/.
     */
    private function registerNhanhScreen(): void
    {
        if (
            $this->app->has(DashboardScreenRegistryInterface::class)
            && class_exists(\PrestoWorld\Admin\Screen\Screen::class)
        ) {
            $registry = $this->app->make(DashboardScreenRegistryInterface::class);
            if ($registry instanceof DashboardScreenRegistryInterface && $registry->getScreen('owlpress-nhanh') === null) {
                $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
                    id: 'owlpress-nhanh',
                    title: 'Kết nối Nhanh.vn',
                    icon: 'RefreshCw',
                    position: 61,
                    component: null,
                    source: 'module',
                ));
            }
        }

        if (!$this->app->has(MenuContextRepository::class)) {
            return;
        }

        $menu = $this->app->make(MenuContextRepository::class);
        if ($menu instanceof MenuContextRepository) {
            $menu->registerItem(
                'marketing',
                'Kết nối Nhanh.vn',
                '#/owlpress-nhanh',
                icon: 'RefreshCw',
                priority: 40,
                id: 'owlpress-nhanh',
                screenId: 'owlpress-nhanh',
            );
        }
    }

    public function getName(): string
    {
        return 'OwlPress';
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

        // Account-scoped Nhanh.vn API first: the generic /owlpress/{siteId}/…
        // routes would otherwise swallow /owlpress/api/nhanh/… paths.
        $this->registerNhanhRoutes($registry);

        // Per-subsite OwlPress site dashboard + owner-scoped APIs. These must
        // be registered BEFORE the /owlpress/{siteId} catch-all routes below.
        $this->registerSiteApiRoutes($registry);

        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/dashboard',
            [SiteDashboardController::class, '__invoke'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/dashboard/{screenId::[a-z0-9\\-]+}',
            [SiteDashboardController::class, '__invoke'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // BookPress subsite site editor — must be registered BEFORE the generic
        // /owlpress/{siteId}/{pageType}/{slug} catch-all, otherwise
        // /owlpress/<siteId>/site-editor/<pageType> is captured as
        // pageType=site-editor and the editor never opens. The controller
        // needs the siteId too, so it can resolve the subsite-scoped context
        // type (owlpress_<siteId>_<pageType>) instead of the global one.
        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/site-editor',
            [\App\Http\Controllers\SiteEditorController::class, 'show'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/site-editor/{contextType::[a-z0-9_\-]+}',
            [\App\Http\Controllers\SiteEditorController::class, 'show'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/site-editor/assets/{path::.*}',
            [\App\Http\Controllers\SiteEditorController::class, 'asset'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/layout/{pageType}',
            [SiteLayoutController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'PUT',
            '/owlpress/{siteId}/layout/{pageType}',
            [SiteLayoutController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'POST',
            '/owlpress/{siteId}/layout/{pageType}',
            [SiteLayoutController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/{pageType}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/{pageType}/{slug}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/owlpress/{siteId}/product/{sku}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $this->registerApiRoutes($registry);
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
        $prefix = rtrim((string) $this->app->config('owlpress.route_prefix', '/owlpress'), '/');
        $base = $prefix . '/api';

        $siteCatalog = [SiteCatalogController::class, 'handle'];
        $siteSettings = [SiteSettingsController::class, 'handle'];

        $registry->addRoute('GET', $base . '/{siteId}', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}', $siteSettings, RouteRegistryInterface::PRIORITY_MODULE);

        $registry->addRoute('GET', $base . '/{siteId}/catalog/products', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', $base . '/{siteId}/catalog/products', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $base . '/{siteId}/catalog/products/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT', $base . '/{siteId}/catalog/products/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', $base . '/{siteId}/catalog/products/{id}', $siteCatalog, RouteRegistryInterface::PRIORITY_MODULE);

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
    }

    private function registerApiRoutes(RouteRegistryInterface $registry): void
    {
        $prefix = rtrim((string) $this->app->config('owlpress.route_prefix', '/owlpress'), '/');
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
        $prefix = rtrim((string) $this->app->config('owlpress.route_prefix', '/owlpress'), '/');
        $base = $prefix . '/api/nhanh';
        $action = [NhanhAccountController::class, 'handle'];

        $routes = [
            ['GET', $base . '/connection'],
            ['POST', $base . '/connection'],
            ['PUT', $base . '/connection'],
            ['DELETE', $base . '/connection'],
            ['POST', $base . '/connection/test'],
            ['GET', $base . '/resources'],
            ['POST', $base . '/sync'],
            ['GET', $base . '/jobs'],
            ['GET', $base . '/jobs/{job}'],
            ['POST', $base . '/jobs/{job}/cancel'],
        ];

        foreach ($routes as [$method, $path]) {
            $registry->addRoute($method, $path, $action, RouteRegistryInterface::PRIORITY_MODULE);
        }
    }

    private function bindRepositories(): void
    {
        $prefix = fn (Application $app): string => (string) ($app->config('owlpress.table_prefix', 'pw_') ?: 'pw_');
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
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }

        // Site context resolver: single place that resolves a sub-site + store
        // and exposes the owner id for authorization.
        $this->app->singleton(SiteContextResolver::class, function (Application $app) {
            return new SiteContextResolver(
                $app,
                $this->resolve($app, RouteResolverInterface::class),
                $this->resolveDatabase($app),
            );
        });

        // Nhanh.vn → BookPress catalog importer (writes into pw_owlpress_products).
        $this->app->singleton(CatalogImportService::class, function (Application $app) {
            return new CatalogImportService(
                new \PrestoWorld\Modules\OwlPress\Service\EcommerceNhanhProductSource(
                    $this->resolve($app, \PrestoWorld\Modules\Ecommerce\Services\NhanhClient::class)
                ),
                $this->resolve($app, ProductRepositoryInterface::class),
                $app,
            );
        });
    }

    private function headlessBusinessId(Application $app): string
    {
        $value = $app->config('owlpress.headless.business_id', '');

        if (is_string($value)) {
            return $value;
        }

        return is_int($value) || is_float($value) ? (string) $value : '';
    }

    private function tablePrefix(Application $app): string
    {
        $prefix = $app->config('owlpress.table_prefix');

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
            $bridge->registerPage(new $adapterClass(
                slug: 'owlpress',
                title: 'BookPress',
                menuTitle: 'BookPress',
                capability: 'manage_options',
                parentSlug: null,
                icon: 'dashicons-book-alt',
                position: 60,
                renderCallback: function () {
                    echo '<div id="presto-admin-root" data-page="owlpress" data-context="wp-admin"></div>';
                },
                spaComponent: 'owlpress'
            ));

            $pages = [
                ['slug' => 'owlpress-site-dashboard', 'title' => 'Tổng quan sub-site', 'menuTitle' => 'Tổng quan sub-site', 'icon' => 'dashicons-dashboard', 'position' => 62, 'component' => 'owlpress-site-dashboard'],
                ['slug' => 'owlpress-catalog', 'title' => 'Sản phẩm & Danh mục', 'menuTitle' => 'Sản phẩm & Danh mục', 'icon' => 'dashicons-cart', 'position' => 63, 'component' => 'owlpress-catalog'],
                ['slug' => 'owlpress-layout', 'title' => 'Giao diện & Trình chỉnh sửa', 'menuTitle' => 'Giao diện & Trình chỉnh sửa', 'icon' => 'dashicons-edit', 'position' => 64, 'component' => 'owlpress-layout'],
                ['slug' => 'owlpress-settings', 'title' => 'Thông tin cửa hàng & Voucher', 'menuTitle' => 'Thông tin cửa hàng & Voucher', 'icon' => 'dashicons-admin-settings', 'position' => 65, 'component' => 'owlpress-settings'],
                ['slug' => 'owlpress-nhanh', 'title' => 'Kết nối Nhanh.vn', 'menuTitle' => 'Kết nối Nhanh.vn', 'icon' => 'dashicons-update', 'position' => 66, 'component' => 'owlpress-nhanh'],
                ['slug' => 'owlpress-rental', 'title' => 'Cho thuê sách', 'menuTitle' => 'Cho thuê sách', 'icon' => 'dashicons-book-alt', 'position' => 67, 'component' => 'owlpress-rental'],
            ];

            foreach ($pages as $p) {
                $bridge->registerPage(new $adapterClass(
                    slug: $p['slug'],
                    title: $p['title'],
                    menuTitle: $p['menuTitle'],
                    capability: 'manage_options',
                    parentSlug: 'owlpress',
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
