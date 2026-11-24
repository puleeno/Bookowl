<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Bisac;
use App\Services\Frontend\BookDataProvider;
use App\Services\Frontend\BookowlView;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public category browse page — /the-loai/{slug}.
 *
 * Lists active books whose BISAC subject_codes contain the category's code,
 * ranked by product views. The slug is a Vietnamese label slug (e.g.
 * "toan-hoc") resolved back to a BISAC code via Bisac::findCode().
 */
class CategoryController
{
    private const PER_PAGE = 24;

    public function __construct(
        private readonly BookowlView $view,
        private readonly BookDataProvider $books,
        private readonly FeedDataProvider $data,
    ) {}

    public function show(Request $request, string $slug): Response
    {
        $slug = rawurldecode($slug);
        $code = Bisac::findCode($slug);
        $home = $this->data->home();

        if ($code === null) {
            return $this->notFound($home);
        }

        $label = Bisac::label($code);
        $page = max(1, (int) $request->query('page', 1));
        $total = $this->books->countBySubjectCode($code);
        $pages = $total > 0 ? (int) ceil($total / self::PER_PAGE) : 1;
        $page = min($page, $pages);

        $items = $this->books->listBySubjectCode(
            $code,
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE,
        );

        $content = $this->view->render('pages/category', [
            'home' => $home,
            'code' => $code,
            'label' => $label,
            'books' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);

        $html = $this->view->render('layout', [
            'title' => $label . ' - BookOwl',
            'description' => 'Khám phá sách thuộc thể loại ' . $label . ' trên BookOwl.',
            'content' => $content,
            'canonical' => $this->canonical($request, '/the-loai/' . $slug),
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }

    private function notFound(array $home): Response
    {
        $content = $this->view->render('pages/404', ['home' => $home]);
        $html = $this->view->render('layout', [
            'title' => 'Không tìm thấy thể loại - BookOwl',
            'description' => 'Thể loại bạn tìm không tồn tại.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html, 404);
    }

    private function canonical(Request $request, string $path): string
    {
        $forwarded = strtolower((string) $request->header('X-Forwarded-Proto', ''));
        $https = $forwarded === 'https'
            || ($request->server('HTTPS') !== null && $request->server('HTTPS') !== '' && $request->server('HTTPS') !== 'off');

        $host = (string) $request->header('Host', '');
        if ($host === '') {
            $host = (string) $request->server('HTTP_HOST', '');
        }
        if ($host === '') {
            $host = 'bookowl.org';
        }

        return ($https ? 'https' : 'http') . '://' . $host . $path;
    }
}