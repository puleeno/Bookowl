<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader;
use PrestoWorld\Modules\BookPress\Contracts\DomainRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\BookPress\Controllers\Http\BookPressController;
use PrestoWorld\Modules\BookPress\Controllers\Http\SubsiteController;
use PrestoWorld\Modules\BookPress\Headless\BookPressProvider;
use PrestoWorld\Modules\BookPress\Storage\BookPress\DomainRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\RouteResolverRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\StoreRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\SubsiteRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ThemeRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\VoucherRepository;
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
        $this->bindRepositories();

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
            );
        });

        if ($this->app->has(\PrestoWorld\Modules\ContextBuilder\ContextLoader::class)) {
            $this->app->singleton(BookPressContextLoader::class, function (Application $app): BookPressContextLoader {
                $baseLoader = $this->resolve($app, \PrestoWorld\Modules\ContextBuilder\ContextLoader::class);
                $blockRegistry = $this->resolve($app, \PrestoWorld\Modules\ContextBuilder\BlockRegistry::class);

                $contextType = new \PrestoWorld\Modules\ContextBuilder\ContextType(
                    'bookpress',
                    'BookPress Subsite',
                    ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
                );

                return new BookPressContextLoader($blockRegistry, $baseLoader, $contextType);
            });
        }
    }

    public function boot(): void
    {
        $this->registerRoutes();

        DashboardSubsystem::register(
            $this->app,
            'marketing',
            'Kênh Bán & Marketing',
            'BookPress Sub-site, Voucher, Hội sách',
            'Globe',
            60,
        );
    }

    public function getName(): string
    {
        return 'BookPress';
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

        $registry->addRoute(
            'GET',
            '/bookpress',
            BookPressController::class,
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $registry->addRoute(
            'GET',
            '/bookpress/{siteId}',
            [SubsiteController::class, 'handle'],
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
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }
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
}
