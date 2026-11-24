<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class AuthorController
{
    public function __construct(
        private readonly BookowlView $view,
        private readonly FeedDataProvider $data,
    ) {}

    public function show(Request $request, string $id): Response
    {
        $author = $this->data->findAuthor($id);
        $home = $this->data->home();

        if ($author === null) {
            $content = $this->view->render('pages/404', [
                'home' => $home,
                'message' => "Không tìm thấy tác giả [{$id}].",
            ]);
            $html = $this->view->render('layout', [
                'title' => 'Không tìm thấy tác giả - BookOwl',
                'description' => 'Không tìm thấy trang tác giả yêu cầu.',
                'content' => $content,
                'notificationCount' => $home['notificationCount'] ?? 0,
                'cartCount' => $home['cartCount'] ?? 0,
                'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
            ]);

            return Response::html($html, 404);
        }

        $authorName = (string) ($author['name'] ?? 'Độc giả');
        $title = $authorName . ' - BookOwl';
        $description = 'Xem các bài viết và hoạt động của ' . $authorName . ' trên BookOwl.';

        $content = $this->view->render('pages/author', [
            'author' => $author,
            'home' => $home,
        ]);

        $html = $this->view->render('layout', [
            'title' => $title,
            'description' => $description,
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }
}