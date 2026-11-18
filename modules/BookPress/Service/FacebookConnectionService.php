<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use Witals\Framework\Application;
use Witals\Framework\Contracts\Auth\AuthContextInterface;

/**
 * Per-account Facebook Graph API connection for BookPress.
 *
 * Every request is scoped to the logged-in Bookowl user (auth token
 * user_id). The access token is stored per scope so agents can later
 * crawl Facebook data (posts, comments, images) using Graph API with
 * this account's own token — never a site-wide shared token.
 */
final class FacebookConnectionService
{
    public const GRAPH_VERSION = 'v18.0';
    public const GRAPH_BASE = 'https://graph.facebook.com';

    public function __construct(
        private Application $app,
        private ?AuthContextInterface $auth = null,
    ) {}

    /**
     * OAuth authorize URL: send user to Facebook to grant permissions.
     *
     * @return array{url: string, state: string}
     */
    public function authorizeUrl(string $redirectUri, string $appId): array
    {
        $state = bin2hex(random_bytes(16));
        $params = http_build_query([
            'client_id' => $appId,
            'redirect_uri' => $redirectUri,
            'scope' => 'pages_read_engagement,pages_manage_posts,pages_show_content,instagram_basic,instagram_content_publish,instagram_manage_comments',
            'response_type' => 'code',
            'state' => $state,
        ]);

        return [
            'url' => 'https://www.facebook.com/' . self::GRAPH_VERSION . '/dialog/oauth?' . $params,
            'state' => $state,
        ];
    }

    /**
     * Exchange authorization code for a short-lived user access token,
     * then exchange it for a long-lived token.
     *
     * @return array{access_token: string, expires_in: int}
     */
    public function exchangeCode(string $appId, string $appSecret, string $code, string $redirectUri): array
    {
        // Step 1: short-lived token
        $short = $this->graphGet('oauth/access_token', [
            'client_id' => $appId,
            'redirect_uri' => $redirectUri,
            'client_secret' => $appSecret,
            'code' => $code,
        ], false);

        $shortToken = (string) ($short['access_token'] ?? '');
        if ($shortToken === '') {
            throw new \InvalidArgumentException('Facebook: Không lấy được access_token từ code.');
        }

        // Step 2: long-lived token
        $long = $this->graphGet('oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $appId,
            'client_secret' => $appSecret,
            'fb_exchange_token' => $shortToken,
        ], false);

        $accessToken = (string) ($long['access_token'] ?? '');
        $expiresIn = (int) ($long['expires_in'] ?? 0);
        if ($accessToken === '') {
            throw new \InvalidArgumentException('Facebook: Không đổi lấy long-lived token.');
        }

        return ['access_token' => $accessToken, 'expires_in' => $expiresIn];
    }

    /**
     * Get the stored Facebook connection for the given scope.
     */
    public function connection(SyncScope $scope): ?array
    {
        $db = $this->app->make(\Cycle\Database\DatabaseInterface::class);
        $prefix = (string) $this->app->config('bookpress.table_prefix', 'pw_');

        $row = $db->select('*')
            ->from($prefix . 'bookpress_facebook_connections')
            ->where('business_id', $scope->id)
            ->where('scope_type', $scope->type->value)
            ->where('scope_id', $scope->id)
            ->run()
            ->fetch();

        if ($row === false || !is_array($row)) {
            return null;
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'business_id' => (string) ($row['business_id'] ?? ''),
            'scope_type' => (string) ($row['scope_type'] ?? ''),
            'scope_id' => (string) ($row['scope_id'] ?? ''),
            'app_id' => (string) ($row['app_id'] ?? ''),
            'page_id' => (string) ($row['page_id'] ?? ''),
            'page_name' => (string) ($row['page_name'] ?? ''),
            'access_token' => (string) ($row['access_token'] ?? ''),
            'expires_at' => (int) ($row['expires_at'] ?? 0),
            'scopes' => (string) ($row['scopes'] ?? ''),
            'status' => (string) ($row['status'] ?? 'active'),
            'last_test_at' => (int) ($row['last_test_at'] ?? 0),
            'last_test_ok' => (bool) ($row['last_test_ok'] ?? false),
            'last_test_message' => (string) ($row['last_test_message'] ?? ''),
            'created_at' => (int) ($row['created_at'] ?? 0),
            'updated_at' => (int) ($row['updated_at'] ?? 0),
        ];
    }

    /**
     * Save or replace the account's Facebook connection.
     */
    public function saveConnection(SyncScope $scope, string $appId, string $pageId, string $pageName, string $accessToken, int $expiresAt, array $scopes): array
    {
        if ($appId === '') {
            throw new \InvalidArgumentException('Vui lòng nhập App ID.');
        }
        if ($accessToken === '') {
            throw new \InvalidArgumentException('Vui lòng nhập Access Token.');
        }

        $db = $this->app->make(\Cycle\Database\DatabaseInterface::class);
        $prefix = (string) $this->app->config('bookpress.table_prefix', 'pw_');
        $table = $prefix . 'bookpress_facebook_connections';
        $now = time();

        $existing = $db->select('id')
            ->from($table)
            ->where('business_id', $scope->id)
            ->where('scope_type', $scope->type->value)
            ->where('scope_id', $scope->id)
            ->run()
            ->fetch();

        $values = [
            'business_id' => $scope->id,
            'scope_type' => $scope->type->value,
            'scope_id' => $scope->id,
            'app_id' => $appId,
            'page_id' => $pageId,
            'page_name' => $pageName,
            'access_token' => $accessToken,
            'expires_at' => $expiresAt > 0 ? $expiresAt : 0,
            'scopes' => json_encode($scopes, JSON_UNESCAPED_UNICODE),
            'status' => 'active',
            'updated_at' => $now,
        ];

        if ($existing === false || !is_array($existing)) {
            $values['created_at'] = $now;
            $result = $db->insert($table)->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $db->update($table, $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        return $values;
    }

    public function disconnect(SyncScope $scope): bool
    {
        $db = $this->app->make(\Cycle\Database\DatabaseInterface::class);
        $prefix = (string) $this->app->config('bookpress.table_prefix', 'pw_');

        $result = $db->delete($prefix . 'bookpress_facebook_connections')
            ->where('business_id', $scope->id)
            ->where('scope_type', $scope->type->value)
            ->where('scope_id', $scope->id)
            ->run();

        return $result > 0;
    }

    /**
     * Test the stored token against Graph API /me.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(SyncScope $scope): array
    {
        $conn = $this->connection($scope);
        if ($conn === null || $conn['access_token'] === '') {
            return ['ok' => false, 'message' => 'Chưa kết nối Facebook cho tài khoản này.'];
        }

        try {
            $me = $this->graphGet('me', ['fields' => 'id,name,email'], $conn['access_token']);
            $name = (string) ($me['name'] ?? '');

            $this->markTested($scope->id, $scope->type->value, $scope->id, true, $name ? 'Token OK (' . $name . ')' : 'Token OK');

            return ['ok' => true, 'message' => $name ? 'Kết nối Facebook thành công (' . $name . ').' : 'Kết nối Facebook thành công.'];
        } catch (\Throwable $e) {
            $this->markTested($scope->id, $scope->type->value, $scope->id, false, $e->getMessage());

            return ['ok' => false, 'message' => 'Kiểm tra token thất bại: ' . $e->getMessage()];
        }
    }

    /**
     * List Facebook pages the user can manage (/me/accounts).
     *
     * @return list<array<string, mixed>>
     */
    public function getPages(string $accessToken): array
    {
        $data = $this->graphGet('me/accounts', [
            'fields' => 'id,name,access_token,category,tasks',
            'limit' => '100',
        ], $accessToken);

        $items = (array) ($data['data'] ?? []);
        $result = [];
        foreach ($items as $page) {
            if (!is_array($page)) {
                continue;
            }
            $result[] = [
                'id' => (string) ($page['id'] ?? ''),
                'name' => (string) ($page['name'] ?? ''),
                'category' => (string) ($page['category'] ?? ''),
                'access_token' => (string) ($page['access_token'] ?? ''),
                'tasks' => is_array($page['tasks'] ?? null) ? $page['tasks'] : [],
            ];
        }

        return $result;
    }

    /**
     * Get posts from a Facebook page (/<page_id>/posts).
     *
     * @return array{data: list<array<string, mixed>>, paging?: array<string, mixed>}
     */
    public function getPosts(string $pageAccessToken, string $pageId, int $limit = 25): array
    {
        $data = $this->graphGet($pageId . '/posts', [
            'fields' => 'id,message,created_time,permalink_url,full_picture,comments.summary(true),reactions.summary(true)',
            'limit' => (string) max(1, min(100, $limit)),
        ], $pageAccessToken);

        return [
            'data' => is_array($data['data'] ?? null) ? $data['data'] : [],
            'paging' => is_array($data['paging'] ?? null) ? $data['paging'] : [],
        ];
    }

    /**
     * Get comments on a post (/<post_id>/comments).
     *
     * @return array{data: list<array<string, mixed>>, paging?: array<string, mixed>}
     */
    public function getComments(string $pageAccessToken, string $postId, int $limit = 25): array
    {
        $data = $this->graphGet($postId . '/comments', [
            'fields' => 'id,message,created_time,from,comment_count,like_count',
            'limit' => (string) max(1, min(100, $limit)),
        ], $pageAccessToken);

        return [
            'data' => is_array($data['data'] ?? null) ? $data['data'] : [],
            'paging' => is_array($data['paging'] ?? null) ? $data['paging'] : [],
        ];
    }

    /**
     * Post a comment on a Facebook post (/<post_id>/comments).
     *
     * @return array{success: bool, comment_id?: string, error?: string}
     */
    public function postComment(string $pageAccessToken, string $postId, string $message): array
    {
        try {
            $result = $this->graphPost($postId . '/comments', [
                'message' => $message,
            ], $pageAccessToken);

            return [
                'success' => true,
                'comment_id' => (string) ($result['id'] ?? ''),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function markTested(string $businessId, string $scopeType, string $scopeId, bool $ok, string $message): void
    {
        $db = $this->app->make(\Cycle\Database\DatabaseInterface::class);
        $prefix = (string) $this->app->config('bookpress.table_prefix', 'pw_');

        $db->update($prefix . 'bookpress_facebook_connections', [
            'last_test_at' => time(),
            'last_test_ok' => $ok,
            'last_test_message' => $message,
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
        ])->run();
    }

    /**
     * Call Graph API GET. When $useAppToken is true (for oauth/access_token),
     * no bearer token is sent — client_secret authenticates instead.
     *
     * @param array<string, string> $params
     * @return array<string, mixed>
     */
    private function graphGet(string $path, array $params = [], string $accessToken = '', bool $useAppToken = true): array
    {
        $url = self::GRAPH_BASE . '/' . self::GRAPH_VERSION . '/' . ltrim($path, '/');
        $query = http_build_query($params);

        if ($accessToken !== '' && !$useAppToken) {
            $query = ($query === '' ? '' : $query . '&') . 'access_token=' . urlencode($accessToken);
        }

        $fullUrl = $url . (($query === '') ? '' : '?' . $query);

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => ['Accept: application/json'],
                'timeout' => 15,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $raw = @file_get_contents($fullUrl, false, $context);
        if ($raw === false) {
            $error = error_get_last();
            throw new \RuntimeException('Facebook Graph API request failed: ' . (($error['message'] ?? 'unknown error')));
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Facebook Graph API returned invalid JSON: ' . substr($raw, 0, 200));
        }

        if (isset($decoded['error'])) {
            $err = $decoded['error'];
            $msg = is_array($err) ? (($err['message'] ?? 'Graph API error')) : (string) $err;
            throw new \RuntimeException('Facebook Graph API error: ' . $msg);
        }

        return $decoded;
    }

    /**
     * Call Graph API POST with bearer token.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function graphPost(string $path, array $params = [], string $accessToken = ''): array
    {
        $url = self::GRAPH_BASE . '/' . self::GRAPH_VERSION . '/' . ltrim($path, '/');

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => [
                    'Content-Type: application/x-www-form-urlencoded',
                    'Accept: application/json',
                ],
                'content' => http_build_query($params),
                'timeout' => 15,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);
        if ($raw === false) {
            $error = error_get_last();
            throw new \RuntimeException('Facebook Graph API POST failed: ' . (($error['message'] ?? 'unknown error')));
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Facebook Graph API POST returned invalid JSON: ' . substr($raw, 0, 200));
        }

        if (isset($decoded['error'])) {
            $err = $decoded['error'];
            $msg = is_array($err) ? (($err['message'] ?? 'Graph API error')) : (string) $err;
            throw new \RuntimeException('Facebook Graph API error: ' . $msg);
        }

        return $decoded;
    }

    private function toInt(mixed $row, string $key, int $default = 0): int
    {
        if (!is_array($row) || !isset($row[$key])) {
            return $default;
        }
        $v = $row[$key];
        return is_int($v) ? $v : (is_numeric($v) ? (int) $v : $default);
    }
}
