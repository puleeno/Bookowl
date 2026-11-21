<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\CatalogValidator;
use PrestoWorld\Modules\BookPress\Support\BookPressAccess;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Per-account product audit API (Seller Center).
 *
 * Lists the products that need attention — rows locked by import
 * validation (status='locked' + validation_errors JSON) or pending audit
 * (ai_audit=false AND manual_audit=false) — and lets the store owner mark
 * a row as manually audited (manual_audit=true), which unlocks it so it
 * can be published/sold again.
 *
 * Scoped to the logged-in user: only products whose store is owned by the
 * auth token's user_id are visible or mutable (ownership enforced in the
 * repository query via stores.owner_id — no site context required).
 *
 *   GET  /bookpress/api/audit/products
 *          ?state=locked|pending|all&page=&per_page=&site=&keyword=
 *   POST /bookpress/api/audit/products/{id}/unlock   {force?: bool, activate?: bool}
 *
 * Unlock semantics: the row is re-validated against the import rules; a
 * row that still fails gets 409 + validation_errors (fix the data first)
 * unless force=true — the explicit "human says it's fine" override. On
 * success: manual_audit=true, validation_errors=null, status active /
 * inactive per `activate` (default true).
 */
final class ProductAuditController
{
    private readonly CatalogValidator $validator;

    public function __construct(
        private ProductRepositoryInterface $products,
        ?CatalogValidator $validator = null,
    ) {
        $this->validator = $validator ?? new CatalogValidator();
    }

    public function handle(Request $request): Response
    {
        $userId = $this->userId($request);
        if ($userId === '') {
            return $this->error('Vui lòng đăng nhập để kiểm duyệt sản phẩm.', 401);
        }

        try {
            $method = strtoupper($request->method());
            $path = rtrim($request->path(), '/');
            $base = $this->base();

            if ($path === $base . '/products') {
                return $method === 'GET'
                    ? $this->listProducts($request, $userId)
                    : $this->error('Method not allowed', 405);
            }

            if (preg_match('#^' . preg_quote($base, '#') . '/products/(\d+)/unlock$#', $path, $matches) === 1) {
                return $method === 'POST'
                    ? $this->unlock($request, $userId, (int) $matches[1])
                    : $this->error('Method not allowed', 405);
            }

            return $this->error('Not found', 404);
        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    private function listProducts(Request $request, string $userId): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $state = (string) $request->query('state', 'locked');
        if (!in_array($state, ['locked', 'pending', 'all'], true)) {
            $state = 'locked';
        }

        // Root users access on behalf of any owner — empty ownerId means "all
        // owners" in searchForOwner. Regular users only see their own stores.
        $ownerId = $this->isRoot($request) ? '' : $userId;

        $result = $this->products->searchForOwner($ownerId, [
            'state' => $state,
            'subsite_id' => trim((string) $request->query('site', '')),
            'keyword' => trim((string) $request->query('keyword', '')),
        ], ($page - 1) * $perPage, $perPage);

        return $this->ok([
            'items' => array_map(fn (array $row): array => $this->present($row), $result['items']),
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'state' => $state,
        ]);
    }

    private function isRoot(Request $request): bool
    {
        $user = $this->userPayload($request);

        return $user !== [] && BookPressAccess::isRootUser($user);
    }

    private function unlock(Request $request, string $userId, int $id): Response
    {
        $ownerId = $this->isRoot($request) ? '' : $userId;
        $found = $this->products->searchForOwner($ownerId, ['id' => $id, 'state' => 'all'], 0, 1);
        $row = $found['items'][0] ?? null;
        if (!is_array($row)) {
            return $this->error('Sản phẩm không tồn tại hoặc bạn không có quyền quản lý.', 404);
        }

        $body = $this->body($request);
        $force = (bool) ($body['force'] ?? false);
        $activate = (bool) ($body['activate'] ?? true);

        // Re-validate the CURRENT data — a manual unlock clears rows that
        // now pass the import rules; force=true overrides (human says OK).
        $errors = $this->validator->validate([
            'name' => (string) ($row['name'] ?? ''),
            'sku' => (string) ($row['sku'] ?? ''),
            'price' => (int) ($row['price'] ?? 0),
            'sale_price' => $row['sale_price'] ?? null,
            'stock' => (int) ($row['stock'] ?? 0),
        ]);

        if ($errors !== [] && !$force) {
            return Response::json([
                'success' => false,
                'error' => 'Dữ liệu sản phẩm vẫn còn lỗi — hãy sửa trước khi mở khóa (hoặc force=true).',
                'validation_errors' => $errors,
            ], 409);
        }

        // save() is a full-row upsert: merge the existing row (decoding the
        // JSON-string columns read paths leave untouched) then override the
        // audit flags.
        $unlocked = $this->products->save((string) ($row['business_id'] ?? ''), array_merge(
            $this->forSave($row),
            [
                'external_id' => (string) ($row['external_id'] ?? ''),
                'is_active' => $activate,
                'status' => $activate ? 'active' : 'inactive',
                'manual_audit' => true,
                'validation_errors' => null,
            ],
        ));

        return $this->ok(['product' => $this->present($unlocked)]);
    }

    /**
     * Decode the columns read paths return as JSON strings so save() does
     * not re-encode them a second time.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function forSave(array $row): array
    {
        if (is_string($row['images'] ?? null)) {
            $decoded = json_decode($row['images'], true);
            $row['images'] = is_array($decoded) ? $decoded : [];
        }
        if (is_string($row['payload'] ?? null)) {
            $decoded = json_decode($row['payload'], true);
            $row['payload'] = is_array($decoded) ? $decoded : [];
        }

        return $row;
    }

    /**
     * API shape of one product: decoded errors + typed flags.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function present(array $row): array
    {
        $errors = $row['validation_errors'] ?? null;
        if (is_string($errors)) {
            $decoded = json_decode($errors, true);
            $errors = is_array($decoded) ? $decoded : null;
        }
        $errors = is_array($errors) && $errors !== [] ? $errors : null;

        $errorCount = 0;
        foreach ($errors ?? [] as $messages) {
            $errorCount += count((array) $messages);
        }

        $row['validation_errors'] = $errors;
        $row['error_count'] = $errorCount;
        $row['is_active'] = (bool) ($row['is_active'] ?? false);
        $row['ai_audit'] = (bool) ($row['ai_audit'] ?? false);
        $row['manual_audit'] = (bool) ($row['manual_audit'] ?? false);
        $row['price'] = (int) ($row['price'] ?? 0);
        $row['sale_price'] = $row['sale_price'] === null || $row['sale_price'] === '' ? null : (int) $row['sale_price'];
        $row['stock'] = (int) ($row['stock'] ?? 0);
        $row['updated_at'] = (int) ($row['updated_at'] ?? 0);

        return $row;
    }

    private function userId(Request $request): string
    {
        $user = $this->userPayload($request);

        return trim((string) ($user['user_id'] ?? ''));
    }

    /**
     * Resolve the auth user payload: auth_user() first, then the token cookie
     * (AuthMiddleware may not have run for module routes).
     *
     * @return array<string, mixed>
     */
    private function userPayload(Request $request): array
    {
        $user = function_exists('auth_user') ? auth_user() : null;
        if (!is_array($user)) {
            $tokenId = $request->cookie('token');
            if ($tokenId !== null && $tokenId !== '') {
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

        return is_array($user) ? $user : [];
    }

    private function base(): string
    {
        $prefix = rtrim((string) app()->config('bookpress.route_prefix', '/bookpress'), '/');

        return $prefix . '/api/audit';
    }

    /**
     * @return array<string, mixed>
     */
    private function body(Request $request): array
    {
        $body = $request->getJson() ?? $request->post();

        return is_array($body) ? $body : [];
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
