<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Service\FacebookConnectionService;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Per-account Facebook Graph API for BookPress (Seller Center).
 *
 * Routes:
 *   GET    /bookpress/api/facebook/connection
 *   POST   /bookpress/api/facebook/connection
 *   PUT    /bookpress/api/facebook/connection
 *   DELETE /bookpress/api/facebook/connection
 *   POST   /bookpress/api/facebook/connection/test
 *   GET    /bookpress/api/facebook/oauth-callback
 *   GET    /bookpress/api/facebook/pages
 *   GET    /bookpress/api/facebook/posts
 *   GET    /bookpress/api/facebook/comments
 *   POST   /bookpress/api/facebook/posts/{postId}/comment
 *
 * Every request is scoped to the logged-in Bookowl user (auth token
 * user_id). The connection, its access token, and all crawled data
 * partition live inside that scope.
 */
final class FacebookAccountController
{
    public function __construct(
        private FacebookConnectionService $facebook,
        private ?AuthContextInterface $auth = null,
    ) {}

    public function handle(Request $request): Response
    {
        $scope = $this->scope($request);
        if ($scope === null) {
            return $this->error('Vui lòng đăng nhập để quản lý kết nối Facebook.', 401);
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

            if ($path === $base . '/pages') {
                return $method === 'GET'
                    ? $this->pages($request, $scope)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === $base . '/posts') {
                return $method === 'GET'
                    ? $this->posts($request, $scope)
                    : $this->error('Method not allowed', 405);
            }

            if ($path === $base . '/comments') {
                return $method === 'GET'
                    ? $this->comments($request, $scope)
                    : $this->error('Method not allowed', 405);
            }

            if (preg_match('#^' . preg_quote($base, '#') . '/posts/([^/]+)/comment$#', $path, $matches) === 1) {
                $postId = $matches[1];
                return $method === 'POST'
                    ? $this->postComment($request, $scope, $postId)
                    : $this->error('Method not allowed', 405);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    private function show(SyncScope $scope): Response
    {
        $connection = $this->facebook->connection($scope);

        return $this->ok([
            'connection' => $connection,
        ]);
    }

    private function save(Request $request, SyncScope $scope): Response
    {
        $body = $this->body($request);

        $appId = (string) ($body['app_id'] ?? '');
        $pageId = (string) ($body['page_id'] ?? '');
        $pageName = (string) ($body['page_name'] ?? '');
        $accessToken = (string) ($body['access_token'] ?? '');
        $expiresAt = (int) ($body['expires_at'] ?? 0);
        $scopes = is_array($body['scopes'] ?? null) ? $body['scopes'] : [];

        $connection = $this->facebook->saveConnection(
            $scope,
            $appId,
            $pageId,
            $pageName,
            $accessToken,
            $expiresAt,
            $scopes,
        );

        return $this->ok(['connection' => $connection]);
    }

    private function disconnect(SyncScope $scope): Response
    {
        return $this->ok(['deleted' => $this->facebook->disconnect($scope)]);
    }

    private function test(SyncScope $scope): Response
    {
        return $this->ok(['result' => $this->facebook->testConnection($scope)]);
    }

    /**
     * OAuth callback from Facebook. Exchanges the `code` for a long-lived
     * access token, then redirects back to the dashboard with a success
     * or error message in the query string.
     */
    private function oauthCallback(Request $request): Response
    {
        $code = $request->query('code');
        $state = $request->query('state');
        $error = $request->query('error');
        $errorReason = $request->query('error_reason');
        $errorDescription = $request->query('error_description');

        if ($error !== null) {
            $msg = $errorDescription ?: $errorReason ?: $error;
            return $this->redirectWithMessage('/dashboard', 'error', 'Facebook từ chối cấp quyền: ' . $msg);
        }

        if (!is_string($code) || $code === '') {
            return $this->redirectWithMessage('/dashboard', 'error', 'Facebook không trả về mã authorization code.');
        }

        $appId = (string) getenv('FACEBOOK_APP_ID');
        $appSecret = (string) getenv('FACEBOOK_APP_SECRET');
        $redirectUri = (string) getenv('FACEBOOK_REDIRECT_URI');

        if ($appId === '' || $appSecret === '') {
            return $this->redirectWithMessage('/dashboard', 'error', 'Chưa cấu hình FACEBOOK_APP_ID / FACEBOOK_APP_SECRET trên server.');
        }
        if ($redirectUri === '') {
            $redirectUri = $this->base() . '/oauth-callback';
        }

        try {
            $token = $this->facebook->exchangeCode($appId, $appSecret, $code, $redirectUri);

            // Fetch user info to get name
            $me = $this->facebook->connection(new SyncScope('account', '')); // just to test - won't have connection
            // Actually we need to fetch /me to get user name
            $userInfo = $this->graphMe($token['access_token'], $appId, $appSecret);

            $expiresAt = $token['expires_in'] > 0 ? time() + $token['expires_in'] : 0;

            $scope = SyncScope::account((string) ($userInfo['id'] ?? ''));
            $this->facebook->saveConnection(
                $scope,
                $appId,
                '', // page_id will be set when user selects a page
                (string) ($userInfo['name'] ?? ''),
                $token['access_token'],
                $expiresAt,
                ['pages_read_engagement', 'pages_manage_posts', 'pages_show_content'],
            );

            return $this->redirectWithMessage('/dashboard', 'success', 'Kết nối Facebook thành công. Vui lòng chọn trang (Page) để quản lý.');
        } catch (\Throwable $e) {
            return $this->redirectWithMessage('/dashboard', 'error', 'Đổi token thất bại: ' . $e->getMessage());
        }
    }

    private function pages(Request $request, SyncScope $scope): Response
    {
        $connection = $this->facebook->connection($scope);
        if ($connection === null || $connection['access_token'] === '') {
            return $this->error('Chưa kết nối Facebook cho tài khoản này.', 409);
        }

        $pages = $this->facebook->getPages($connection['access_token']);

        return $this->ok(['pages' => $pages]);
    }

    private function posts(Request $request, SyncScope $scope): Response
    {
        $connection = $this->facebook->connection($scope);
        if ($connection === null || $connection['access_token'] === '') {
            return $this->error('Chưa kết nối Facebook cho tài khoản này.', 409);
        }

        $pageId = (string) $request->query('page_id', '');
        if ($pageId === '') {
            // Use the stored page_id if available
            $pageId = $connection['page_id'] ?? '';
        }
        if ($pageId === '') {
            return $this->error('Vui lòng chọn trang (Page) trước khi lấy bài viết.', 400);
        }

        // When we have a page access token stored, use it; otherwise use the user token
        // and fetch /{page-id}/posts (requires pages_read_engagement on the user token)
        $accessToken = $connection['access_token'];

        $limit = max(1, min(100, (int) $request->query('limit', 25)));

        $result = $this->facebook->getPosts($accessToken, $pageId, $limit);

        return $this->ok($result);
    }

    private function comments(Request $request, SyncScope $scope): Response
    {
        $connection = $this->facebook->connection($scope);
        if ($connection === null || $connection['access_token'] === '') {
            return $this->error('Chưa kết nối Facebook cho tài khoản này.', 409);
        }

        $postId = (string) $request->query('post_id', '');
        if ($postId === '') {
            return $this->error('Tham số post_id là bắt buộc.', 400);
        }

        $accessToken = $connection['access_token'];
        $limit = max(1, min(100, (int) $request->query('limit', 25)));

        $result = $this->facebook->getComments($accessToken, $postId, $limit);

        return $this->ok($result);
    }

    private function postComment(Request $request, SyncScope $scope, string $postId): Response
    {
        $connection = $this->facebook->connection($scope);
        if ($connection === null || $connection['access_token'] === '') {
            return $this->error('Chưa kết nối Facebook cho tài khoản này.', 409);
        }

        $body = $this->body($request);
        $message = (string) ($body['message'] ?? '');
        if ($message === '') {
            return $this->error('Nội dung bình luận không được để trống.', 400);
        }

        $result = $this->facebook->postComment($connection['access_token'], $postId, $message);

        if (!$result['success']) {
            return $this->error($result['error'] ?? 'Đăng bình luận thất bại.', 409);
        }

        return $this->ok(['success' => true, 'comment_id' => $result['comment_id'] ?? '']);
    }

    /**
     * Scope of the current request: the auth token's user id.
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

        return $prefix . '/api/facebook';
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

    private function redirectWithMessage(string $url, string $type, string $message): Response
    {
        // OAuth callback arrives at /api/facebook/oauth-callback on the
        // tenant host; send the browser back to that host's clean dashboard.
        $host = StorefrontUrl::hostFromHeaders(
            $_SERVER['HTTP_HOST'] ?? null,
            $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
        );
        if ($host !== null && function_exists('app') && app()->has(RouteResolverInterface::class)) {
            $subsite = app(RouteResolverInterface::class)->resolveByDomain($host);
            if (is_array($subsite)) {
                $url = StorefrontUrl::publicUrl($url, $subsite, $host, StorefrontUrl::domainMapFromFile());
            }
        }

        $qs = http_build_query([
            'fb_' . $type => 1,
            'fb_message' => urlencode($message),
        ]);
        return Response::html('', 302, ['Location' => $url . '?' . $qs]);
    }

    /**
     * Fetch /me from Graph API using the short-lived token to get user id/name.
     */
    private function graphMe(string $accessToken, string $appId, string $appSecret): array
    {
        $url = 'https://graph.facebook.com/' . FacebookConnectionService::GRAPH_VERSION . '/me?' . http_build_query([
            'fields' => 'id,name,email',
            'access_token' => $accessToken,
        ]);

        $context = stream_context_create([
            'http' => ['method' => 'GET', 'header' => ['Accept: application/json'], 'timeout' => 15],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        $raw = @file_get_contents($url, false, $context);
        if ($raw === false) {
            $error = error_get_last();
            throw new \RuntimeException('Facebook /me request failed: ' . (($error['message'] ?? 'unknown error')));
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Facebook /me returned invalid JSON.');
        }

        if (isset($decoded['error'])) {
            $err = $decoded['error'];
            $msg = is_array($err) ? (($err['message'] ?? 'Graph API error')) : (string) $err;
            throw new \RuntimeException('Facebook Graph API error: ' . $msg);
        }

        return $decoded;
    }
}
