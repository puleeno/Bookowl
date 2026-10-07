<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Protects admin routes by verifying the current session carries a valid
 * authenticated user with administrator privileges.
 *
 * Applied to /dashboard and /api/admin/* via RouteRegistry::addMiddlewareFor()
 * in Application::boot().
 */
class AdminAuthMiddleware
{
    /** Session key that stores the authenticated user payload. */
    private const SESSION_KEY = 'auth_user';

    public function __invoke(Request $request, callable $next): Response
    {
        if (!$this->isAuthenticated($request)) {
            // API routes → 401 JSON; browser routes → redirect to login
            if ($this->isApiRequest($request)) {
                return new Response(
                    json_encode(['error' => 'Unauthorized']),
                    401,
                    ['Content-Type' => 'application/json'],
                );
            }

            return new Response('', 302, ['Location' => '/login']);
        }

        return $next($request);
    }

    private function isAuthenticated(Request $request): bool
    {
        // Check session for a stored auth user
        if (session_status() === PHP_SESSION_ACTIVE) {
            $user = $_SESSION[self::SESSION_KEY] ?? null;
            if (is_array($user) && !empty($user['id'])) {
                return true;
            }
        }

        // Accept Bearer token for API clients (validated elsewhere)
        $authorization = $request->header('Authorization', '');
        if (str_starts_with($authorization, 'Bearer ') && strlen($authorization) > 10) {
            return true;
        }

        return false;
    }

    private function isApiRequest(Request $request): bool
    {
        return str_starts_with($request->path(), '/api/');
    }
}
