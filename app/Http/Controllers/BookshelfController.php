<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\BookshelfDataProvider;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public bookshelf page — /bookshelf.
 *
 * Lists the reader's successfully purchased books (bow_orders confirmed →
 * delivered, no demo fallback) with star ratings and fast pass (resell)
 * actions. Passing requires the book's permanent ownership token and a
 * desired price. Mutations are plain form POSTs that redirect back with
 * a ?flash= message.
 */
class BookshelfController
{
    public function __construct(
        private readonly BookowlView $view,
        private readonly BookshelfDataProvider $shelf,
        private readonly FeedDataProvider $data,
    ) {}

    public function index(Request $request): Response
    {
        $home = $this->data->home();

        $filter = (string) $request->query('filter', 'all');
        $page = (int) $request->query('page', 1);
        $flash = mb_substr((string) $request->query('flash', ''), 0, 160);
        $tone = (string) $request->query('tone', 'ok') === 'error' ? 'error' : 'ok';

        $userId = $this->resolveUserId($request);
        $list = $this->shelf->list($filter, $page, $userId !== '' ? $userId : null);

        $content = $this->view->render('pages/bookshelf', [
            'home' => $home,
            'books' => $list['books'],
            'summary' => $list['summary'],
            'filter' => $list['filter'],
            'page' => $list['page'],
            'pages' => $list['pages'],
            'total' => $list['total'],
            'flash' => $flash,
            'flashTone' => $tone,
            'loggedIn' => $userId !== '',
        ]);

        $html = $this->view->render('layout', [
            'title' => 'Tủ sách của tôi - BookOwl',
            'description' => 'Đánh giá những cuốn sách bạn đã đọc và pass lại sách nhanh chóng trên BookOwl.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }

    /** POST /bookshelf/rate — store a 1-5 star rating, redirect back. */
    public function rate(Request $request): Response
    {
        $filter = (string) $request->post('filter', 'all');
        $bookKey = trim((string) $request->post('book', ''));
        $rating = (int) $request->post('rating', 0);

        if ($bookKey === '' || $rating < 1 || $rating > 5) {
            return $this->back($filter, 'Không hợp lệ: hãy chọn từ 1 đến 5 sao.', 'error');
        }

        if (!$this->shelf->rate($bookKey, $rating, $this->resolveUserId($request))) {
            return $this->back($filter, 'Không thể lưu đánh giá lúc này.', 'error');
        }

        return $this->back($filter, 'Đã lưu đánh giá ' . $rating . ' sao của bạn.');
    }

    /** POST /bookshelf/pass — move a book between owned/listed/sold. */
    public function pass(Request $request): Response
    {
        $filter = (string) $request->post('filter', 'all');
        $bookKey = trim((string) $request->post('book', ''));
        $action = (string) $request->post('action', '');

        if ($bookKey === '' || !in_array($action, ['listed', 'sold', 'owned'], true)) {
            return $this->back($filter, 'Không hợp lệ.', 'error');
        }

        $userId = $this->resolveUserId($request);
        if ($userId === '') {
            return $this->back($filter, 'Bạn cần đăng nhập để thao tác trên tủ sách.', 'error');
        }

        $price = 0;
        if ($action === 'listed') {
            // Only tokenized books may be passed — the token is minted by
            // the book-tokens daemon from the purchase order.
            if (!$this->shelf->hasToken($bookKey)) {
                return $this->back(
                    $filter,
                    'Sách chưa có token sở hữu — daemon đang tạo token từ đơn hàng, thử lại sau.',
                    'error',
                );
            }

            $price = $this->parsePrice((string) $request->post('price', ''));
            if ($price === null) {
                return $this->back($filter, 'Giá mong muốn không hợp lệ (0 – 999.999.999đ).', 'error');
            }
        }

        if (!$this->shelf->setPass($bookKey, $action, $price, $userId)) {
            return $this->back($filter, 'Không thể cập nhật tủ sách lúc này.', 'error');
        }

        $messages = [
            'listed' => 'Đã đưa sách vào danh sách pass với giá mong muốn '
                . number_format($price, 0, ',', '.') . 'đ.',
            'sold' => 'Đã đánh dấu đã bán — BookPress sẽ hiển thị badge "Đã mua".',
            'owned' => 'Đã hoàn tác trạng thái pass.',
        ];

        return $this->back($filter, $messages[$action]);
    }

    /**
     * The signed-in reader's id — same resolution as /orders: the auth
     * context first, then the auth cookie for requests the middleware
     * pipeline skipped. '' when signed out.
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

    /**
     * Parse a desired price — grouped digits accepted (129000, 129.000,
     * 129 000). Returns null when empty, non-numeric, negative or over
     * BookshelfDataProvider::MAX_PASS_PRICE.
     */
    private function parsePrice(string $raw): ?int
    {
        $raw = trim($raw);
        if ($raw === '' || !preg_match('/^[0-9. ]+$/', $raw)) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $raw);
        if ($digits === null || $digits === '') {
            return null;
        }

        $value = (int) $digits;

        return $value <= BookshelfDataProvider::MAX_PASS_PRICE ? $value : null;
    }

    /** Redirect back to the shelf, preserving the active filter. */
    private function back(string $filter, string $flash, string $tone = 'ok'): Response
    {
        $query = http_build_query([
            'filter' => in_array($filter, ['all', 'unrated', 'listed', 'sold'], true) ? $filter : 'all',
            'flash' => $flash,
            'tone' => $tone,
        ]);

        return Response::redirect('/bookshelf?' . $query);
    }
}
