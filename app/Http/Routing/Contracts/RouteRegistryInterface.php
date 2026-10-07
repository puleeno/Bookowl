<?php

declare(strict_types=1);

namespace App\Http\Routing\Contracts;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

interface RouteRegistryInterface
{
    /** Priorities — lower value = matched first */
    public const PRIORITY_MODULE   = 10;
    public const PRIORITY_NATIVE   = 20;
    public const PRIORITY_FALLBACK = 100;

    /**
     * Register a single route.
     *
     * @param string          $method   HTTP verb (GET, POST, …)
     * @param string          $path     URL path pattern, supports {param} and {param?}
     * @param mixed           $action   Closure, [ClassName, 'method'], or invokable class name
     * @param int             $priority Lower value wins; use PRIORITY_* constants
     * @param array           $options  Optional metadata: 'name', 'module', 'function', …
     */
    public function addRoute(
        string $method,
        string $path,
        mixed  $action,
        int    $priority = self::PRIORITY_NATIVE,
        array  $options  = [],
    ): void;

    /**
     * Register multiple routes at once.
     *
     * Each item must be an array with keys: method, path, action and
     * optionally priority and options.
     */
    public function addRoutes(array $routes): void;

    /**
     * Return all registered routes as plain arrays.
     */
    public function getAll(): array;

    /**
     * Find a named route URL, optionally substituting {param} placeholders.
     *
     * Returns null when the name is not found.
     */
    public function url(string $name, array $params = []): ?string;

    /**
     * Find the first route matching the request up to the given maximum priority.
     *
     * Returns null when nothing matches, or when all matching routes have a
     * priority value strictly greater than $maxPriority.
     */
    public function match(Request $request, int $maxPriority = self::PRIORITY_FALLBACK): ?array;

    /**
     * Dispatch the request through the registry.
     *
     * Returns a Response on match, null when nothing matched.
     */
    public function dispatch(Request $request): ?Response;

    /**
     * Execute a raw action (closure / controller array / Response instance)
     * and always return a Response.
     */
    public function runAction(mixed $action, Request $request, array $params = []): Response;

    /**
     * Register global middleware that runs on every matched route.
     */
    public function addMiddleware(string $middleware): void;

    /**
     * Register middleware that applies only to certain paths.
     *
     * @param string|array $only   Path prefix(es) the middleware applies to; '*' = all
     * @param array        $except Path prefix(es) to exclude
     */
    public function addMiddlewareFor(
        string       $middleware,
        string|array $only   = ['*'],
        array        $except = [],
    ): void;

    /**
     * Replace the entire middleware stack.
     *
     * Each item may be a plain class string or an array with at least a
     * 'middleware' key plus optional 'only'/'except' keys.
     */
    public function setMiddleware(array $middlewares): void;

    /**
     * Return all registered middleware entries.
     */
    public function getMiddleware(): array;

    /**
     * Remove all registered routes.
     */
    public function clear(): void;

    /**
     * Reset both routes and middleware (e.g. between test runs).
     */
    public function reset(): void;
}
