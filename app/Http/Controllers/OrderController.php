<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\CartRepository;
use App\Services\Frontend\FeedDataProvider;
use App\Services\Frontend\OrderDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public orders page — /orders.
 *
 * Lists the current reader's orders (demo-fallback while bow_orders is
 * empty) with a status summary, filter tabs and pagination.
 */
class OrderController
{
    public function __construct(
        private readonly BookowlView $view,
        private readonly OrderDataProvider $orders,
        private readonly FeedDataProvider $data,
        private readonly CartRepository $cart,
    ) {}

    public function index(Request $request): Response
    {
        $home = $this->data->home();

        $status = (string) $request->query('status', 'all');
        $page = (int) $request->query('page', 1);
        $flash = mb_substr((string) $request->query('flash', ''), 0, 160);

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

        // Guest checkout keys orders on the cart cookie — let the guest see
        // exactly their own orders (never anyone else's).
        $guestKey = '';
        if ($userId === '') {
            $cartToken = trim((string) $request->cookie('cart_id', ''));
            if (preg_match('/^[a-f0-9]{32}$/', $cartToken)) {
                $guestKey = $this->cart->resolveKey(null, $cartToken);
            }
        }

        $list = $this->orders->list($status, $page, $userId !== '' ? $userId : null, $guestKey !== '' ? $guestKey : null);

        $content = $this->view->render('pages/orders', [
            'home' => $home,
            'orders' => $list['orders'],
            'summary' => $list['summary'],
            'status' => $list['status'],
            'page' => $list['page'],
            'pages' => $list['pages'],
            'total' => $list['total'],
            'flash' => $flash,
        ]);

        $html = $this->view->render('layout', [
            'title' => 'Đơn hàng của tôi - BookOwl',
            'description' => 'Theo dõi trạng thái và lịch sử các đơn sách bạn đã đặt trên BookOwl.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }
}
