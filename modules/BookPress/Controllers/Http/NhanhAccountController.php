<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use PrestoWorld\Modules\NhanhSync\Service\NhanhConnectionService;
use Psr\Log\LoggerInterface;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Per-account Nhanh.vn API for BookPress (Seller Center).
 *
 * Every request is scoped to the logged-in Bookowl user (auth token
 * user_id): the connection, its credentials, its sync jobs and its data
 * partition all live inside that scope. There is no fallback to the
 * site-wide Nhanh credentials.
 *
 *   GET    /bookpress/api/nhanh/connection
 *   POST   /bookpress/api/nhanh/connection
 *   DELETE /bookpress/api/nhanh/connection
 *   POST   /bookpress/api/nhanh/connection/test
 *   GET    /bookpress/api/nhanh/resources
 *   POST   /bookpress/api/nhanh/sync
 *   GET    /bookpress/api/nhanh/jobs
 *   GET    /bookpress/api/nhanh/jobs/{job}
 *   POST   /bookpress/api/nhanh/jobs/{job}/cancel
 */
final class NhanhAccountController
{
    private ?Request $currentRequest = null;

    public function __construct(
        private NhanhConnectionService $nhanh,
        private ?AuthContextInterface $auth = null,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function handle(Request $request): Response
    {
        $scope = $this->scope($request);
        if ($scope === null) {
            return $this->error('Vui lòng đăng nhập để quản lý kết nối Nhanh.vn.', 401);
        }

        try {
            $method = strtoupper($request->method());
            $path = rtrim($request->path(), '/');
            $base = $this->base();

            if ($path === $base . '/connection') {
                return match ($method) {
                    'GET' => $this->show($scope),
                    'POST', 'PUT' => $this->save($request, $scope),
                    'DELETE' => $this->disconnect($scope),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($path === $base . '/connection/test') {
                return $method === 'POST'
                    ? $this->test($scope)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === $base . '/connection/oauth-prepare') {
                return $method === 'POST'
                    ? $this->oauthPrepare($request, $scope)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === $base . '/oauth-callback') {
                return $method === 'GET'
                    ? $this->oauthCallback($request)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === $base . '/resources') {
                return $method === 'GET'
                    ? $this->resources($scope)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === $base . '/sync') {
                return $method === 'POST'
                    ? $this->startSync($request, $scope)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === $base . '/jobs') {
                return $method === 'GET'
                    ? $this->jobs($request, $scope)
                    : $this->error('Method not allowed', 405);
            }

            if (preg_match('#^' . preg_quote($base, '#') . '/jobs/(\d+)(/cancel)?$#', $path, $matches) === 1) {
                $jobId = (int) $matches[1];

                if (($matches[2] ?? '') === '/cancel') {
                    return $method === 'POST'
                        ? $this->cancel($scope, $jobId)
                        : $this->error('Method not allowed', 405);
                }

                return $method === 'GET'
                    ? $this->job($scope, $jobId)
                    : $this->error('Method not allowed', 405);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\RuntimeException $e) {
            // e.g. "Chưa kết nối Nhanh.vn cho tài khoản này."
            return $this->error($e->getMessage(), 409);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    private function show(SyncScope $scope): Response
    {
        $connection = $this->nhanh->connection($scope);

        return $this->ok([
            'connection' => $connection?->toPublicArray(),
            'stats' => $this->nhanh->stats($scope),
        ]);
    }

    private function save(Request $request, SyncScope $scope): Response
    {
        $body = $this->body($request);

        $connection = $this->nhanh->saveConnection(
            $scope,
            (string) ($body['app_id'] ?? ''),
            (string) ($body['business_id'] ?? ''),
            (string) ($body['access_code'] ?? ''),
            (string) ($body['secret_key'] ?? ''),
            (string) ($body['verify_code'] ?? ''),
        );

        return $this->ok(['connection' => $connection->toPublicArray()]);
    }

    private function disconnect(SyncScope $scope): Response
    {
        return $this->ok(['deleted' => $this->nhanh->disconnect($scope)]);
    }

    private function test(SyncScope $scope): Response
    {
        return $this->ok(['result' => $this->nhanh->testConnection($scope)]);
    }

    private function oauthPrepare(Request $request, SyncScope $scope): Response
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        // Nhanh.vn requires verifyCode: 12–64 chars from [a-zA-Z0-9].
        $state = bin2hex(random_bytes(16));
        $verifyCode = bin2hex(random_bytes(16));
        $_SESSION['nhanh_oauth_state'] = $state;
        $_SESSION['nhanh_oauth_verify_code'] = $verifyCode;
        $_SESSION['nhanh_oauth_scope'] = $scope->id;
        $_SESSION['nhanh_oauth_site'] = $this->siteId($request);
        return $this->ok(['state' => $state, 'verify_code' => $verifyCode]);
    }

    private function resources(SyncScope $scope): Response
    {
        return $this->ok([
            'resources' => $this->nhanh->resources($scope),
            'connected' => $this->nhanh->connection($scope) !== null,
        ]);
    }

    private function startSync(Request $request, SyncScope $scope): Response
    {
        $body = $this->body($request);

        $resources = $body['resources'] ?? null;
        if (!is_array($resources)) {
            $resources = isset($body['resource']) ? [(string) $body['resource']] : [];
        }
        $resources = array_values(array_filter(array_map('strval', $resources), static fn (string $r): bool => $r !== ''));

        $options = is_array($body['options'] ?? null) ? $body['options'] : [];

        $jobs = $this->nhanh->startSync($scope, $resources, $options);

        return $this->ok([
            'jobs' => array_map(static fn ($job) => $job->toArray(), $jobs),
        ], 201);
    }

    private function jobs(Request $request, SyncScope $scope): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(50, (int) $request->query('per_page', 10)));

        $result = $this->nhanh->jobs($scope, [
            'platform' => 'nhanh',
            'direction' => (string) $request->query('direction', ''),
            'resource' => (string) $request->query('resource', ''),
            'status' => (string) $request->query('status', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => array_map(static fn ($job) => $job->toArray(), $result['items']),
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    private function job(SyncScope $scope, int $jobId): Response
    {
        $job = $this->nhanh->job($scope, $jobId);
        if ($job === null) {
            return $this->error('Job not found', 404);
        }

        return $this->ok(['job' => $job->toArray()]);
    }

    private function cancel(SyncScope $scope, int $jobId): Response
    {
        $job = $this->nhanh->cancel($scope, $jobId);
        if ($job === null) {
            return $this->error('Job not found', 404);
        }

        return $this->ok(['job' => $job->toArray()]);
    }

    /**
     * GET /bookpress/{siteId}/api/nhanh/oauth-callback?accessCode=XXX&verifyCode=YYY
     *
     * OAuth callback from Nhanh.vn. Exchanges accessCode for accessToken using
     * the stored secret key. Never logs secrets/tokens and never echoes upstream
     * response bodies back to the browser.
     */
    public function oauthCallback(Request $request): Response
    {
        $this->currentRequest = $request;
        $siteId = $this->siteId($request);
        $accessCode = trim((string) $request->query('accessCode', ''));
        $verifyCode = trim((string) $request->query('verifyCode', ''));
        $state = trim((string) $request->query('state', ''));

        if ($accessCode === '') {
            $error = trim((string) $request->query('errorCode', $request->query('error', '')));
            return $this->redirectWithMessage($siteId, $error !== '' ? 'oauth_denied' : 'no_code', $error);
        }

        $scope = $this->scope($request);
        if ($scope === null) {
            return $this->redirectWithMessage($siteId, 'unauthorized');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $expectedState = (string) ($_SESSION['nhanh_oauth_state'] ?? '');
        $expectedVerifyCode = (string) ($_SESSION['nhanh_oauth_verify_code'] ?? '');
        $expectedScope = (string) ($_SESSION['nhanh_oauth_scope'] ?? '');
        $expectedSite = (string) ($_SESSION['nhanh_oauth_site'] ?? '');
        unset($_SESSION['nhanh_oauth_state'], $_SESSION['nhanh_oauth_scope'], $_SESSION['nhanh_oauth_verify_code'], $_SESSION['nhanh_oauth_site']);

        // Nhanh.vn returns the verifyCode we generated in oauthPrepare (it does
        // not forward a custom `state` param). Verify the code returned by
        // Nhanh against the session value; fall back to `state` only for older
        // clients that did not use verifyCode.
        $validCode = $expectedVerifyCode !== ''
            ? ($verifyCode !== '' && hash_equals($expectedVerifyCode, $verifyCode))
            : ($expectedState !== '' && $state !== '' && hash_equals($expectedState, $state));
        if (($expectedVerifyCode !== '' || $expectedState !== '' || $expectedScope !== '')
            && (!$validCode || $expectedScope !== $scope->id || ($expectedSite !== '' && $expectedSite !== $siteId))
        ) {
            return $this->redirectWithMessage($siteId, 'invalid_state');
        }

        try {
            $connection = $this->nhanh->connection($scope);
            if ($connection === null || $connection->secretKey === '') {
                return $this->redirectWithMessage($siteId, 'missing_credentials');
            }

            $nhanhClient = app(\PrestoWorld\Modules\Ecommerce\Services\NhanhClientInterface::class);
            $result = $nhanhClient->getAccessToken(
                $connection->appId,
                $accessCode,
                $connection->secretKey,
                $verifyCode,
            );

            $body = is_array($result['body'] ?? null) ? $result['body'] : [];
            if (($body['code'] ?? 0) !== 1) {
                $this->logger?->warning('Nhanh OAuth exchange failed', [
                    'appId' => $connection->appId,
                    'businessId' => $connection->businessId,
                    'status' => $result['status'] ?? 0,
                ]);
                return $this->redirectWithMessage($siteId, 'exchange_failed');
            }

            $accessToken = (string) ($body['data']['accessToken'] ?? '');
            $grantedBusinessId = (string) ($body['data']['businessId'] ?? $connection->businessId);
            if ($accessToken === '') {
                return $this->redirectWithMessage($siteId, 'no_token');
            }
            if ($grantedBusinessId !== '' && $grantedBusinessId !== $connection->businessId) {
                $this->logger?->warning('Nhanh OAuth businessId mismatch', [
                    'expected' => $connection->businessId,
                    'granted' => $grantedBusinessId,
                ]);
                return $this->redirectWithMessage($siteId, 'business_mismatch');
            }

            $this->nhanh->updateAccessToken($scope, $accessToken);
            return $this->redirectWithMessage($siteId, 'ok');
        } catch (\Throwable $e) {
            $this->logger?->error('Nhanh OAuth callback error', ['message' => $e->getMessage()]);
            return $this->redirectWithMessage($siteId, 'error');
        }
    }

    private function redirectWithMessage(string $siteId, string $code, string $errorCode = ''): Response
    {
        $siteId = preg_replace('/[^a-zA-Z0-9_-]/', '', $siteId) ?: 'bookpress';
        // The OAuth callback lives at the clean /api/nhanh/oauth-callback URL
        // on the site's own host; never bounce back to /bookpress/{siteId}/… .
        $host = StorefrontUrl::hostFromHeaders(
            $this->currentRequest?->header('Host') ?? $_SERVER['HTTP_HOST'] ?? null,
            $this->currentRequest?->header('X-Forwarded-Host') ?? $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
        );
        $subsite = null;
        if (function_exists('app') && app()->has(RouteResolverInterface::class)) {
            $subsite = app(RouteResolverInterface::class)->resolveBySiteId($siteId);
        }

        if (is_array($subsite) && StorefrontUrl::isCleanHost($subsite, $host, StorefrontUrl::domainMapFromFile())) {
            $dashboardBase = '/dashboard';
        } elseif (is_array($subsite)) {
            $dashboardBase = (StorefrontUrl::canonicalOrigin($subsite) ?? '') . '/dashboard';
        } else {
            $dashboardBase = '/dashboard';
        }

        $location = $dashboardBase . '#/bookpress-nhanh?nhanh_oauth=' . urlencode($code);
        if ($errorCode !== '') {
            $location .= '&error_code=' . urlencode($errorCode);
        }

        return Response::html('', 302, ['Location' => $location]);
    }

    private function siteId(Request $request): string
    {
        $site = $request->attributes->get('site');
        if (is_array($site) && is_scalar($site['id'] ?? null)) {
            return (string) $site['id'];
        }

        // The OAuth prepare step records the site that initiated the flow;
        // Nhanh redirects to /api/nhanh/oauth-callback (no site id in path).
        $sessionSite = trim((string) ($_SESSION['nhanh_oauth_site'] ?? ''));
        if ($sessionSite !== '') {
            return $sessionSite;
        }

        $path = $request->path();
        if (preg_match('#^/bookpress/([^/]+)/#', $path, $m) === 1 && strtolower($m[1]) !== 'api') {
            return (string) $m[1];
        }

        // Resolve the sub-site from the tenant host on clean callback URLs.
        $host = StorefrontUrl::hostFromHeaders(
            $request->header('Host') ?? $request->server('HTTP_HOST'),
            $request->header('X-Forwarded-Host'),
        );
        $canonical = StorefrontUrl::canonicalHost($host);
        if ($canonical !== null) {
            $domainMap = StorefrontUrl::domainMapFromFile();
            if (isset($domainMap[$canonical])) {
                return (string) $domainMap[$canonical];
            }
            if (function_exists('app') && app()->has(RouteResolverInterface::class)) {
                $subsite = app(RouteResolverInterface::class)->resolveByDomain($host ?? '');
                if (is_array($subsite)) {
                    $resolved = StorefrontUrl::siteIdOf($subsite);
                    if ($resolved !== '') {
                        return $resolved;
                    }
                }
            }
            if (preg_match('/^([a-z0-9-]+)\.(?:bookowl\.org|bookpress\.vn)$/', $canonical, $m) === 1) {
                return (string) $m[1];
            }
        }

        return 'bookpress';
    }

    /**
     * Scope of the current request: the auth token's user id. Null when the
     * request is not authenticated.
     */
    /**
     * Scope of the current request: the auth token's user id. Null when the
     * request is not authenticated.
     *
     * Falls back to reading the token cookie directly when ModuleRouter
     * dispatch bypasses AuthMiddleware (so auth_user() returns null).
     */
    private function scope(Request $request): ?SyncScope
    {
        $user = function_exists('auth_user') ? auth_user() : null;
        if (!is_array($user)) {
            $tokenId = $request->cookie('token');
            if ($tokenId !== null) {
                $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $tokenStorage->load($tokenId);
                if ($token !== null) {
                    $payload = $token->getPayload();
                    if (is_array($payload)) {
                        $user = $payload;
                    }
                }
            }
        }
        if (!is_array($user)) {
            $token = $this->auth?->getToken();
            $payload = $token?->getPayload();
            if (is_array($payload)) {
                $user = $payload;
            }
        }

        $userId = trim((string) ($user['user_id'] ?? ''));
        if ($userId === '') {
            return null;
        }

        return SyncScope::account($userId);
    }

    /**
     * @return array<string, mixed>
     */
    private function body(Request $request): array
    {
        $body = $request->getJson() ?? $request->post();

        return is_array($body) ? $body : [];
    }

    private function base(): string
    {
        $prefix = rtrim((string) app()->config('bookpress.route_prefix', '/bookpress'), '/');

        return $prefix . '/api/nhanh';
    }

    /**
     * @param array<string, mixed> $data
     */
    private function ok(array $data, int $status = 200): Response
    {
        return Response::json(['success' => true, 'data' => $data], $status);
    }

    private function error(string $message, int $status = 400): Response
    {
        return Response::json(['success' => false, 'error' => $message], $status);
    }
}
