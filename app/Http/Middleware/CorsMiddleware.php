<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Handles Cross-Origin Resource Sharing (CORS) headers for API responses.
 *
 * Allowed origins are controlled by the APP_CORS_ORIGINS environment variable
 * (comma-separated list, or '*' to allow all). Falls back to '*' when the
 * variable is not set.
 *
 * Pre-flight OPTIONS requests are short-circuited and answered immediately
 * without passing through to the application.
 */
class CorsMiddleware
{
    private const DEFAULT_METHODS = 'GET, POST, PUT, PATCH, DELETE, OPTIONS';
    private const DEFAULT_HEADERS = 'Content-Type, Authorization, X-Requested-With, Accept';
    private const MAX_AGE         = '86400';

    public function __invoke(Request $request, callable $next): Response
    {
        // Short-circuit pre-flight requests
        if (strtoupper($request->method()) === 'OPTIONS') {
            return $this->preflight($request);
        }

        /** @var Response $response */
        $response = $next($request);

        return $this->addCorsHeaders($request, $response);
    }

    private function preflight(Request $request): Response
    {
        $response = new Response('', 204);
        return $this->addCorsHeaders($request, $response);
    }

    private function addCorsHeaders(Request $request, Response $response): Response
    {
        $origin  = $request->header('Origin', '');
        $allowed = $this->resolveAllowedOrigin($origin);

        $response->setHeader('Access-Control-Allow-Origin',      $allowed);
        $response->setHeader('Access-Control-Allow-Methods',     self::DEFAULT_METHODS);
        $response->setHeader('Access-Control-Allow-Headers',     self::DEFAULT_HEADERS);
        $response->setHeader('Access-Control-Max-Age',           self::MAX_AGE);
        $response->setHeader('Access-Control-Allow-Credentials', 'true');
        $response->setHeader('Vary',                             'Origin');

        return $response;
    }

    private function resolveAllowedOrigin(string $origin): string
    {
        $envOrigins = getenv('APP_CORS_ORIGINS') ?: '*';

        if ($envOrigins === '*') {
            return '*';
        }

        $allowed = array_map('trim', explode(',', $envOrigins));

        return in_array($origin, $allowed, true) ? $origin : $allowed[0];
    }
}
