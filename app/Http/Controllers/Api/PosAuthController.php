<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use Witals\Framework\Application;
use Witals\Framework\Contracts\Auth\TokenStorageInterface;
use Witals\Framework\Contracts\Auth\HttpTransportInterface;
use Cake\Chronos\Chronos;

class PosAuthController
{
    protected Application $app;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function login(Request $request): Response
    {
        $data = $request->getJson();
        if (!is_array($data)) {
            $data = $request->post();
        }
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($email === '' || $password === '') {
            return Response::json(['success' => false, 'error' => 'Email và mật khẩu là bắt buộc.'], 400);
        }

        $user = $this->authenticateUser($email, $password);
        if ($user === null) {
            return Response::json(['success' => false, 'error' => 'Email hoặc mật khẩu không đúng.'], 401);
        }

        $tokenStorage = $this->app->make(TokenStorageInterface::class);
        $expiresAt = Chronos::now()->addDays(30);
        $token = $tokenStorage->create([
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'] ?? 'user',
            'name'    => $user['name'] ?? $user['email'],
        ], $expiresAt);

        $tokenString = $token->getID();

        $bookpress = $this->listBookPress((string) $user['id']);

        return Response::json([
            'success' => true,
            'data' => [
                'token' => $tokenString,
                'user' => [
                    'id'    => $user['id'],
                    'email' => $user['email'],
                    'name'  => $user['name'] ?? $user['email'],
                    'role'  => $user['role'] ?? 'user',
                ],
                'bookpress' => $bookpress,
            ],
        ]);
    }

    public function bookpress(Request $request): Response
    {
        $user = $this->authUser($request);
        if ($user === null) {
            return Response::json(['success' => false, 'error' => 'Vui lòng đăng nhập.'], 401);
        }
        $userId = trim((string) ($user['user_id'] ?? $user['id'] ?? ''));
        if ($userId === '') {
            return Response::json(['success' => false, 'error' => 'Vui lòng đăng nhập.'], 401);
        }
        return Response::json([
            'success' => true,
            'data' => ['items' => $this->listBookPress($userId)],
        ]);
    }

    public function me(Request $request): Response
    {
        $user = $this->authUser($request);
        if ($user === null) {
            return Response::json(['success' => false, 'error' => 'Vui lòng đăng nhập.'], 401);
        }
        return Response::json(['success' => true, 'data' => ['user' => $user]]);
    }

    protected function authUser(Request $request): ?array
    {
        $u = function_exists('auth_user') ? auth_user() : null;
        if (is_array($u)) {
            return $u;
        }
        $tokenId = $request->cookie('token');
        $authHeader = '';
        foreach (['Authorization', 'authorization', 'AUTHORIZATION', 'HTTP_AUTHORIZATION'] as $hk) {
            $v = $request->header($hk);
            if (is_string($v) && $v !== '') { $authHeader = $v; break; }
        }
        if ($authHeader === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
        }
        if ($tokenId === null && preg_match('/Bearer\s+(.+)/i', $authHeader, $m)) {
            $tokenId = trim($m[1]);
        }
        if ($tokenId !== null && $tokenId !== '') {
            try {
                $tokenStorage = $this->app->make(TokenStorageInterface::class);
                $token = $tokenStorage->load($tokenId);
                if ($token !== null && is_array($payload = $token->getPayload())) {
                    return $payload;
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }
        return null;
    }

    protected function listBookPress(string $userId): array
    {
        try {
            $db = $this->app->make(\Cycle\Database\DatabaseInterface::class);
            $prefix = (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
            $ownersTable = $prefix . 'bookpress_owners';
            $subsitesTable = $prefix . 'bookpress_subsites';
            if (!$db->hasTable($ownersTable) || !$db->hasTable($subsitesTable)) {
                return [];
            }
            $stmt = $db->query(
                "SELECT s.subsite_id, s.title, s.custom_domain, s.slug, o.id AS store_id, o.business_id " .
                "FROM {$subsitesTable} AS s INNER JOIN {$ownersTable} AS o ON o.id = s.store_id " .
                "WHERE o.owner_id = ?",
                [$userId]
            );
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $out = [];
            foreach ($rows as $r) {
                $r = (array) $r;
                $out[] = [
                    'siteId'       => (string) ($r['subsite_id'] ?? ''),
                    'title'        => (string) ($r['title'] ?? ''),
                    'slug'         => (string) ($r['slug'] ?? ''),
                    'customDomain' => (string) ($r['custom_domain'] ?? ''),
                    'storeId'      => (string) ($r['store_id'] ?? ''),
                    'businessId'   => (string) ($r['business_id'] ?? ''),
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected function authenticateUser(string $email, string $password): ?array
    {
        try {
            $db = $this->app->make(\Cycle\Database\DatabaseInterface::class);
            $prefix = (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');

            $nativeCandidates = [
                ['table' => $prefix . 'users', 'passwordColumn' => 'password_hash', 'nameColumn' => 'display_name'],
                ['table' => 'users', 'passwordColumn' => 'password', 'nameColumn' => 'name'],
            ];
            foreach ($nativeCandidates as $candidate) {
                if (!$db->hasTable($candidate['table'])) continue;
                $user = $db->table($candidate['table'])->where('email', $email)->run()->fetch();
                if ($user && isset($user[$candidate['passwordColumn']]) && is_string($user[$candidate['passwordColumn']]) && $user[$candidate['passwordColumn']] !== '' && password_verify($password, $user[$candidate['passwordColumn']])) {
                    return [
                        'id'    => $user['id'],
                        'email' => $user['email'],
                        'name'  => $user[$candidate['nameColumn']] ?? ($user['username'] ?? $email),
                        'role'  => $user['role'] ?? 'user',
                    ];
                }
            }

            $wpPrefix = (string) (getenv('WP_TABLE_PREFIX') ?: 'wp_');
            $wpUsersTable = $db->hasTable('wp_users') ? 'wp_users' : ($db->hasTable($wpPrefix . 'users') ? $wpPrefix . 'users' : null);
            if ($wpUsersTable !== null) {
                $wpUser = $db->table($wpUsersTable)->where('user_email', $email)->orWhere('user_login', $email)->run()->fetch();
                if ($wpUser) {
                    $hash = (string) $wpUser['user_pass'];
                    $isValid = false;
                    if (str_starts_with($hash, '$P$') || str_starts_with($hash, '$H$')) {
                        $isValid = $this->verifyPhpass($password, $hash);
                    } else {
                        $isValid = password_verify($password, $hash);
                    }
                    if ($isValid) {
                        $role = 'user';
                        $metaKey = $wpPrefix . 'capabilities';
                        $metaTable = $db->hasTable('wp_usermeta') ? 'wp_usermeta' : $wpPrefix . 'usermeta';
                        if ($db->hasTable($metaTable)) {
                            $cap = $db->table($metaTable)->where('user_id', $wpUser['ID'])->where('meta_key', $metaKey)->run()->fetch();
                            if ($cap && !empty($cap['meta_value'])) {
                                $data = @unserialize($cap['meta_value'], ['allowed_classes' => false]);
                                if (is_array($data)) {
                                    $roles = array_keys($data);
                                    if (in_array('administrator', $roles)) $role = 'administrator';
                                    elseif (in_array('editor', $roles)) $role = 'editor';
                                    else $role = reset($roles) ?: 'user';
                                }
                            }
                        }
                        return [
                            'id'    => $wpUser['ID'],
                            'email' => $wpUser['user_email'],
                            'name'  => $wpUser['display_name'],
                            'role'  => $role,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('PosAuth error: ' . $e->getMessage());
        }
        return null;
    }

    private function verifyPhpass(string $password, string $hash): bool
    {
        $itoa64 = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $countLog2 = strpos($itoa64, $hash[3]);
        if ($countLog2 === false || $countLog2 < 7 || $countLog2 > 30) return false;
        $count = 1 << $countLog2;
        $salt = substr($hash, 4, 8);
        if (strlen($salt) !== 8) return false;
        $digest = md5($salt . $password, true);
        for ($i = 0; $i < $count; $i++) $digest = md5($digest . $password, true);
        $expected = substr($hash, 0, 12) . $this->phpassEncode64($digest, 16, $itoa64);
        return hash_equals($hash, $expected);
    }

    private function phpassEncode64(string $input, int $length, string $itoa64): string
    {
        $output = '';
        $i = 0;
        do {
            $value = ord($input[$i++]);
            $output .= $itoa64[$value & 0x3f];
            if ($i < $length) $value |= ord($input[$i]) << 8;
            $output .= $itoa64[($value >> 6) & 0x3f];
            if ($i++ >= $length) break;
            if ($i < $length) $value |= ord($input[$i]) << 16;
            $output .= $itoa64[($value >> 12) & 0x3f];
            if ($i++ >= $length) break;
            $output .= $itoa64[($value >> 18) & 0x3f];
        } while ($i < $length);
        return $output;
    }
}
