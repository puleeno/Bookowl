<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\AccessControl\ModulePermissionManager;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\ProductCreditsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\PostLinkRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Controllers\Http\RoyaltyController;
use PrestoWorld\Modules\OwlRoyalty\Controllers\Http\GiftController;
use PrestoWorld\Modules\OwlRoyalty\Controllers\Http\RoyaltyDashboardController;
use PrestoWorld\Modules\OwlRoyalty\Controllers\Http\OwlRoyaltySiteDashboardController;
use PrestoWorld\Modules\OwlRoyalty\Headless\OwlRoyaltyProvider;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Service\PointsCalculator;
use PrestoWorld\Modules\OwlRoyalty\Service\GiftService;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\RoyaltyRepository;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\GiftRepository;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\LinkedSiteRepository;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\ProductCreditsRepository;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\CustomerPointsRepository;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\RedemptionRepository;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\TransactionRepository;
use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\PostLinkRepository;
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
            $metadata = ['name' => 'owlroyalty'];
        }

        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        $this->bindRepositories();
        $this->bindServices();
        $this->bindHeadlessProvider();
        $this->registerMigrations();
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->registerPermissions();
        $this->registerDashboard();
    }

    private function bindRepositories(): void
    {
        $prefix = fn (Application $app): string => (string) ($app->config('owlroyalty.table_prefix', 'pw_') ?: 'pw_');
        $db = fn (Application $app): DatabaseInterface => $this->resolveDatabase($app);

        $bindings = [
            RoyaltyRepositoryInterface::class => RoyaltyRepository::class,
            GiftRepositoryInterface::class => GiftRepository::class,
            LinkedSiteRepositoryInterface::class => LinkedSiteRepository::class,
            ProductCreditsRepositoryInterface::class => ProductCreditsRepository::class,
            CustomerPointsRepositoryInterface::class => CustomerPointsRepository::class,
            RedemptionRepositoryInterface::class => RedemptionRepository::class,
            TransactionRepositoryInterface::class => TransactionRepository::class,
            PostLinkRepositoryInterface::class => PostLinkRepository::class,
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }
    }

    private function bindServices(): void
    {
        // RoyaltyContextResolver
        $this->app->singleton(RoyaltyContextResolver::class, function (Application $app): RoyaltyContextResolver {
            return new RoyaltyContextResolver(
                $app,
                $this->resolve($app, RouteResolverInterface::class),
                $this->resolve($app, RoyaltyRepositoryInterface::class),
                $this->resolve($app, LinkedSiteRepositoryInterface::class),
                $this->resolveDatabase($app),
            );
        });

        // PointsCalculator
        $this->app->singleton(PointsCalculator::class, function (Application $app): PointsCalculator {
            return new PointsCalculator(
                $this->resolve($app, ProductCreditsRepositoryInterface::class),
                $this->resolve($app, CustomerPointsRepositoryInterface::class),
                $this->resolve($app, TransactionRepositoryInterface::class),
            );
        });

        // GiftService
        $this->app->singleton(GiftService::class, function (Application $app): GiftService {
            return new GiftService(
                $this->resolve($app, GiftRepositoryInterface::class),
                $this->resolve($app, RedemptionRepositoryInterface::class),
                $this->resolve($app, CustomerPointsRepositoryInterface::class),
                $this->resolve($app, PointsCalculator::class),
                $this->resolveDatabase($app),
            );
        });
    }

    private function bindHeadlessProvider(): void
    {
        $this->app->singleton(OwlRoyaltyProvider::class, function (Application $app): OwlRoyaltyProvider {
            return new OwlRoyaltyProvider(
                $this->resolve($app, RoyaltyRepositoryInterface::class),
                $this->resolve($app, GiftRepositoryInterface::class),
                $this->resolve($app, CustomerPointsRepositoryInterface::class),
                $this->resolve($app, RedemptionRepositoryInterface::class),
                $this->resolve($app, ProductCreditsRepositoryInterface::class),
                $this->resolve($app, LinkedSiteRepositoryInterface::class),
                $this->resolve($app, TransactionRepositoryInterface::class),
                $this->resolve($app, RoyaltyContextResolver::class),
                $this->resolve($app, PointsCalculator::class),
                $this->resolve($app, GiftService::class),
                $this->headlessBusinessId($app),
            );
        });
    }

    private function registerMigrations(): void
    {
        if (!$this->app->has(\PrestoWorld\Database\MigrationRunner::class)) {
            return;
        }

        $runner = $this->app->make(\PrestoWorld\Database\MigrationRunner::class);
        $migrationsPath = $this->path . '/migrations';

        if (is_dir($migrationsPath)) {
            foreach (glob($migrationsPath . '/*.php') as $file) {
                $runner->registerMigration($file);
            }
        }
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

        $prefix = rtrim((string) $this->app->config('owlroyalty.route_prefix', '/owlroyalty'), '/');
        $apiPrefix = $prefix . '/api';

        // Site-scoped alias: the BookPress sub-site dashboard talks to
        // /bookpress/api/{site}/owlroyalty/… so every request of a site stays
        // under /bookpress/… . Same handlers, same auth — only the namespace
        // differs; the controllers normalise the path back to the canonical
        // /owlroyalty/api/… segments (see Service\ApiPath).
        $sitePrefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $scopedApiPrefix = $sitePrefix . '/api/{site}/owlroyalty';

        $add = function (string $method, string $path, mixed $action, int $priority = RouteRegistryInterface::PRIORITY_MODULE) use ($registry, $apiPrefix, $scopedApiPrefix): void {
            $registry->addRoute($method, $path, $action, $priority);

            if (str_starts_with($path, $apiPrefix . '/')) {
                $registry->addRoute($method, $scopedApiPrefix . substr($path, strlen($apiPrefix)), $action, $priority);
            }
        };

        // Main royalty API
        $royaltyController = RoyaltyController::class;
        $giftController = GiftController::class;
        $dashboardController = RoyaltyDashboardController::class;
        $royaltyPublicController = \PrestoWorld\Modules\OwlRoyalty\Controllers\Http\RoyaltyPublicController::class;

        // Royalty CRUD
        $add('GET', $apiPrefix . '/royalties', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/royalties', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/royalties/{id}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PUT', $apiPrefix . '/royalties/{id}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PATCH', $apiPrefix . '/royalties/{id}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('DELETE', $apiPrefix . '/royalties/{id}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Linked sites
        $add('GET', $apiPrefix . '/linked-sites', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/linked-sites', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PUT', $apiPrefix . '/linked-sites/{id}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PATCH', $apiPrefix . '/linked-sites/{id}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('DELETE', $apiPrefix . '/linked-sites/{id}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Product credits
        $add('GET', $apiPrefix . '/product-credits', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/product-credits', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PUT', $apiPrefix . '/product-credits/bulk', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PUT', $apiPrefix . '/product-credits/{productExternalId}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PATCH', $apiPrefix . '/product-credits/{productExternalId}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('DELETE', $apiPrefix . '/product-credits/{productExternalId}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Customers & Points
        $add('GET', $apiPrefix . '/customers', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/customers/{customerExternalId}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/customers/{customerExternalId}/adjust', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/customers/leaderboard', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Transactions
        $add('GET', $apiPrefix . '/transactions', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/transactions/summary', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Context resolution
        $add('GET', $apiPrefix . '/context/{slug}', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Points calculation & awarding (for order integration)
        $add('POST', $apiPrefix . '/points/calculate', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/points/award', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Membership tier thresholds (owner console "Hạng Thành Viên")
        $add('GET', $apiPrefix . '/tier-thresholds', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PUT', $apiPrefix . '/tier-thresholds', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PATCH', $apiPrefix . '/tier-thresholds', [$royaltyController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Gifts
        $add('GET', $apiPrefix . '/gifts', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/gifts', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/gifts/{externalId}', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PUT', $apiPrefix . '/gifts/{externalId}', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('PATCH', $apiPrefix . '/gifts/{externalId}', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('DELETE', $apiPrefix . '/gifts/{externalId}', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Redemptions
        $add('GET', $apiPrefix . '/redemptions', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/redemptions/{id}', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/redemptions/{id}/process', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Customer-facing APIs
        $add('GET', $apiPrefix . '/customer/gifts', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/customer/redemptions', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('POST', $apiPrefix . '/customer/redeem', [$giftController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/customer/dashboard', [$royaltyPublicController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/customer/history', [$royaltyPublicController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/customer/products', [$royaltyPublicController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/customer/posts', [$royaltyPublicController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Dashboard APIs
        $add('GET', $apiPrefix . '/dashboard', [$dashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/dashboard/stats', [$dashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/dashboard/royalties', [$dashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/dashboard/available-subsites', [$dashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/dashboard/available-products', [$dashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $add('GET', $apiPrefix . '/dashboard/site/{siteId}', [$dashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // OwlRoyalty site owner admin dashboard (manage)
        $siteDashboardController = OwlRoyaltySiteDashboardController::class;
        $registry->addRoute('GET', $prefix . '/{slug}/manage/dashboard', [$siteDashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $prefix . '/{slug}/manage/dashboard/{screen}', [$siteDashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Owner console at the short URL /{slug}/dashboard[/{screen}] — same
        // handler as /manage/dashboard (kept as a legacy alias): BookPress-style
        // dashboard managing the royalty site's content (gifts, redemptions,
        // linked sites, customers, transactions…).
        $registry->addRoute('GET', $prefix . '/{slug}/dashboard', [$siteDashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET', $prefix . '/{slug}/dashboard/{screen}', [$siteDashboardController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);

        // Customer-facing royalty pages (public). Each serves the HTML shell
        // that mounts the React storefront; the pages fetch their data from
        // /owlroyalty/api/customer/* instead of the URL itself.
        foreach (['', '/points', '/gifts', '/redemptions', '/history', '/products'] as $pagePath) {
            $registry->addRoute('GET', $prefix . '/{slug}' . $pagePath, [$royaltyPublicController, 'handle'], RouteRegistryInterface::PRIORITY_MODULE);
        }
    }

    private function registerPermissions(): void
    {
        if (!class_exists(ModulePermissionManager::class)) {
            return;
        }

        $modulePerm = $this->app->make(ModulePermissionManager::class);

        $modulePerm->registerModule('owlroyalty', 'Hệ Thống Tích Điểm', [
            'auto_roles' => true,
            'features' => ['view', 'create', 'edit', 'delete', 'manage', 'export', 'manage_gifts', 'manage_redemptions', 'manage_linked_sites', 'manage_product_credits', 'adjust_points'],
            'groups' => [
                [
                    'slug' => 'owlroyalty.team',
                    'name' => 'Royalty Team',
                    'description' => 'Nhóm quản lý hệ thống tích điểm',
                    'roles' => ['owlroyalty.viewer', 'owlroyalty.editor'],
                ],
            ],
            'roles' => [
                [
                    'slug' => 'owlroyalty.owner',
                    'name' => 'Chủ Royalty',
                    'description' => 'Người tạo và sở hữu hệ thống tích điểm',
                    'permissions' => [
                        'owlroyalty:view',
                        'owlroyalty:create',
                        'owlroyalty:edit',
                        'owlroyalty:delete',
                        'owlroyalty:manage',
                        'owlroyalty:manage_gifts',
                        'owlroyalty:manage_redemptions',
                        'owlroyalty:manage_linked_sites',
                        'owlroyalty:manage_product_credits',
                        'owlroyalty:adjust_points',
                        'owlroyalty:export',
                    ],
                ],
                [
                    'slug' => 'owlroyalty.partner',
                    'name' => 'Đối Tác Royalty',
                    'description' => 'BookPress được liên kết vào hệ thống tích điểm',
                    'permissions' => [
                        'owlroyalty:view',
                    ],
                ],
            ],
        ]);
    }

    private function registerDashboard(): void
    {
        DashboardSubsystem::register(
            $this->app,
            'owlroyalty',
            'Tích Điểm & Đổi Quà',
            'Hệ thống tích điểm & đổi quà cho nhóm BookPress',
            'Gift',
            70,
            'marketing',
        );

        if (
            !$this->app->has(DashboardScreenRegistryInterface::class)
            || !class_exists(\PrestoWorld\Admin\Screen\Screen::class)
        ) {
            return;
        }

        $registry = $this->app->make(DashboardScreenRegistryInterface::class);

        // 1. MAIN DASHBOARD (Root admin) - only stats + create OwlRoyalty
        $mainScreens = [
            [
                'id' => 'owlroyalty-dashboard',
                'title' => 'Tổng quan Royalty',
                'icon' => 'Gift',
                'position' => 71,
                'url' => '#/owlroyalty-dashboard',
                'permission' => 'owlroyalty:view',
            ],
        ];

        // 2. BOOKPRESS SUBSITE DASHBOARD - only create OwlRoyalty + link BookPress
        // Screen id is path-style so the sidebar URL reads
        // /bookpress/{siteId}/dashboard/owlroyalty/sites.
        $bookpressScreens = [
            [
                'id' => 'owlroyalty/sites',
                'title' => 'Quà tặng & Tích điểm',
                'icon' => 'Gift',
                'position' => 50,
                'url' => '#/owlroyalty/sites',
                'permission' => 'owlroyalty:view',
            ],
        ];

        // 3. OWLROYALTY SITE OWNER DASHBOARD (/owlroyalty/{slug}/dashboard) - 7 detailed screens
        $owlRoyaltySiteScreens = [
            [
                'id' => 'owlroyaltysite-dashboard',
                'title' => 'Tổng quan',
                'icon' => 'Gift',
                'position' => 10,
                'url' => '#/owlroyaltysite-dashboard',
                'permission' => 'owlroyalty:view',
            ],
            [
                'id' => 'owlroyaltysite-gifts',
                'title' => 'Quà Tặng & Đổi Quà',
                'icon' => 'Package',
                'position' => 20,
                'url' => '#/owlroyaltysite-gifts',
                'permission' => 'owlroyalty:manage_gifts',
            ],
            [
                'id' => 'owlroyaltysite-linked-sites',
                'title' => 'BookPress Liên Kết',
                'icon' => 'Link',
                'position' => 30,
                'url' => '#/owlroyaltysite-linked-sites',
                'permission' => 'owlroyalty:manage_linked_sites',
            ],
            [
                'id' => 'owlroyaltysite-product-credits',
                'title' => 'Cấu Hình Tích Điểm Sản Phẩm',
                'icon' => 'Settings',
                'position' => 40,
                'url' => '#/owlroyaltysite-product-credits',
                'permission' => 'owlroyalty:manage_product_credits',
            ],
            [
                'id' => 'owlroyaltysite-redemptions',
                'title' => 'Quản Lý Đổi Quà',
                'icon' => 'ShoppingBag',
                'position' => 50,
                'url' => '#/owlroyaltysite-redemptions',
                'permission' => 'owlroyalty:manage_redemptions',
            ],
            [
                'id' => 'owlroyaltysite-customers',
                'title' => 'Khách Hàng & Điểm',
                'icon' => 'Users',
                'position' => 60,
                'url' => '#/owlroyaltysite-customers',
                'permission' => 'owlroyalty:view',
            ],
            [
                'id' => 'owlroyaltysite-tiers',
                'title' => 'Hạng Thành Viên',
                'icon' => 'Sparkles',
                'position' => 65,
                'url' => '#/owlroyaltysite-tiers',
                'permission' => 'owlroyalty:view',
            ],
            [
                'id' => 'owlroyaltysite-transactions',
                'title' => 'Lịch Sử Giao Dịch',
                'icon' => 'Activity',
                'position' => 70,
                'url' => '#/owlroyaltysite-transactions',
                'permission' => 'owlroyalty:view',
            ],
        ];

        foreach ($mainScreens as $spec) {
            if ($registry->getScreen($spec['id']) === null) {
                $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
                    id: $spec['id'],
                    title: $spec['title'],
                    icon: $spec['icon'],
                    position: $spec['position'],
                    component: null,
                    source: 'module',
                    permission: $spec['permission'],
                ));
            }
        }

        foreach ($bookpressScreens as $spec) {
            if ($registry->getScreen($spec['id']) === null) {
                $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
                    id: $spec['id'],
                    title: $spec['title'],
                    icon: $spec['icon'],
                    position: $spec['position'],
                    component: null,
                    source: 'module',
                    permission: $spec['permission'],
                ));
            }
        }

        foreach ($owlRoyaltySiteScreens as $spec) {
            if ($registry->getScreen($spec['id']) === null) {
                $registry->registerScreen(new \PrestoWorld\Admin\Screen\Screen(
                    id: $spec['id'],
                    title: $spec['title'],
                    icon: $spec['icon'],
                    position: $spec['position'],
                    component: null,
                    source: 'module',
                    permission: $spec['permission'],
                ));
            }
        }
    }

    public function getName(): string
    {
        return 'OwlRoyalty';
    }

    private function headlessBusinessId(Application $app): string
    {
        $value = $app->config('owlroyalty.headless.business_id', '');

        if (is_string($value)) {
            return $value;
        }

        return is_int($value) || is_float($value) ? (string) $value : '';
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
}