<?php

declare(strict_types=1);

namespace Bookowl\Demo\Controllers;

use Bookowl\Demo\Db;
use Bookowl\Demo\Http\Response;
use Bookowl\Demo\Http\View;
use Bookowl\Demo\Modules\BookRepository;
use Bookowl\Demo\Modules\FeedRepository;
use Bookowl\Demo\Modules\OrderService;

class HomeController
{
    public function __construct(private View $view, private ?Db $db = null)
    {
        $this->db = $db ?? Db::instance();
    }

    public function index(): Response
    {
        $bookRepo = new BookRepository($this->db);
        $feedRepo = new FeedRepository($this->db);

        $books = $bookRepo->search(null, 12);
        $posts = $feedRepo->posts(1, null, 20);

        $state = [
            'activeTab' => 'home',
            'posts' => $posts,
            'books' => array_map(static fn ($b) => [
                'id' => (int)($b['id'] ?? 0),
                'title' => (string)($b['post_title'] ?? ''),
                'author' => (string)($b['author_name'] ?? ''),
                'price' => (int)($b['unit_price'] ?? 0),
                'cover' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=600',
                'rating' => (float)($b['rating_avg'] ?? 4.5),
                'reviewCount' => (int)($b['rating_count'] ?? 0),
                'category' => 'all',
            ], $books),
        ];

        $html = $this->view->render('pages.home', [
            'title' => 'BookOwl - Cộng đồng đọc sách',
            'activeTab' => 'home',
            'initialState' => $state,
            'posts' => $posts,
            'books' => $books,
        ]);

        return Response::html($html)->withSecurityHeaders();
    }
}