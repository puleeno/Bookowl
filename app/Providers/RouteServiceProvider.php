<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use App\Http\Routing\Contracts\RouterInterface;
use App\Http\Routing\RouteRegistry;
use App\Http\Routing\Router;
use Witals\Framework\Support\ServiceProvider;

/**
 * Registers the routing layer and loads application route files.
 *
 * Boot order:
 *   1. Bind RouteRegistry as the RouteRegistryInterface singleton.
 *   2. Bind Router as the RouterInterface singleton (wraps the registry).
 *   3. Load routes/web.php and routes/api.php, injecting $router.
 *
 * Module routes are registered later in Application::boot() via
 * ModuleManager::registerModuleRoutes(), which runs before parent::boot().
 */
class RouteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            RouteRegistryInterface::class,
            fn($app) => new RouteRegistry($app),
        );

        $this->app->singleton(
            RouterInterface::class,
            fn($app) => new Router($app->make(RouteRegistryInterface::class)),
        );
    }

    public function boot(): void
    {
        /** @var RouterInterface $router */
        $router = $this->app->make(RouterInterface::class);

        $this->loadRouteFile($router, $this->app->basePath('routes/web.php'));
        $this->loadRouteFile($router, $this->app->basePath('routes/api.php'));
    }

    /**
     * Include a route file with $router available in its scope.
     */
    private function loadRouteFile(RouterInterface $router, string $path): void
    {
        if (file_exists($path)) {
            (static function (RouterInterface $router) use ($path): void {
                require $path;
            })($router);
        }
    }
}
