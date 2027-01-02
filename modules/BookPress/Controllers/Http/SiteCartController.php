<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Service\RentalPricing;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use PrestoWorld\Modules\Ecommerce\Domain\Order\Contracts\CartRepositoryInterface;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Storefront cart & checkout API for BookPress sub-sites.
 *
 * Open to all visitors — no store-owner auth required.
 * Customer identity:
 *   - Logged-in user   → user_id from token
 *   - Guest            → 'guest_' . token from bp_cart_id cookie (or IP fallback)
 *
 *   GET    /bookpress/api/{siteId}/cart
 *   POST   /bookpress/api/{siteId}/cart/items
 *   PATCH  /bookpress/api/{siteId}/cart/items/{itemKey}
 *   DELETE /bookpress/api/{siteId}/cart/items/{itemKey}
 *   POST   /bookpress/api/{siteId}/checkout
 */
final class SiteCartController
{
    private const CART_COOKIE = 'bp_cart_id';

    private const CART_COOKIE_MAX_AGE = 60 * 60 * 24 * 30; // 30 days

    private const PLACEHOLDER_IMAGE =
        '/content/themes/timeless/assets/images/vintage_book_collection_1790916263231.jpg';

    public function __construct(
        private Application $app,
        private RouteResolverInterface $resolver,
        private CartRepositoryInterface $cart,
    ) {}

    public function handle(Request $request, string $siteId): Response
    {
        $method = strtoupper($request->method());
        $path   = rtrim($request->path(), '/');

        // Tail after /bookpress/api/{siteId}
        $prefix = rtrim((string) $this->app->config('bookpress.route_prefix', '/bookpress'), '/');
        $base   = $prefix . '/api/' . $siteId;
        $tail   = ltrim(substr($path, strlen($base)), '/');

        try {
            $subsite = $this->resolver->resolveBySiteId($siteId);
            if ($subsite === null) {
                return $this->error('Sub-site không tồn tại.', 404);
            }

            $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));
            [$customerId, $guestToken] = $this->resolveCustomer($request, $method === 'POST');

            // POST /bookpress/api/{siteId}/cart/items — add item
            if ($tail === 'cart/items' && $method === 'POST') {
                return $this->withCartCookie($this->addItem($request, $subsite, $siteId, $businessId, $customerId), $guestToken);
            }

            // GET /bookpress/api/{siteId}/cart — view cart
            if ($tail === 'cart' && $method === 'GET') {
                return $this->withCartCookie($this->getCart($siteId, $businessId, $customerId), $guestToken);
            }

            // PATCH/PUT/DELETE /bookpress/api/{siteId}/cart/items/{itemKey}
            if (str_starts_with($tail, 'cart/items/')) {
                $itemKey = rawurldecode(substr($tail, strlen('cart/items/')));
                if ($itemKey === '') {
                    return $this->error('Thiếu item key.', 400);
                }

                if ($method === 'PATCH' || $method === 'PUT') {
                    return $this->withCartCookie($this->updateItem($request, $siteId, $businessId, $customerId, $itemKey), $guestToken);
                }

                if ($method === 'DELETE') {
                    return $this->withCartCookie($this->removeItem($siteId, $businessId, $customerId, $itemKey), $guestToken);
                }
            }

            // POST /bookpress/api/{siteId}/checkout — place BookPress order
            if ($tail === 'checkout' && $method === 'POST') {
                return $this->withCartCookie($this->checkout($request, $subsite, $siteId, $businessId, $customerId), $guestToken);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->error('Lỗi server: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @param array<string, mixed> $subsite
     */
    private function addItem(Request $request, array $subsite, string $siteId, string $businessId, string $customerId): Response
    {
        $body      = $this->body($request);
        $productId = trim((string) ($body['product_id'] ?? ''));
        $quantity  = max(1, min(99, (int) ($body['quantity'] ?? 1)));
        $type      = in_array($body['type'] ?? '', ['rent', 'buy'], true) ? $body['type'] : 'buy';
        $price     = isset($body['price']) ? max(0, (int) $body['price']) : 0;
        $name      = trim((string) ($body['name'] ?? ''));
        $image     = trim((string) ($body['image'] ?? ''));
        $sku       = trim((string) ($body['sku'] ?? ''));
        $url       = trim((string) ($body['url'] ?? ''));
        $buyPrice  = $price;

        if ($productId === '') {
            return $this->error('Thiếu product_id.', 400);
        }

        // Resolve canonical product data from the subsite catalog when available.
        $product = $this->findProduct($businessId, $productId, $siteId);
        if ($product !== null) {
            if (array_key_exists('is_active', $product) && !((bool) $product['is_active'])) {
                return $this->error('Sản phẩm không còn kinh doanh.', 400);
            }
            if ($this->resolveStock($product) <= 0) {
                return $this->error('Sản phẩm tạm hết hàng.', 400);
            }

            $canonicalId = (string) ($product['external_id'] ?? $product['id'] ?? $productId);
            $productId   = $canonicalId;
            $name        = trim((string) ($product['name'] ?? $name));
            $sku         = trim((string) ($product['sku'] ?? $sku));
            if ($sku === '') {
                $sku = $canonicalId;
            }
            $image       = $this->resolveImage($product);
            $saleRaw     = $product['sale_price'] ?? null;
            $buyPrice    = ($saleRaw !== null && $saleRaw !== '' && (int) $saleRaw > 0)
                ? (int) $saleRaw
                : (int) ($product['price'] ?? 0);
            $slug        = trim((string) ($product['slug'] ?? ''));
            $segment     = $slug !== '' && $slug !== $canonicalId ? ($slug . '-' . $canonicalId . '.html') : ($canonicalId . '.html');
            $host        = StorefrontUrl::hostFromHeaders(
                $request->header('Host') ?? $request->server('HTTP_HOST'),
                $request->header('X-Forwarded-Host'),
            );
            $url         = StorefrontUrl::path($subsite, 'product/' . rawurlencode($segment), $host, StorefrontUrl::domainMapFromFile());
        }

        $rentalQuote = RentalPricing::quote($buyPrice);
        if ($product !== null) {
            $price = $type === 'rent' ? $rentalQuote['deposit'] : $buyPrice;
        }

        if ($image === '') {
            $image = self::PLACEHOLDER_IMAGE;
        }

        // item_key ensures rent and buy are tracked as separate cart lines
        $itemKey  = $productId . '_' . $type;
        $itemData = [
            'item_key'   => $itemKey,
            'product_id' => $productId,
            'sku'        => $sku !== '' ? $sku : $productId,
            'quantity'   => $quantity,
            'type'       => $type,
            'price'      => $price,
            'sale_price' => $buyPrice,
            'rental_fee' => $type === 'rent' ? $rentalQuote['fee'] : 0,
            'name'       => $name,
            'image'      => $image,
            'url'        => $url,
        ];

        $cart = $this->addCartItem($businessId, $siteId, $customerId, $itemData);

        return $this->cartResponse($cart);
    }

    private function getCart(string $siteId, string $businessId, string $customerId): Response
    {
        $cart = $this->findCart($businessId, $siteId, $customerId);

        return $this->cartResponse($cart ?? ['items' => [], 'metadata' => []]);
    }

    private function updateItem(Request $request, string $siteId, string $businessId, string $customerId, string $itemKey): Response
    {
        $body     = $this->body($request);
        $quantity = (int) ($body['quantity'] ?? 0);

        if ($quantity <= 0) {
            return $this->removeItem($siteId, $businessId, $customerId, $itemKey);
        }

        $quantity = min(99, $quantity);
        $cart     = $this->updateCartItem($businessId, $siteId, $customerId, $itemKey, ['quantity' => $quantity]);

        return $this->cartResponse($cart);
    }

    private function removeItem(string $siteId, string $businessId, string $customerId, string $itemKey): Response
    {
        $cart = $this->removeCartItem($businessId, $siteId, $customerId, $itemKey);

        return $this->cartResponse($cart);
    }

    /**
     * @param array<string, mixed> $subsite
     */
    private function checkout(
        Request $request,
        array $subsite,
        string $siteId,
        string $businessId,
        string $customerId,
    ): Response {
        $body          = $this->body($request);
        $name          = trim((string) ($body['name'] ?? $body['customer_name'] ?? ''));
        $phone         = trim((string) ($body['phone'] ?? $body['customer_mobile'] ?? ''));
        $address       = trim((string) ($body['address'] ?? $body['shipping_address'] ?? ''));
        $note          = mb_substr(trim((string) ($body['note'] ?? $body['customer_note'] ?? '')), 0, 500);
        $paymentMethod = trim((string) ($body['payment_method'] ?? 'cod'));
        if (!in_array($paymentMethod, ['cod', 'bank_transfer'], true)) {
            $paymentMethod = 'cod';
        }

        if ($name === '' || mb_strlen($name) > 255) {
            return $this->error('Vui lòng nhập họ tên người nhận.', 400);
        }
        if ($phone === '' || !preg_match('/^[0-9+().\- ]{8,20}$/', $phone)) {
            return $this->error('Vui lòng nhập số điện thoại hợp lệ.', 400);
        }
        if ($address === '' || mb_strlen($address) > 500) {
            return $this->error('Vui lòng nhập địa chỉ nhận sách.', 400);
        }

        $cart  = $this->cart->find($businessId, $siteId, $customerId);
        $lines = is_array($cart['items'] ?? null) ? $cart['items'] : [];
        if ($lines === []) {
            return $this->error('Giỏ hàng đang trống.', 400);
        }

        $summary   = $this->summarize($lines);
        $code      = sprintf('ORD-%s-%s', date('ymd'), strtoupper(bin2hex(random_bytes(3))));
        $now       = time();
        $orderLines = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $qty   = max(1, (int) ($line['quantity'] ?? 1));
            $price = max(0, (int) ($line['price'] ?? 0));
            $type  = ($line['type'] ?? 'buy') === 'rent' ? 'rent' : 'buy';
            $orderLines[] = [
                'id'         => (string) ($line['product_id'] ?? ''),
                'product_id' => (string) ($line['product_id'] ?? ''),
                'sku'        => (string) ($line['sku'] ?? ''),
                'name'       => (string) ($line['name'] ?? 'Sách'),
                'image'      => (string) ($line['image'] ?? ''),
                'price'      => $price,
                'quantity'   => $qty,
                'qty'        => $qty,
                'type'       => $type,
            ];
        }


        if (!$this->app->has(DatabaseInterface::class)) {
            return $this->error('Không thể kết nối cơ sở dữ liệu.', 500);
        }

        /** @var DatabaseInterface $db */
        $db     = $this->app->make(DatabaseInterface::class);
        $prefix = (string) $this->app->config('bookpress.table_prefix', getenv('PW_TABLE_PREFIX') ?: 'pw_');
        $table  = $prefix . 'orders';

        if (!$db->hasTable($table)) {
            return $this->error('Bảng đơn hàng chưa sẵn sàng.', 500);
        }

        $userId = str_starts_with($customerId, 'guest_') ? '' : $customerId;
        $payload = [
            'products' => $orderLines,
            'customer' => [
                'name'    => $name,
                'mobile'  => $phone,
                'address' => $address,
            ],
            'payment' => [
                'method' => $paymentMethod === 'bank_transfer' ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng (COD)',
            ],
            'info' => [
                'description' => $note,
            ],
            'rental' => [
                'days'          => RentalPricing::RENTAL_DAYS,
                'fee_total'     => $summary['rental_fee_total'],
                'deposit_total' => $summary['rental_deposit_total'],
                'refund_total'  => $summary['refund_total'],
            ],
        ];

        $encodedItems   = json_encode($orderLines, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $values = [
            'business_id'          => $businessId,
            'external_id'          => $code,
            'code'                 => $code,
            'subsite_id'           => $siteId,
            'store_id'             => (string) ($subsite['store_id'] ?? ''),
            'status'               => 'pending',
            'source'               => 'bookpress',
            'customer_id'          => $userId,
            'customer_external_id' => $customerId,
            'customer_name'        => $name,
            'customer_mobile'      => $phone,
            'items'                => $encodedItems,
            'payload'              => $encodedPayload,
            'subtotal'             => $summary['subtotal'],
            'tax_total'            => 0,
            'discount_total'       => 0,
            'shipping_fee'         => 0,
            'total'                => $summary['total'],
            'total_amount'         => $summary['total'],
            'shipping_address'     => $address,
            'customer_note'        => $note,
            'created_at'           => $now,
            'updated_at'           => $now,
        ];

        $tableObj = $db->table($table);
        if (method_exists($tableObj, 'hasColumn')) {
            $values = array_filter(
                $values,
                static fn (string $col): bool => $tableObj->hasColumn($col),
                ARRAY_FILTER_USE_KEY,
            );
        }

        $db->insert($table)->values($values)->run();

        $this->clearCart($businessId, $siteId, $customerId);

        return Response::json([
            'success' => true,
            'data'    => [
                'order' => [
                    'code'             => $code,
                    'status'           => 'pending',
                    'subsite_id'       => $siteId,
                    'customer_name'    => $name,
                    'customer_mobile'  => $phone,
                    'shipping_address' => $address,
                    'payment_method'   => $paymentMethod,
                    'subtotal'         => $summary['subtotal'],
                    'rental_fee_total' => $summary['rental_fee_total'],
                    'refund_total'     => $summary['refund_total'],
                    'total'            => $summary['total'],
                    'items'            => $orderLines,
                    'created_at'       => $now,
                ],
            ],
        ], 201, ['Content-Type' => 'application/json']);
    }

    private function cartMethodArity(string $method): int
    {
        return (new \ReflectionMethod($this->cart, $method))->getNumberOfParameters();
    }

    /**
     * @return array<string, mixed>
     */
    private function addCartItem(string $businessId, string $siteId, string $customerId, array $itemData): array
    {
        if ($this->cartMethodArity('addItem') >= 4) {
            return $this->cart->addItem($businessId, $siteId, $customerId, $itemData);
        }

        return $this->cart->addItem($businessId, $customerId, $itemData);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findCart(string $businessId, string $siteId, string $customerId): ?array
    {
        if ($this->cartMethodArity('find') >= 3) {
            return $this->cart->find($businessId, $siteId, $customerId);
        }

        return $this->cart->find($businessId, $customerId);
    }

    /**
     * @return array<string, mixed>
     */
    private function updateCartItem(string $businessId, string $siteId, string $customerId, string $itemKey, array $itemData): array
    {
        if ($this->cartMethodArity('updateItem') >= 5) {
            return $this->cart->updateItem($businessId, $siteId, $customerId, $itemKey, $itemData);
        }

        return $this->cart->updateItem($businessId, $customerId, $itemKey, $itemData);
    }

    /**
     * @return array<string, mixed>
     */
    private function removeCartItem(string $businessId, string $siteId, string $customerId, string $itemKey): array
    {
        if ($this->cartMethodArity('removeItem') >= 4) {
            return $this->cart->removeItem($businessId, $siteId, $customerId, $itemKey);
        }

        return $this->cart->removeItem($businessId, $customerId, $itemKey);
    }

    private function clearCart(string $businessId, string $siteId, string $customerId): bool
    {
        if ($this->cartMethodArity('clear') >= 3) {
            return $this->cart->clear($businessId, $siteId, $customerId);
        }

        return $this->cart->clear($businessId, $customerId);
    }

    /**
     * @param array<string, mixed> $cart
     */
    private function cartResponse(array $cart): Response
    {
        $items   = is_array($cart['items'] ?? null) ? array_values($cart['items']) : [];
        $summary = $this->summarize($items);

        return Response::json([
            'success' => true,
            'data'    => [
                'cart'             => array_merge($cart, ['items' => $items]),
                'item_count'       => $summary['total_quantity'],
                'line_count'       => count($items),
                'subtotal'         => $summary['subtotal'],
                'rent_count'           => $summary['rent_count'],
                'rental_fee_total'     => $summary['rental_fee_total'],
                'rental_deposit_total' => $summary['rental_deposit_total'],
                'refund_total'         => $summary['refund_total'],
                'total'            => $summary['total'],
            ],
        ], 200, ['Content-Type' => 'application/json']);
    }

    /**
     * @param list<mixed> $items
     *
     * @return array{subtotal: int, rent_count: int, rental_fee_total: int, rental_deposit_total: int, refund_total: int, total: int, total_quantity: int}
     */
    private function summarize(array $items): array
    {
        $subtotal           = 0;
        $rentCount          = 0;
        $rentalFeeTotal     = 0;
        $rentalDepositTotal = 0;
        $refundTotal        = 0;
        $totalQuantity      = 0;

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $qty   = max(1, (int) ($item['quantity'] ?? 1));
            $price = max(0, (int) ($item['price'] ?? 0));
            $type  = ($item['type'] ?? 'buy') === 'rent' ? 'rent' : 'buy';

            $totalQuantity += $qty;
            $subtotal      += $price * $qty;
            if ($type === 'rent') {
                $salePrice = max(0, (int) ($item['sale_price'] ?? $price));
                $quote     = RentalPricing::quote($salePrice, $qty);

                $rentCount          += $qty;
                $rentalFeeTotal     += $quote['fee'];
                $rentalDepositTotal += $quote['deposit'];
                $refundTotal        += $quote['refund'];
            }
        }

        // The rental fee is deducted from the deposit on return; the
        // customer pays the quoted deposit upfront.
        return [
            'subtotal'             => $subtotal,
            'rent_count'           => $rentCount,
            'rental_fee_total'     => $rentalFeeTotal,
            'rental_deposit_total' => $rentalDepositTotal,
            'refund_total'         => $refundTotal,
            'total'                => $subtotal,
            'total_quantity'       => $totalQuantity,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findProduct(string $businessId, string $productId, string $siteId): ?array
    {
        if (!$this->app->has(ProductRepositoryInterface::class)) {
            return null;
        }

        /** @var ProductRepositoryInterface $repo */
        $repo = $this->app->make(ProductRepositoryInterface::class);

        return $repo->findById($businessId, $productId, $siteId);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function resolveStock(array $row): int
    {
        $onHand    = (int) ($row['stock_on_hand'] ?? 0);
        $reserved  = (int) ($row['stock_reserved'] ?? 0);
        $available = $row['stock_available'] ?? null;

        if ($onHand > 0 || $reserved > 0) {
            return max(0, (int) ($available ?? 0));
        }

        return max(0, (int) ($available ?? 0), (int) ($row['stock'] ?? 0));
    }

    /**
     * @param array<string, mixed> $row
     */
    private function resolveImage(array $row): string
    {
        if (!empty($row['image']) && is_string($row['image'])) {
            return $row['image'];
        }

        $payload = $row['payload'] ?? [];
        if (is_string($payload) && $payload !== '') {
            $payload = json_decode($payload, true) ?? [];
        }
        if (is_array($payload)) {
            $avatar = $payload['images']['avatar'] ?? $payload['image'] ?? '';
            if (is_string($avatar) && $avatar !== '') {
                return $avatar;
            }
            $others = $payload['images']['others'] ?? null;
            if (is_array($others) && !empty($others[0]) && is_string($others[0])) {
                return $others[0];
            }
        }

        return self::PLACEHOLDER_IMAGE;
    }

    /**
     * Resolve customer identity + optional guest cookie token to persist:
     *  - Authenticated user → [$userId, '']
     *  - Guest with bp_cart_id cookie → ['guest_' . $token, '']
     *  - Guest without cookie → generate token when $issueCookie is true, else IP fallback
     *
     * @return array{0: string, 1: string}
     */
    private function resolveCustomer(Request $request, bool $issueCookie): array
    {
        // auth_user() resolves through the container; a missing auth binding
        // (e.g. headless/API contexts) must degrade to guest identity, not 500.
        $user = null;
        try {
            $user = function_exists('auth_user') ? auth_user() : null;
        } catch (\Throwable) {
            $user = null;
        }

        if (!is_array($user)) {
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
            return [$userId, ''];
        }

        $cookieToken = trim((string) $request->cookie(self::CART_COOKIE, ''));
        if ($cookieToken !== '' && preg_match('/^[a-f0-9]{32}$/', $cookieToken)) {
            return ['guest_' . $cookieToken, ''];
        }

        if ($issueCookie) {
            $newToken = bin2hex(random_bytes(16));

            return ['guest_' . $newToken, $newToken];
        }

        return ['guest_' . md5($this->remoteIp($request)), ''];
    }

    private function withCartCookie(Response $response, string $guestToken): Response
    {
        if ($guestToken === '') {
            return $response;
        }

        $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        $cookie = sprintf(
            '%s=%s; Path=/; Max-Age=%d; %sHttpOnly; SameSite=Lax',
            self::CART_COOKIE,
            urlencode($guestToken),
            self::CART_COOKIE_MAX_AGE,
            $secure ? 'Secure; ' : '',
        );

        return $response->withHeader('Set-Cookie', $cookie);
    }

    private function remoteIp(Request $request): string
    {
        foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $key) {
            $val = $_SERVER[$key] ?? '';
            if ($val !== '') {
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
