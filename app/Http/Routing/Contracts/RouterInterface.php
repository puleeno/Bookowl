<?php

declare(strict_types=1);

namespace App\Http\Routing\Contracts;

use Witals\Framework\Http\Request;

/**
 * High-level router interface consumed by the HTTP Kernel and route files.
 *
 * Route files receive a $router variable that implements this interface and
 * call the convenience methods (get, post, put, patch, delete) to register
 * routes. The Kernel calls dispatch() to handle an incoming request.
 */
interface RouterInterface
{
    public function get(string $path, mixed $action): void;

    public function post(string $path, mixed $action): void;

    public function put(string $path, mixed $action): void;

    public function patch(string $path, mixed $action): void;

    public function delete(string $path, mixed $action): void;

    public function addRoute(string $method, string $path, mixed $action): void;

    public function options(string $path, mixed $action): void;

    /**
     * Dispatch the request.
     *
     * Returns a Response when a route matched (a 404 Response when nothing
     * matched), or a plain result when the action produced one.
    */
    public function dispatch(Request $request): mixed;

    /**
     * Register the WordPress rewrite-rule fallback used when no route matched.
     */
    public function setWordPressFallback(callable $fallback): void;

    /**
     * Register the hook-based fallback consulted before WordPress rewrites.
     */
    public function setHookFallback(callable $hook): void;

    /**
     * Load an external route file with $router available in its scope.
     */
    public function loadRoutesFrom(string $path): void;

    /**
     * Return all routes registered on the underlying registry.
     */
    public function getRoutes(): array;
}
