<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalItemRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalPriceTierRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalRepositoryInterface;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalServiceInterface;
use PrestoWorld\Modules\BookRental\BookRentalService;
use PrestoWorld\Modules\BookRental\Http\BookRentalController;
use PrestoWorld\Modules\BookRental\Http\SiteRentalController;
use PrestoWorld\Modules\BookRental\Storage\BookRentalItemRepository;
use PrestoWorld\Modules\BookRental\Storage\BookRentalPriceTierRepository;
use PrestoWorld\Modules\BookRental\Storage\BookRentalRepository;
use PrestoWorld\Modules\SocialFeed\Status\StatusRegistry;
use App\Http\Routing\Contracts\RouteRegistryInterface;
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
            $metadata = ['name' => 'book-rental'];
        }

        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        $this->bindRepositories();
        $this->app->singleton(BookRentalServiceInterface::class, fn (Application $app): BookRentalServiceInterface => new BookRentalService(
            $app->make(BookRentalPriceTierRepositoryInterface::class),
            $app->make(BookRentalRepositoryInterface::class),
            $app->make(BookRentalItemRepositoryInterface::class),
        ));
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->registerSocialFeedStatus();

        DashboardSubsystem::register(
            $this->app,
            'book-rental',
            'Cho thuê sách',
            'Cọc tiền, giao sách, thu về và trừ phí thuê',
            'BookOpen',
            25,
            source: 'module',
            section: 'ecommerce',
        );
    }

    private function registerSocialFeedStatus(): void
    {
        if (!$this->app->has(StatusRegistry::class)) {
            return;
        }

        $registry = $this->app->make(StatusRegistry::class);
        if (!$registry->has(\PrestoWorld\Modules\SocialFeed\Models\SocialPost::STATUS_RENTED)) {
            $registry->register(
                \PrestoWorld\Modules\SocialFeed\Models\SocialPost::STATUS_RENTED,
                ['label' => 'Đã thuê sách', 'description' => 'Sách đang được cho thuê', 'color' => 'blue']
            );
        }
    }

    public function getName(): string
    {
        return 'BookRental';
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

        $registry = $this->resolve($this->app, RouteRegistryInterface::class);
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base = $prefix . '/api/{siteId}/rental';
        $siteAction = [SiteRentalController::class, 'handle'];

        $siteRoutes = [
            ['POST', $base . '/calculate'],
            ['GET', $base . '/tiers'],
            ['POST', $base . '/tiers'],
            ['DELETE', $base . '/tiers/{id}'],
            ['GET', $base],
            ['POST', $base],
            ['GET', $base . '/{id}'],
            ['POST', $base . '/{id}/return'],
        ];

        foreach ($siteRoutes as [$method, $path]) {
            $registry->addRoute($method, $path, $siteAction, RouteRegistryInterface::PRIORITY_MODULE);
        }

        // Global API kept for backward compatibility if needed (BookPress-only usage intended)
        $action = [BookRentalController::class, 'handle'];
        $globalPrefix = '/api/rental';

        $routes = [
            ['POST', $globalPrefix . '/calculate'],
            ['GET', $globalPrefix . '/tiers'],
            ['POST', $globalPrefix . '/tiers'],
            ['DELETE', $globalPrefix . '/tiers/{id}'],
            ['GET', $globalPrefix],
            ['POST', $globalPrefix],
            ['GET', $globalPrefix . '/{id}'],
            ['POST', $globalPrefix . '/{id}/return'],
        ];

        foreach ($routes as [$method, $path]) {
            $registry->addRoute($method, $path, $action, RouteRegistryInterface::PRIORITY_MODULE);
        }
    }

    private function bindRepositories(): void
    {
        $prefix = fn (Application $app): string => (string) ($app->config('book-rental.table_prefix', 'pw_') ?: 'pw_');
        $db = fn (Application $app): DatabaseInterface => $this->resolveDatabase($app);

        $bindings = [
            BookRentalPriceTierRepositoryInterface::class => BookRentalPriceTierRepository::class,
            BookRentalRepositoryInterface::class => BookRentalRepository::class,
            BookRentalItemRepositoryInterface::class => BookRentalItemRepository::class,
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }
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
}


    private function bindRepositories(): void
    {
        $prefix = fn (Application $app): string => (string) ($app->config('book-rental.table_prefix', 'pw_') ?: 'pw_');
        $db = fn (Application $app): DatabaseInterface => $this->resolveDatabase($app);

        $bindings = [
            BookRentalPriceTierRepositoryInterface::class => BookRentalPriceTierRepository::class,
            BookRentalRepositoryInterface::class => BookRentalRepository::class,
            BookRentalItemRepositoryInterface::class => BookRentalItemRepository::class,
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }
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
}
