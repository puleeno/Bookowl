<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\Ecommerce\Domain\Order\Contracts\CartRepositoryInterface;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Storefront cart API for BookPress sub-sites.
 *
 * Open to all visitors — no store-owner auth required.
 * Customer identity:
 *   - Logged-in user   → user_id from token
 *   - Guest            → 'guest_' . md5(remote_ip)
 *
 *   POST   /bookpress/api/{siteId}/cart/items
 *   GET    /bookpress/api/{siteId}/cart
 *   DELETE /bookpress/api/{siteId}/cart/items/{itemKey}
 */
final class SiteCartController
{
    public function __construct(
        private Application $app,
        private RouteResolverInterface $resolver,
        private CartRepositoryInterface $cart,
    ) {}

    public function handle(Request $request, string $siteId): Response
    {
        $method = strtoupper($request->method());
        $path   = rtrim($request->path(), '/');

        // Determine operation from the last path segment(s)
        // Tail after /bookpress/api/{siteId}
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base   = $prefix . '/api/' . $siteId;
        $tail   = ltrim(substr($path, strlen($base)), '/');

        try {
            $subsite = $this->resolver->resolveBySiteId($siteId);
            if ($subsite === null) {
                return $this->error('Sub-site không tồn tại.', 404);
            }

            $businessId  = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));
            $customerId  = $this->resolveCustomerId($request);

            // POST /bookpress/api/{siteId}/cart/items — add item
            if ($tail === 'cart/items' && $method === 'POST') {
                return $this->addItem($request, $businessId, $customerId);
            }

            // GET /bookpress/api/{siteId}/cart — view cart
            if ($tail === 'cart' && $method === 'GET') {
                return $this->getCart($businessId, $customerId);
            }

            // DELETE /bookpress/api/{siteId}/cart/items/{itemKey}
            if (str_starts_with($tail, 'cart/items/') && $method === 'DELETE') {
                $itemKey = substr($tail, strlen('cart/items/'));
                if ($itemKey === '') {
                    return $this->error('Thiếu item key.', 400);
                }
                return $this->removeItem($businessId, $customerId, $itemKey);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->error('Lỗi server: ' . $e->getMessage(), 500);
        }
    }

    private function addItem(Request $request, string $businessId, string $customerId): Response
    {
        $body       = $this->body($request);
        $productId  = trim((string) ($body['product_id'] ?? ''));
        $quantity   = max(1, (int) ($body['quantity'] ?? 1));
        $type       = in_array($body['type'] ?? '', ['rent', 'buy'], true) ? $body['type'] : 'buy';
        $price      = isset($body['price']) ? (int) $body['price'] : 0;
        $name       = trim((string) ($body['name'] ?? ''));

        if ($productId === '') {
            return $this->error('Thiếu product_id.', 400);
        }

        // item_key ensures rent and buy are tracked as separate cart lines
        $itemKey  = $productId . '_' . $type;
        $itemData = [
            'item_key'   => $itemKey,
            'product_id' => $productId,
            'quantity'   => $quantity,
            'type'       => $type,
            'price'      => $price,
            'name'       => $name,
        ];

        $cart = $this->cart->addItem($businessId, $customerId, $itemData);

        return Response::json([
            'success' => true,
            'data'    => [
                'cart'       => $cart,
                'item_count' => count($cart['items'] ?? []),
            ],
        ], 200, ['Content-Type' => 'application/json']);
    }

    private function getCart(string $businessId, string $customerId): Response
    {
        $cart = $this->cart->find($businessId, $customerId);

        return Response::json([
            'success' => true,
            'data'    => [
                'cart'       => $cart ?? ['items' => [], 'metadata' => []],
                'item_count' => $cart ? count($cart['items'] ?? []) : 0,
            ],
        ], 200, ['Content-Type' => 'application/json']);
    }

    private function removeItem(string $businessId, string $customerId, string $itemKey): Response
    {
        $cart = $this->cart->removeItem($businessId, $customerId, $itemKey);

        return Response::json([
            'success' => true,
            'data'    => [
                'cart'       => $cart,
                'item_count' => count($cart['items'] ?? []),
            ],
        ], 200, ['Content-Type' => 'application/json']);
    }

    /**
     * Resolve customer identity:
     *  - Authenticated user → user_id from token
     *  - Guest              → 'guest_' . md5(remote_ip)
     */
    private function resolveCustomerId(Request $request): string
    {
        // Try auth_user() first (may be populated by AuthMiddleware)
        $user = function_exists('auth_user') ? auth_user() : null;

        if (!is_array($user)) {
            // ModuleRouter may bypass AuthMiddleware; try cookie token directly
            $tokenId = $request->cookie('token');
            if ($tokenId !== null) {
                try {
                    $tokenStorage = $this->app->make(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                    $token        = $tokenStorage->load($tokenId);
                    if ($token !== null && is_array($payload = $token->getPayload())) {
                        $user = $payload;
                    }
                } catch (\Throwable) {
                    // ignore — fall through to guest
                }
            }
        }

        $userId = is_array($user) ? trim((string) ($user['user_id'] ?? '')) : '';
        if ($userId !== '') {
            return $userId;
        }

        // Guest: derive stable key from IP
        $ip = $this->remoteIp($request);

        return 'guest_' . md5($ip);
    }

    private function remoteIp(Request $request): string
    {
        // Respect trusted proxy headers if present
        foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $key) {
            $val = $_SERVER[$key] ?? '';
            if ($val !== '') {
                // X-Forwarded-For may be a comma-separated list; take the first
                return trim(explode(',', $val)[0]);
            }
        }

        return '0.0.0.0';
    }

    /**
     * @return array<string, mixed>
     */
    private function body(Request $request): array
    {
        $body = $request->getJson() ?? $request->post();

        return is_array($body) ? $body : [];
    }

    private function error(string $message, int $status = 400): Response
    {
        return Response::json(
            ['success' => false, 'error' => $message],
            $status,
            ['Content-Type' => 'application/json'],
        );
    }
}
