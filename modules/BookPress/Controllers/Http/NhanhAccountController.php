<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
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
     * GET /bookpress/api/nhanh/oauth-callback?accessCode=XXX&verifyCode=YYY
     *
     * OAuth 1.0a callback from Nhanh.vn. Exchanges the accessCode for an
     * accessToken using the stored secretKey, then redirects back to the
     * dashboard settings page.
     */
    public function oauthCallback(Request $request): Response
    {
        $accessCode = trim((string) $request->query('accessCode', ''));
        $verifyCode = trim((string) $request->query('verifyCode', ''));

        if ($accessCode === '') {
            $error = trim((string) $request->query('error', ''));
            $errorCode = trim((string) $request->query('errorCode', ''));
            if ($error !== '' || $errorCode !== '') {
                return $this->redirectWithMessage('oauth_denied', $error ?: $errorCode);
            }

            return $this->redirectWithMessage('no_code');
        }

        $scope = $this->scope($request);
        if ($scope === null) {
            return $this->redirectWithMessage('unauthorized');
        }

        try {
            $connection = $this->nhanh->connection($scope);
            if ($connection === null) {
                return $this->redirectWithMessage('missing_credentials');
            }

            // If no secretKey stored yet, we can't exchange — user needs to save App ID + Secret Key first
            if ($connection->secretKey === '') {
                return $this->redirectWithMessage('missing_secret_key');
            }

            $nhanhClient = app(\PrestoWorld\Modules\Ecommerce\Services\NhanhClientInterface::class);
            $result = $nhanhClient->getAccessToken(
                $connection->appId,
                $accessCode,
                $connection->secretKey,
                $verifyCode,
            );

            // Debug: log the request details
            $this->logger?->info('Nhanh OAuth exchange', [
                'appId' => $connection->appId,
                'accessCode' => substr($accessCode, 0, 8) . '...',
                'secretKey' => substr($connection->secretKey, 0, 8) . '...',
                'verifyCode' => $verifyCode,
                'status' => $result['status'] ?? 0,
                'body' => $result['raw'] ?? '',
            ]);

            $body = $result['body'] ?? [];

            if (($body['code'] ?? 0) !== 1) {
                $msg = $body['messages'] ?? $body['message'] ?? 'Unknown error';
                $msgStr = is_array($msg) ? implode('; ', array_map('strval', $msg)) : (string) $msg;
                return $this->redirectWithMessage('exchange_failed', $msgStr);
            }

            $accessToken = (string) ($body['data']['accessToken'] ?? '');
            if ($accessToken === '') {
                return $this->redirectWithMessage('no_token');
            }

            // Save the access token
            $this->nhanh->updateAccessToken($scope, $accessToken);

            return $this->redirectWithMessage('ok');
        } catch (\Throwable $e) {
            $this->logger?->error('Nhanh OAuth callback error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->redirectWithMessage('error', $e->getMessage());
        }
    }

    private function redirectWithMessage(string $code, string $detail = ''): Response
    {
        $siteId = 'cheephub';
        $base = $this->base();
        $returnUrl = '/bookpress/' . rawurlencode($siteId) . '/dashboard#/bookpress-nhanh';

        $params = 'nhanh_oauth=' . urlencode($code);
        if ($detail !== '') {
            $params .= '&detail=' . urlencode($detail);
        }

        return Response::html('', 302, ['Location' => $returnUrl . '?' . $params]);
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
