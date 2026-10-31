<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class StatusController
{
    public function __construct(
        private readonly BookowlView $view,
        private readonly FeedDataProvider $data,
    ) {}

    public function show(Request $request, string $id): Response
    {
        $status = $this->data->findStatus($id);
        $home = $this->data->home();
        $comments = $this->data->commentsForStatus($id);

        if ($status === null) {
            $content = $this->view->render('pages/404', [
                'home' => $home,
                'message' => "Không tìm thấy bài viết trạng thái [{$id}].",
            ]);
            $html = $this->view->render('layout', [
                'title' => 'Không tìm thấy bài viết - BookOwl',
                'description' => 'Không tìm thấy bài viết trạng thái yêu cầu.',
                'content' => $content,
                'notificationCount' => $home['notificationCount'] ?? 0,
                'cartCount' => $home['cartCount'] ?? 0,
                'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
            ]);

            return Response::html($html, 404);
        }

        $author = is_array($status['author'] ?? null) ? $status['author'] : [];
        $authorName = (string) ($author['name'] ?? 'Độc giả');
        $cleanContent = strip_tags((string) ($status['content'] ?? ''));
        $excerpt = mb_substr($cleanContent, 0, 100);
        $title = "Trạng thái của {$authorName} - BookOwl";
        $description = $excerpt !== '' ? $excerpt : "Xem bài viết trạng thái của {$authorName} trên BookOwl";

        $content = $this->view->render('pages/status', [
            'status' => $status,
            'comments' => $comments,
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

