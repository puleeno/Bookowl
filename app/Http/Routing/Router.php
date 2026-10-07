<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use App\Http\Routing\Contracts\RouterInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Thin façade over RouteRegistry exposed to route files (routes/web.php, routes/api.php).
 *
 * Route files receive a $router variable of this type and call the convenience
 * methods (get, post, …) to register routes at PRIORITY_NATIVE.
 */
class Router implements RouterInterface
{
    public function __construct(
        private readonly RouteRegistryInterface $registry,
    ) {}

    public function get(string $path, mixed $action): void
    {
        $this->registry->addRoute('GET', $path, $action);
    }

    public function post(string $path, mixed $action): void
    {
        $this->registry->addRoute('POST', $path, $action);
    }

    public function put(string $path, mixed $action): void
    {
        $this->registry->addRoute('PUT', $path, $action);
    }

    public function patch(string $path, mixed $action): void
    {
        $this->registry->addRoute('PATCH', $path, $action);
    }

    public function delete(string $path, mixed $action): void
    {
        $this->registry->addRoute('DELETE', $path, $action);
    }

    public function addRoute(string $method, string $path, mixed $action): void
    {
        $this->registry->addRoute($method, $path, $action);
    }

    public function dispatch(Request $request): ?Response
    {
        return $this->registry->dispatch($request);
    }
}
