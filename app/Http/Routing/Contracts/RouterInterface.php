<?php

declare(strict_types=1);

namespace App\Http\Routing\Contracts;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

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

    /**
     * Dispatch the request.
     *
     * Returns a Response on match, null when nothing matched.
     */
    public function dispatch(Request $request): ?Response;
}
