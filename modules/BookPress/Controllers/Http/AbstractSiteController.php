<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookPress\Support\BookPressAccess;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Shared base for owner-scoped BookPress site APIs.
 *
 * Every request must be (a) authenticated, (b) target a resolvable sub-site,
 * and (c) be made by that sub-site's store owner (stores.owner_id === auth
 * token user_id) or a root user. The business/ownership boundary lives here —
 * subclasses only implement the actual endpoints.
 */
abstract class AbstractSiteController
{
    /** @var array<string, mixed>|null */
    protected ?array $context = null;

    protected string $userId = '';

    public function __construct(
        protected SiteContextResolver $sites,
    ) {
    }

    private function mainDomain(): string
    {
        $url = getenv('APP_URL') ?: getenv('BOOKOWL_MAIN_DOMAIN') ?: 'https://bookowl.org';
        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            return $host;
        }
        if (is_string($url) && $url !== '') {
            $clean = preg_replace('#^https?://#i', '', $url);
            if (is_string($clean) && str_contains($clean, ':')) {
                $clean = explode(':', $clean)[0];
            }
            return $clean ?: 'bookowl.org';
        }
        return 'bookowl.org';
    }

    private function ssoRedirect(Request $request, string $returnTo): Response
    {
        $main = $this->mainDomain();
        $init = 'https://' . $main . '/sso/init?return_to=' . urlencode($returnTo);
        return Response::html('', 302, ['Location' => $init]);
    }

    /**
     * Gate the request: auth → site resolution → ownership. Returns an error
     * Response on failure, or null when the request may proceed.
     */
    protected function authorize(Request $request, string $siteId): ?Response
    {
        $user = function_exists('auth_user') ? auth_user() : null;
        if (!is_array($user)) {
            // ModuleRouter::dispatch() bypasses AuthMiddleware, so auth_user()
            // may be null even when the token cookie is present. Fall back to
            // reading the cookie directly.
            $tokenId = $request->cookie('token');
            if ($tokenId !== null) {
                $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $tokenStorage->load($tokenId);
                if ($token !== null && is_array($payload = $token->getPayload())) {
                    $user = $payload;
                }
            }
        }

        $userId = is_array($user) ? trim((string) ($user['user_id'] ?? '')) : '';

        if ($userId === '') {
            $returnTo = $request->uri() ?: ('/bookpress/' . $siteId);

            // API endpoints must answer 401 JSON — a login redirect would
            // break fetch() clients (they would receive the login HTML).
            if (str_starts_with($returnTo, '/bookpress/api/')) {
                return $this->error('Vui lòng đăng nhập để quản lý sub-site BookPress.', 401);
            }

            $host = (string) ($request->header('Host') ?? $request->server('HTTP_HOST') ?? '');
            if (str_contains($host, ':')) {
                $host = explode(':', $host)[0];
            }
            $main = $this->mainDomain();
            if ($host !== '' && $host !== $main && $host !== 'localhost') {
                $scheme = 'https';
                try {
                    if (method_exists($request, 'scheme')) {
                        $s = $request->scheme();
                        if (is_string($s) && $s !== '') {
                            $scheme = $s;
                        }
                    }
                } catch (\Throwable $e) {
                    $scheme = 'https';
                }
                $fullReturn = $scheme . '://' . $host . $returnTo;
                return $this->ssoRedirect($request, $fullReturn);
            }
            if ($request->method() === 'GET') {
                $redirect = urlencode($returnTo);
                return Response::html('', 302, ['Location' => '/login?redirect=' . $redirect]);
            }
            return $this->error('Vui lòng đăng nhập để quản lý sub-site BookPress.', 401);
        }

        $context = $this->sites->resolve($siteId);
        if ($context === null) {
            return $this->error('Sub-site không tồn tại.', 404);
        }

        if ($context['owner_id'] !== $userId && !BookPressAccess::isRootUser($user)) {
            return $this->error('Bạn không có quyền quản lý sub-site này.', 403);
        }

        $this->context = $context;
        $this->userId = $userId;

        return null;
    }

    protected function businessId(): string
    {
        return (string) ($this->context['business_id'] ?? '');
    }

    protected function storeId(): string
    {
        return (string) ($this->context['store_id'] ?? '');
    }

    protected function subsiteId(): string
    {
        return (string) ($this->context['subsite']['subsite_id'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function body(Request $request): array
    {
        $body = $request->getJson() ?? $request->post();

        return is_array($body) ? $body : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function ok(array $data, int $status = 200): Response
    {
        return Response::json(['success' => true, 'data' => $data], $status);
    }

    protected function error(string $message, int $status = 400): Response
    {
        return Response::json(['success' => false, 'error' => $message], $status);
    }
}
