<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Witals\Framework\Application;
use Witals\Framework\Contracts\ResettableInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Central route registry for the application.
 *
 * Routes are stored with a priority value; lower priority wins when multiple
 * routes match the same path (PRIORITY_MODULE < PRIORITY_NATIVE < PRIORITY_FALLBACK).
 */
class RouteRegistry implements RouteRegistryInterface, ResettableInterface
{
    /** @var array<int, array{method:string, path:string, pattern:string, action:mixed, priority:int, options:array}> */
    private array $routes = [];

    /** @var array<string, string> name → path map */
    private array $named = [];

    /** @var array<int, array{middleware:string, only:array, except:array}> */
    private array $middlewares = [];

    public function __construct(
        private readonly Application $app,
    ) {}

    // -------------------------------------------------------------------------
    // Route registration
    // -------------------------------------------------------------------------

    public function addRoute(
        string $method,
        string $path,
        mixed  $action,
        int    $priority = self::PRIORITY_NATIVE,
        array  $options  = [],
    ): void {
        $method  = strtoupper($method);
        $path    = '/' . ltrim($path, '/');
        $pattern = $this->buildPattern($path);

        $entry = [
            'method'   => $method,
            'path'     => $path,
            'pattern'  => $pattern,
            'action'   => $action,
            'priority' => $priority,
            'options'  => $options,
            'params'   => [],
        ];

        $this->routes[] = $entry;

        if (isset($options['name']) && $options['name'] !== '') {
            $this->named[$options['name']] = $path;
        }

        // Keep routes sorted by priority ascending so the first match wins
        usort($this->routes, fn(array $a, array $b) => $a['priority'] <=> $b['priority']);
    }

    public function addRoutes(array $routes): void
    {
        foreach ($routes as $route) {
            $this->addRoute(
                method:   $route['method']   ?? 'GET',
                path:     $route['path']     ?? '/',
                action:   $route['action'],
                priority: $route['priority'] ?? self::PRIORITY_NATIVE,
                options:  $route['options']  ?? [],
            );
        }
    }

    public function getAll(): array
    {
        return $this->routes;
    }

    // -------------------------------------------------------------------------
    // Named route URLs
    // -------------------------------------------------------------------------

    public function url(string $name, array $params = []): ?string
    {
        if (!isset($this->named[$name])) {
            return null;
        }

        $path = $this->named[$name];

        foreach ($params as $key => $value) {
            $path = preg_replace('/\{' . preg_quote((string) $key, '/') . '\??}/', (string) $value, $path);
        }

        // Strip any remaining optional placeholders that were not substituted
        $path = preg_replace('/\/\{[^}]+\?\}/', '', $path);

        return $path;
    }

    // -------------------------------------------------------------------------
    // Matching
    // -------------------------------------------------------------------------

    public function match(Request $request, int $maxPriority = self::PRIORITY_FALLBACK): ?array
    {
        $method = strtoupper($request->method());
        $path   = '/' . ltrim($request->path(), '/');

        foreach ($this->routes as $route) {
            if ($route['priority'] > $maxPriority) {
                continue;
            }

            if ($route['method'] !== $method) {
                continue;
            }

            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            return array_merge($route, ['params' => $params]);
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Dispatching
    // -------------------------------------------------------------------------

    public function dispatch(Request $request): ?Response
    {
        $matched = $this->match($request);

        if ($matched === null) {
            return null;
        }

        return $this->runAction($matched['action'], $request, $matched['params']);
    }

    public function runAction(mixed $action, Request $request, array $params = []): Response
    {
        // Already a Response — return as-is
        if ($action instanceof Response) {
            return $action;
        }

        // Invokable class name (string)
        if (is_string($action) && class_exists($action)) {
            $instance = $this->app->make($action);
            $result   = $this->app->call($instance, $params + ['request' => $request]);
            return $this->toResponse($result);
        }

        // [ClassName, 'method'] array
        if (is_array($action) && count($action) === 2) {
            [$class, $method] = $action;
            $instance = $this->app->make($class);
            $result   = $this->app->call([$instance, $method], $params + ['request' => $request]);
            return $this->toResponse($result);
        }

        // Closure / callable
        if (is_callable($action)) {
            $result = $this->app->call($action, $params + ['request' => $request]);
            return $this->toResponse($result);
        }

        return new Response('Internal server error: invalid route action', 500);
    }

    // -------------------------------------------------------------------------
    // Middleware
    // -------------------------------------------------------------------------

    public function addMiddleware(string $middleware): void
    {
        $this->middlewares[] = [
            'middleware' => $middleware,
            'only'       => ['*'],
            'except'     => [],
        ];
    }

    public function addMiddlewareFor(
        string       $middleware,
        string|array $only   = ['*'],
        array        $except = [],
    ): void {
        $this->middlewares[] = [
            'middleware' => $middleware,
            'only'       => (array) $only,
            'except'     => $except,
        ];
    }

    public function setMiddleware(array $middlewares): void
    {
        $this->middlewares = [];

        foreach ($middlewares as $item) {
            if (is_string($item)) {
                $this->addMiddleware($item);
            } elseif (is_array($item) && isset($item['middleware'])) {
                $this->middlewares[] = [
                    'middleware' => $item['middleware'],
                    'only'       => $item['only']   ?? ['*'],
                    'except'     => $item['except']  ?? [],
                ];
            }
        }
    }

    public function getMiddleware(): array
    {
        return $this->middlewares;
    }

    // -------------------------------------------------------------------------
    // Housekeeping
    // -------------------------------------------------------------------------

    public function clear(): void
    {
        $this->routes     = [];
        $this->named      = [];
        $this->middlewares = [];
    }

    public function reset(): void
    {
        $this->clear();
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Convert a path pattern with {param} / {param?} placeholders into a
     * named-capture regex.
     *
     * Required params  → (?P<name>[^/]+)
     * Optional params  → the preceding "/" is folded into the optional group,
     *                    e.g. "/page/{slug?}" → "#^/page(?:/(?P<slug>[^/]+))?$#u"
     */
    private function buildPattern(string $path): string
    {
        // Handle optional params: fold the preceding slash into the optional group
        $pattern = preg_replace_callback(
            '/\/\{([a-zA-Z_][a-zA-Z0-9_]*)\?\}/',
            fn(array $m) => '(?:/(?P<' . $m[1] . '>[^/]+))?',
            $path,
        );

        // Handle required params
        $pattern = preg_replace(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            '(?P<$1>[^/]+)',
            $pattern,
        );

        return '#^' . $pattern . '$#u';
    }

    private function toResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result) || is_object($result)) {
            return new Response(
                json_encode($result),
                200,
                ['Content-Type' => 'application/json'],
            );
        }

        return new Response((string) $result, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}
