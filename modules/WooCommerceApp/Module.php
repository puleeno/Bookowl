<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\WooCommerceApp;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Modules\WooCommerceApp\Controllers\Http\WooCommerceAppController;
use PrestoWorld\Modules\WooCommerceApp\Services\WooCommerceCompatibilityService;
use PrestoWorld\Modules\WooCommerceApp\Storage\WooCommerceApp\DomainRepository;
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
            $metadata = ['name' => 'woocommerce-app'];
        }
        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        $this->bindServices();

        $this->app->singleton(WooCommerceCompatibilityService::class, function (Application $app): WooCommerceCompatibilityService {
            return new WooCommerceCompatibilityService(
                $this->resolve($app, DomainRepository::class),
                $app->config('woocommerce-app.enabled_domains', []),
            );
        });
    }

    public function boot(): void
    {
        $this->registerRoutes();

        $compat = $this->app->make(WooCommerceCompatibilityService::class);
        if ($compat->isEnabled()) {
            DashboardSubsystem::register(
                $this->app,
                'woocommerce-app',
                'WooCommerce App',
                'Kết nối ứng dụng WooCommerce iOS',
                'ShoppingCart',
                95,
            );
        }
    }

    public function getName(): string
    {
        return 'WooCommerce App';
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

        // ------------------------------------------------------------------
        // WordPress login endpoints (root level) — required by WooCommerce
        // iOS app cookie-nonce auth flow. Static routes are matched before
        // dynamic module catch-alls, so these never collide with BookPress.
        // ------------------------------------------------------------------

        $wp = [WooCommerceAppController::class, 'wpLogin'];
        $registry->addRoute('GET',  '/wp-login.php',                                  $wp, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', '/wp-login.php',                                  [WooCommerceAppController::class, 'wpLoginPost'], RouteRegistryInterface::PRIORITY_MODULE);

        // Nonce endpoint: /wp-admin/admin-ajax.php?action=rest-nonce
        $registry->addRoute('GET',  '/wp-admin/admin-ajax.php',                       [WooCommerceAppController::class, 'wpAdminAjax'], RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', '/wp-admin/admin-ajax.php',                       [WooCommerceAppController::class, 'wpAdminAjax'], RouteRegistryInterface::PRIORITY_MODULE);

        // ------------------------------------------------------------------
        // WooCommerce REST API — /wp-json/wc/v3/* — consumed by the official
        // WooCommerce iOS app.
        // ------------------------------------------------------------------

        $wc = [WooCommerceAppController::class, 'handle'];
        $registry->addRoute('GET',  '/wp-json/wc/v3',                            $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET',  '/wp-json/wc/v3/{namespace}',                $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET',  '/wp-json/wc/v3/{namespace}/{resource}',     $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('GET',  '/wp-json/wc/v3/{namespace}/{resource}/{id}', $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', '/wp-json/wc/v3/{namespace}',                $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', '/wp-json/wc/v3/{namespace}/{resource}',     $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', '/wp-json/wc/v3/{namespace}/{resource}/{id}', $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('PUT',  '/wp-json/wc/v3/{namespace}/{resource}/{id}', $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('DELETE', '/wp-json/wc/v3/{namespace}/{resource}/{id}', $wc, RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('OPTIONS', '/wp-json/wc/v3/{restPath:.+}',           $wc, RouteRegistryInterface::PRIORITY_MODULE);

        // ------------------------------------------------------------------
        // Admin UI for managing WooCommerce app compatibility.
        // ------------------------------------------------------------------

        $registry->addRoute('GET',  '/bookpress/{siteId}/woocommerce-app',        [WooCommerceAppController::class, 'admin'], RouteRegistryInterface::PRIORITY_MODULE);
        $registry->addRoute('POST', '/bookpress/{siteId}/woocommerce-app',        [WooCommerceAppController::class, 'save'],  RouteRegistryInterface::PRIORITY_MODULE);
    }

    private function bindServices(): void
    {
        $prefix = fn (Application $app): string => (string) ($app->config('woocommerce-app.table_prefix', 'pw_') ?: 'pw_');
        $db = fn (Application $app): DatabaseInterface => $this->resolveDatabase($app);

        $this->app->singleton(DomainRepository::class, fn (Application $app) => new DomainRepository($db($app), $prefix($app)));
    }

    private function resolveDatabase(Application $app): DatabaseInterface
    {
        $db = $app->make(DatabaseInterface::class);
        if (!$db instanceof DatabaseInterface) {
            throw new \RuntimeException('DatabaseInterface is not bound in the container.');
        }
        return $db;
    }

    /**
     * @template T of object
     * @param class-string<T> $abstract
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
}
