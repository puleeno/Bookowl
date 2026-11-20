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
 * Lists the reader's purchased books (demo-fallback while bow_orders is
 * empty) with star ratings and fast pass (resell) actions. Mutations are
 * plain form POSTs that redirect back with a ?flash= message.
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

        $list = $this->shelf->list($filter, $page);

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

        if (!$this->shelf->rate($bookKey, $rating)) {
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

        $messages = [
            'listed' => 'Đã đưa sách vào danh sách pass.',
            'sold' => 'Đã đánh dấu đã bán — BookPress sẽ hiển thị badge "Đã mua".',
            'owned' => 'Đã hoàn tác trạng thái pass.',
        ];

        if ($bookKey === '' || !isset($messages[$action])) {
            return $this->back($filter, 'Không hợp lệ.', 'error');
        }

        if (!$this->shelf->setPass($bookKey, $action)) {
            return $this->back($filter, 'Không thể cập nhật tủ sách lúc này.', 'error');
        }

        return $this->back($filter, $messages[$action]);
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
