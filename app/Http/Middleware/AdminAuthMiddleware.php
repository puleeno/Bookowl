<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Rest\RestHeaders;
use App\Http\Rest\WpNonce;
use PrestoWorld\AccessControl\AccessControlManager;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Admin Authentication Middleware
 * 
 * Protects admin routes (/dashboard and /api/admin) by verifying:
 * 1. User is authenticated (has valid token)
 * 2. User has admin role
 *
 * If not authenticated, redirects to login page (401 JSON for /api/*).
 * If authenticated but not admin, returns 403 Forbidden.
 *
 * Exception — the /dashboard SPA itself is reserved for root/admin
 * roles: any other authenticated user is redirected to the home page
 * instead of seeing the 403 page. Editors keep access to the other
 * admin surfaces (site editor, REST namespace) but not to /dashboard.
 *
 * Auth is ALWAYS enforced for the protected prefixes — there is no
 * development bypass anymore; use a real login to access admin surfaces.
 */
class AdminAuthMiddleware
{
    use RestHeaders;

    /** Roles allowed on the general admin surfaces (editor included). */
    protected const ADMIN_ROLES = ['admin', 'super_admin', 'administrator', 'editor'];

    /** Roles allowed on /dashboard itself: ACL root plus admin equivalents. */
    protected const DASHBOARD_ROLES = ['root', 'admin', 'super_admin', 'administrator'];

    protected ?AuthContextInterface $auth;

    public function __construct(
        ?AuthContextInterface $auth = null,
        protected ?AccessControlManager $accessControl = null,
    ) {
        $this->auth = $auth;
    }

    public function handle(Request $request, callable $next): Response
    {
        $path = $request->path();

        // On tenant hosts clean paths (/dashboard, /site-editor/…,
        // /wp-json/…, /wp-admin/…) are rewritten before routing to their
        // internal /bookpress/{siteId}/… equivalents, so recognise both shapes.
        $isDashboard = str_starts_with($path, '/dashboard')
            || preg_match('#^/bookpress/[^/]+/dashboard(?:/|$)#', $path) === 1;

        // Only apply to admin surfaces: dashboard SPA, admin API, the
        // standalone Site Editor page and the WordPress-compatible REST
        // namespace the Site Editor talks to. The editor, REST and wp-admin
        // are also reachable under BookPress subsite URLs, so match those
        // too — but only these admin surfaces, not every subsite page.
        $protectedPrefixes = ['/dashboard', '/api/admin', '/site-editor', '/wp-json', '/wp-admin'];
        $isProtected = false;
        foreach ($protectedPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $isProtected = true;
                break;
            }
        }

        if (!$isProtected && preg_match('#^/bookpress/[^/]+/(?:site-editor|wp-json|wp-admin)(?:/|$)#', $path)) {
            $isProtected = true;
        }

        if (!$isProtected) {
            return $next($request);
        }

        // Tenant custom domains/subdomains map /dashboard to the BookPress
        // site dashboard (/bookpress/{siteId}/dashboard). That dashboard has
        // its own auth/ownership checks and must not be treated as the global
        // root-admin dashboard (which would redirect to main-host /login).
        if ($isDashboard) {
            $host = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::hostFromHeaders(
                $request->header('Host') ?? $request->server('HTTP_HOST'),
                $request->header('X-Forwarded-Host'),
            );
            $canonicalHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost($host);
            $mainHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost(
                parse_url((string) (getenv('APP_URL') ?: 'https://bookowl.org'), PHP_URL_HOST) ?: 'bookowl.org'
            );
            $isMainHost = $canonicalHost === null
                || $canonicalHost === 'localhost'
                || $canonicalHost === '127.0.0.1'
                || ($mainHost !== null && $canonicalHost === $mainHost);

            if (!$isMainHost) {
                return $next($request);
            }
        }

        if ($this->auth === null) {
            return $this->deny($request);
        }

        // Check if user is authenticated
        $token = $this->auth->getToken();
        if ($token === null) {
            return $this->deny($request);
        }

        // Check if user has admin role. The /dashboard SPA is stricter:
        // only root/admin roles may enter, everyone else goes home.
        $actor = $this->auth->getActor();

        $allowed = $isDashboard
            ? $this->isAdmin($actor, $token, self::DASHBOARD_ROLES, false)
            : $this->isAdmin($actor, $token);

        if (!$allowed) {
            if ($isDashboard) {
                return $this->redirectToHome();
            }

            return $this->forbidden();
        }

        // The REST namespace additionally requires the nonce the editor page
        // injects (`X-WP-Nonce`) on write requests — a cross-site form cannot
        // set that header, which is what makes cookie auth safe to accept.
        if ($this->isRestPath($path) && $this->isWrite($request)) {
            $nonce = $this->headerValue($request, WpNonce::HEADER);
            if (!WpNonce::verify($nonce)) {
                return $this->deny($request, 'rest_cookie_invalid_nonce', 'The nonce is invalid or has expired.');
            }
        }

        // User is authenticated and is admin — proceed
        return $next($request);
    }

    /**
     * Unauthenticated response: WP-shaped 401 JSON for the REST namespace,
     * 401 JSON for /api/* (so fetch/XHR clients can react without parsing
     * HTML), 302 to login for page requests.
     */
    protected function deny(
        Request $request,
        string $code = 'rest_not_logged_in',
        string $message = 'Cookie authentication is not available. Authentication must be passed explicitly.',
    ): Response {
        if ($this->isRestPath($request->path())) {
            return Response::html(
                json_encode(
                    ['code' => $code, 'message' => $message, 'data' => ['status' => 401]],
                    JSON_UNESCAPED_SLASHES,
                ),
                401,
                ['Content-Type' => 'application/json; charset=utf-8'],
            );
        }

        if (str_starts_with($request->path(), '/api/')) {
            return Response::html(
                json_encode(['error' => 'unauthenticated', 'message' => 'Authentication required.']),
                401,
                ['Content-Type' => 'application/json; charset=utf-8']
            );
        }

        return $this->redirectToLogin($request);
    }

    protected function isRestPath(string $path): bool
    {
        return str_starts_with($path, '/wp-json')
            || preg_match('#^/bookpress/[^/]+/wp-json(?:/|$)#', $path) === 1;
    }

    protected function isWrite(Request $request): bool
    {
        return in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    /**
     * Check if the actor has admin privileges.
     *
     * @param list<string> $roles Roles accepted for the surface being
     *                            checked (defaults to the general admin set).
     * @param bool $respectActorIsAdmin Whether the actor's own isAdmin()
     *                                  shortcut may grant access. The
     *                                  /dashboard check passes false so the
     *                                  role list alone decides there.
     */
    protected function isAdmin(?object $actor, ?\Witals\Framework\Contracts\Auth\TokenInterface $token = null, array $roles = self::ADMIN_ROLES, bool $respectActorIsAdmin = true): bool
    {
        // The ACL root role is assigned by user_id and is not necessarily
        // present in the actor or in an already-issued token's role claim.
        if ($token !== null && $this->accessControl !== null) {
            $userId = $token->getPayload()['user_id'] ?? null;
            if (
                (is_int($userId) || is_string($userId))
                && (string) $userId !== ''
                && $this->accessControl->hasRole((string) $userId, 'root')
            ) {
                return true;
            }
        }

        // 1. Check actor if available
        if ($actor !== null) {
            if ($respectActorIsAdmin && method_exists($actor, 'isAdmin')) {
                return $actor->isAdmin();
            }
            if (method_exists($actor, 'hasRole')) {
                foreach ($roles as $role) {
                    if ($actor->hasRole($role)) {
                        return true;
                    }
                }
            }
            if (property_exists($actor, 'role')) {
                return in_array($actor->role, $roles, true);
            }
            if ($actor instanceof \ArrayAccess && isset($actor['role'])) {
                return in_array($actor['role'], $roles, true);
            }
        }

        // 2. Check token payload (Fallback or Direct)
        if ($token !== null) {
            $payload = $token->getPayload();
            $role = $payload['role'] ?? $payload['roles'] ?? null;
            
            if (is_string($role)) {
                return in_array(strtolower($role), $roles, true);
            }
            if (is_array($role)) {
                $check = array_map('strtolower', $role);
                return !empty(array_intersect($check, $roles));
            }
        }

        return false;
    }

    /**
     * Unauthenticated response: 401 JSON for API routes, login redirect otherwise.
     */
    protected function unauthorized(Request $request): Response
    {
        if (str_starts_with($request->path(), '/api/')) {
            return new Response(
                json_encode(['error' => 'Unauthorized']),
                401,
                ['Content-Type' => 'application/json'],
            );
        }

        return $this->redirectToLogin($request);
    }

    /**
     * Redirect unauthenticated users to login page.
     *
     * On tenant custom domains, send users through the main-domain SSO flow so
     * they authenticate on bookowl.org and return with a valid session cookie.
     */
    protected function redirectToLogin(Request $request): Response
    {
        $returnTo = $this->returnToUrl($request);
        $host = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::hostFromHeaders(
            $request->header('Host') ?? $request->server('HTTP_HOST'),
            $request->header('X-Forwarded-Host'),
        );
        $canonicalHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost($host);
        $mainHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost(
            parse_url((string) (getenv('APP_URL') ?: 'https://bookowl.org'), PHP_URL_HOST) ?: 'bookowl.org'
        );
        $isMainHost = $canonicalHost === null
            || $canonicalHost === 'localhost'
            || $canonicalHost === '127.0.0.1'
            || ($mainHost !== null && $canonicalHost === $mainHost);

        if ($isMainHost) {
            $loginUrl = '/login?redirect=' . urlencode($returnTo);
            return Response::html('', 302, ['Location' => $loginUrl]);
        }

        $main = $mainHost ?? 'bookowl.org';
        $loginUrl = 'https://' . $main . '/login?sso=1&return_to=' . urlencode($returnTo);
        return Response::html('', 302, ['Location' => $loginUrl]);
    }

    private function returnToUrl(Request $request): string
    {
        $uri = $request->uri();
        $host = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::hostFromHeaders(
            $request->header('Host') ?? $request->server('HTTP_HOST'),
            $request->header('X-Forwarded-Host'),
        );
        $canonicalHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost($host);
        $mainHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost(
            parse_url((string) (getenv('APP_URL') ?: 'https://bookowl.org'), PHP_URL_HOST) ?: 'bookowl.org'
        );
        $isMainHost = $canonicalHost === null
            || $canonicalHost === 'localhost'
            || $canonicalHost === '127.0.0.1'
            || ($mainHost !== null && $canonicalHost === $mainHost);

        if ($isMainHost) {
            return $uri;
        }

        $scheme = $request->header('X-Forwarded-Proto') ?: (parse_url((string) (getenv('APP_URL') ?: 'https://bookowl.org'), PHP_URL_SCHEME) ?: 'https');
        $hostHeader = $request->header('Host') ?? $request->server('HTTP_HOST') ?? $host ?? $mainHost ?? 'bookowl.org';

        $siteId = '';
        if (preg_match('#^/bookpress/([^/]+)/#', $uri, $m) === 1) {
            $siteId = (string) $m[1];
        }
        $cleanUri = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::cleanInternalPath($uri, $siteId);
        if ($cleanUri === '' || $cleanUri[0] !== '/') {
            $cleanUri = '/';
        }
        return $scheme . '://' . $hostHeader . $cleanUri;
    }

    /**
     * Redirect authenticated non-root/admin users away from /dashboard
     * back to the site home page.
     */
    protected function redirectToHome(): Response
    {
        return Response::html('', 302, ['Location' => '/']);
    }

    /**
     * Return 403 Forbidden for non-admin users
     */
    protected function forbidden(): Response
    {
        $html = <<<'HTML'
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>403 — Access Denied</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
                    background: #06080c;
                    color: #f1f5f9;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    min-height: 100vh;
                }
                .container {
                    text-align: center;
                    max-width: 480px;
                    padding: 60px 40px;
                    background: rgba(18, 22, 31, 0.85);
                    border-radius: 32px;
                    border: 1px solid rgba(255, 255, 255, 0.08);
                    backdrop-filter: blur(25px);
                }
                .code { font-size: 80px; font-weight: 800; color: #ef4444; opacity: 0.8; }
                h1 { font-size: 24px; font-weight: 800; margin: 16px 0 12px; }
                p { color: #94a3b8; line-height: 1.6; margin-bottom: 32px; }
                a {
                    display: inline-block;
                    padding: 14px 32px;
                    background: linear-gradient(135deg, #6366f1, #4f46e5);
                    color: #fff;
                    text-decoration: none;
                    border-radius: 18px;
                    font-weight: 800;
                    transition: 0.3s;
                }
                a:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(99, 102, 241, 0.35); }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="code">403</div>
                <h1>Truy cập bị từ chối</h1>
                <p>Bạn không có quyền truy cập khu vực quản trị. Vui lòng liên hệ quản trị viên nếu bạn cho rằng đây là lỗi.</p>
                <a href="/">← Về trang chủ</a>
            </div>
        </body>
        </html>
        HTML;

        return Response::html($html, 403);
    }
}
