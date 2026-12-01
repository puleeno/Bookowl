<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\CartRepository;
use App\Services\Frontend\FeedDataProvider;
use Cycle\Database\DatabaseInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Checkout — /gio-hang/checkout (GET show, POST place).
 *
 * Turns the current cart into a real bow_orders row. Rent lines carry the
 * deposit (cọc) and buy lines the sale price; the 45-day rental fee
 * (20 000 VND per rented book) is appended as a "fee" line so the item
 * list always sums to the order total. Guests check out with their cart
 * cookie (customer_external_id), signed-in readers with their user id
 * (customer_id) — the same split /orders reads back.
 */
class CheckoutController
{
    /** Business rule: 20 000 VND rental fee per book per 45-day period. */
    private const RENT_FEE = 20000;

    private ?DatabaseInterface $db = null;

    public function __construct(
        private readonly BookowlView $view,
        private readonly CartRepository $cart,
        private readonly FeedDataProvider $data,
    ) {
        try {
            $this->db = app(DatabaseInterface::class);
        } catch (\Throwable) {
            $this->db = null;
        }
    }

    /** GET /gio-hang/checkout — order form filled from the cart. */
    public function show(Request $request): Response
    {
        $home = $this->data->home();
        $flash = mb_substr((string) $request->query('flash', ''), 0, 160);
        $tone = (string) $request->query('tone', 'ok') === 'error' ? 'error' : 'ok';

        $cart = $this->cart->snapshot($this->resolveKey($request));
        if ($cart['count'] === 0) {
            return Response::redirect('/gio-hang?flash=' . urlencode('Giỏ hàng đang trống.') . '&tone=error');
        }

        $rentCount = 0;
        foreach ($cart['items'] as $line) {
            if ($line['type'] === 'rent') {
                $rentCount += (int) $line['quantity'];
            }
        }

        $content = $this->view->render('pages/checkout', [
            'home' => $home,
            'items' => $cart['items'],
            'count' => $cart['count'],
            'subtotal' => $cart['subtotal'],
            'rentCount' => $rentCount,
            'rentFee' => self::RENT_FEE,
            'total' => (int) $cart['subtotal'] + $rentCount * self::RENT_FEE,
            'flash' => $flash,
            'flashTone' => $tone,
        ]);

        $html = $this->view->render('layout', [
            'title' => 'Thanh toán đơn hàng - BookOwl',
            'description' => 'Xác nhận thông tin nhận hàng và đặt cọc / mua sách trên BookOwl.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $cart['count'],
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }

    /** POST /gio-hang/checkout — validate, create the order, empty the cart. */
    public function place(Request $request): Response
    {
        $name = trim((string) $request->post('name', ''));
        $phone = trim((string) $request->post('phone', ''));
        $address = trim((string) $request->post('address', ''));
        $note = mb_substr(trim((string) $request->post('note', '')), 0, 500);

        if ($name === '' || mb_strlen($name) > 255) {
            return $this->back('Vui lòng nhập họ tên của bạn.');
        }
        if ($phone === '' || !preg_match('/^[0-9+().\- ]{8,20}$/', $phone)) {
            return $this->back('Vui lòng nhập số điện thoại hợp lệ.');
        }

        [$key, $userId, $guestKey] = $this->customer($request);
        $cart = $this->cart->snapshot($key);
        if ($cart['count'] === 0) {
            return Response::redirect('/gio-hang?flash=' . urlencode('Giỏ hàng đang trống.') . '&tone=error');
        }

        // Line items: rent → deposit, buy → sale price; the rental fee rides
        // along as its own line so items sum to the order total.
        $items = [];
        $subtotal = 0;
        $rentCount = 0;
        foreach ($cart['items'] as $line) {
            $qty = (int) $line['quantity'];
            $price = (int) $line['price'];
            $subtotal += $price * $qty;
            if ($line['type'] === 'rent') {
                $rentCount += $qty;
            }
            $items[] = [
                'name' => $line['title'] !== '' ? $line['title'] : 'Sách',
                'price' => $price,
                'cover' => $line['cover'],
                'qty' => $qty,
                'type' => $line['type'],
            ];
        }
        if ($rentCount > 0) {
            $items[] = [
                'name' => 'Phí thuê 45 ngày',
                'price' => self::RENT_FEE,
                'cover' => '',
                'qty' => $rentCount,
                'type' => 'fee',
            ];
            $subtotal += self::RENT_FEE * $rentCount;
        }

        $code = sprintf('ORD-%s-%s', date('ymd'), strtoupper(bin2hex(random_bytes(3))));
        $now = time();
        $encoded = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($this->db === null) {
            return $this->back('Không thể đặt hàng lúc này (mất kết nối cơ sở dữ liệu).');
        }

        $table = (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_') . 'orders';
        if (!$this->db->hasTable($table)) {
            return $this->back('Không thể đặt hàng lúc này (bảng đơn hàng thiếu).');
        }

        try {
            $this->db->insert($table)
                ->values([
                    'code' => $code,
                    'status' => 'pending',
                    'source' => 'website',
                    'customer_name' => $name,
                    'customer_mobile' => $phone,
                    'customer_id' => $userId,
                    'customer_external_id' => $guestKey,
                    'items' => $encoded === false ? '[]' : $encoded,
                    'subtotal' => $subtotal,
                    'tax_total' => 0,
                    'discount_total' => 0,
                    'shipping_fee' => 0,
                    'total' => $subtotal,
                    'total_amount' => $subtotal,
                    'shipping_address' => $address,
                    'customer_note' => $note,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->run();
        } catch (\Throwable) {
            return $this->back('Không thể tạo đơn hàng, vui lòng thử lại.');
        }

        $this->cart->clear($key);

        return Response::redirect(
            '/orders?flash=' . urlencode('Đặt hàng thành công! Mã đơn ' . $code . '.'),
        );
    }

    /**
     * Cart key plus the identity stored on the order row.
     *
     * @return array{0: string, 1: string, 2: string} [cartKey, userId, guestKey]
     */
    private function customer(Request $request): array
    {
        $userId = $this->resolveUserId($request);
        if ($userId !== '') {
            return [$this->cart->resolveKey($userId, null), $userId, ''];
        }

        $token = trim((string) $request->cookie('cart_id', ''));
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return ['', '', ''];
        }

        $guestKey = $this->cart->resolveKey(null, $token);

        return [$guestKey, '', $guestKey];
    }

    private function resolveKey(Request $request): string
    {
        return $this->customer($request)[0];
    }

    /** Same resolution as CartController / OrderController. */
    private function resolveUserId(Request $request): string
    {
        $user = function_exists('auth_user') ? auth_user() : null;
        $userId = is_array($user) ? trim((string) ($user['user_id'] ?? '')) : '';
        if ($userId === '') {
            $tokenId = $request->cookie('token');
            if ($tokenId !== null) {
                try {
                    $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                    $token = $tokenStorage->load($tokenId);
                    if ($token !== null && is_array($payload = $token->getPayload())) {
                        $userId = trim((string) ($payload['user_id'] ?? ''));
                    }
                } catch (\Throwable) {
                    // not signed in
                }
            }
        }

        return $userId;
    }

    private function back(string $flash): Response
    {
        return Response::redirect('/gio-hang/checkout?flash=' . urlencode($flash) . '&tone=error');
    }
}
