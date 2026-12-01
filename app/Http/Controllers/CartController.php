<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\CartRepository;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public cart page — /gio-hang.
 *
 * Guests and signed-in readers share one cart. The cart key is the reader's
 * user id when signed in, otherwise a guest token kept in the "cart_id"
 * cookie (set on every response so it survives even in long-running mode,
 * where PHP's native session id is not available). Mutations are plain form
 * POSTs that redirect back to the cart with a ?flash= message.
 */
class CartController
{
    private const CART_COOKIE = 'cart_id';

    private const CART_COOKIE_MAX_AGE = 60 * 60 * 24 * 30; // 30 days

    public function __construct(
        private readonly BookowlView $view,
        private readonly CartRepository $cart,
        private readonly FeedDataProvider $data,
    ) {}

    public function index(Request $request): Response
    {
        $home = $this->data->home();
        $flash = mb_substr((string) $request->query('flash', ''), 0, 160);
        $tone = (string) $request->query('tone', 'ok') === 'error' ? 'error' : 'ok';

        [$key, $guestToken] = $this->resolveCart($request);
        $cart = $this->cart->snapshot($key);

        $content = $this->view->render('pages/cart', [
            'home' => $home,
            'items' => $cart['items'],
            'count' => $cart['count'],
            'subtotal' => $cart['subtotal'],
            'flash' => $flash,
            'flashTone' => $tone,
        ]);

        $html = $this->view->render('layout', [
            'title' => 'Giỏ hàng của bạn - BookOwl',
            'description' => 'Xem lại các cuốn sách trong giỏ, chỉnh sửa số lượng và tiến hành đặt hàng trên BookOwl.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $cart['count'],
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return $this->withCartCookie(Response::html($html), $guestToken);
    }

    /** POST /gio-hang/add — add a SKU line (from the book page). */
    public function add(Request $request): Response
    {
        $sku = trim((string) $request->post('sku', ''));
        $quantity = max(1, min(99, (int) $request->post('quantity', 1)));
        $redirect = $this->safeRedirect((string) $request->post('redirect', '/gio-hang'));

        if ($sku === '') {
            return $this->withCartCookie(
                Response::redirect('/gio-hang?flash=' . urlencode('Không hợp lệ: thiếu mã sản phẩm.') . '&tone=error'),
                $this->resolveCart($request)[1],
            );
        }

        [$key, $guestToken] = $this->resolveCart($request);
        $this->cart->add($key, [
            'sku' => $sku,
            'type' => (string) $request->post('type', 'buy'),
            'masterId' => (int) $request->post('masterId', 0),
            'title' => (string) $request->post('title', ''),
            'cover' => (string) $request->post('cover', ''),
            'price' => (int) $request->post('price', 0),
            'quantity' => $quantity,
        ]);

        $target = $redirect === '/gio-hang'
            ? '/gio-hang?flash=' . urlencode('Đã thêm sách vào giỏ hàng.')
            : $redirect;

        return $this->withCartCookie(Response::redirect($target), $guestToken);
    }

    /** POST /gio-hang/update — set exact quantity for a SKU line. */
    public function update(Request $request): Response
    {
        $sku = trim((string) $request->post('sku', ''));
        $quantity = (int) $request->post('quantity', 0);
        $type = (string) $request->post('type', 'buy');

        if ($sku === '') {
            return $this->withCartCookie($this->back('Không hợp lệ: thiếu mã sản phẩm.', 'error'), $this->resolveCart($request)[1]);
        }

        [$key, $guestToken] = $this->resolveCart($request);
        $this->cart->setQuantity($key, $sku, $quantity, $type);

        return $this->withCartCookie($this->back('Đã cập nhật giỏ hàng.'), $guestToken);
    }

    /** POST /gio-hang/remove — drop a SKU line. */
    public function remove(Request $request): Response
    {
        $sku = trim((string) $request->post('sku', ''));
        $type = (string) $request->post('type', 'buy');
        if ($sku === '') {
            return $this->withCartCookie($this->back('Không hợp lệ: thiếu mã sản phẩm.', 'error'), $this->resolveCart($request)[1]);
        }

        [$key, $guestToken] = $this->resolveCart($request);
        $this->cart->remove($key, $sku, $type);

        return $this->withCartCookie($this->back('Đã xoá sách khỏi giỏ hàng.'), $guestToken);
    }

    /**
     * Resolve the cart key plus the guest token to persist ('' for signed-in
     * readers). Signed-in readers key on their user id; guests on the
     * "cart_id" cookie, generating one when absent.
     *
     * @return array{0: string, 1: string} [key, guestToken]
     */
    private function resolveCart(Request $request): array
    {
        $userId = $this->resolveUserId($request);
        if ($userId !== '') {
            return [$this->cart->resolveKey($userId, null), ''];
        }

        $token = trim((string) $request->cookie(self::CART_COOKIE, ''));
        if ($token === '' || !preg_match('/^[a-f0-9]{32}$/', $token)) {
            $token = bin2hex(random_bytes(16));
        }

        return [$this->cart->resolveKey(null, $token), $token];
    }

    /** Attach the guest cart cookie when there is a guest token to persist. */
    private function withCartCookie(Response $response, string $guestToken): Response
    {
        if ($guestToken === '') {
            return $response;
        }

        $secure = $this->isSecure();
        $cookie = sprintf(
            '%s=%s; Path=/; Max-Age=%d; %sHttpOnly; SameSite=Lax',
            self::CART_COOKIE,
            urlencode($guestToken),
            self::CART_COOKIE_MAX_AGE,
            $secure ? 'Secure; ' : '',
        );

        return $response->withHeader('Set-Cookie', $cookie);
    }

    private function isSecure(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return true;
        }

        return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
    }

    /**
     * The signed-in reader's id — same resolution as /orders and /bookshelf.
     */
    private function resolveUserId(Request $request): string
    {
        $user = function_exists('auth_user') ? auth_user() : null;
        $userId = is_array($user) ? trim((string) ($user['user_id'] ?? '')) : '';
        if ($userId === '') {
            $tokenId = $request->cookie('token');
            if ($tokenId !== null) {
                $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $tokenStorage->load($tokenId);
                if ($token !== null && is_array($payload = $token->getPayload())) {
                    $userId = trim((string) ($payload['user_id'] ?? ''));
                }
            }
        }

        return $userId;
    }

    /** Only allow same-site relative redirects to avoid open-redirect abuse. */
    private function safeRedirect(string $to): string
    {
        $to = trim($to);
        if ($to === '' || !str_starts_with($to, '/') || str_starts_with($to, '//')) {
            return '/gio-hang';
        }

        return $to;
    }

    private function back(string $flash, string $tone = 'ok'): Response
    {
        return Response::redirect('/gio-hang?flash=' . urlencode($flash) . '&tone=' . $tone);
    }
}