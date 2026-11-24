<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Contracts\Services\ContentRenderer as ContentRendererContract;
use App\Contracts\Services\RenderedContent;
use App\Exceptions\RenderException;

/**
 * BookOwl SSR content renderer — replaces the theme engine entirely
 * when FrontendMode::isCustom() (the default).
 *
 * Renders full HTML documents (complete=true) through BookowlView:
 * SSR markup ported from bookowl-nest + vanilla-JS islands for CSR behavior.
 */
final class CustomContentRenderer implements ContentRendererContract
{
    /**
     * Template names this renderer can produce. Anything else (e.g. custom
     * theme templates like "page-no-title" variants beyond this list) reports
     * unsupported so PageService falls back to its built-in behavior.
     *
     * @var list<string>
     */
    private const SUPPORTED = [
        'index',
        'home',
        'explore',
        'single',
        'post',
        'page',
        'page-no-title',
        'search',
        'archive',
        '404',
    ];

    private const DEFAULT_TITLE = 'BookOwl - Cộng Đồng Sách & Mạng Xã Hội Đọc Sách';

    private const DEFAULT_DESCRIPTION = 'Nền tảng cộng đồng đọc sách BookOwl - kết nối độc giả, chia sẻ review, trao đổi và mua bán sách.';

    public function __construct(
        private readonly BookowlView $view,
        private readonly FeedDataProvider $data,
    ) {}

    /**
     * @param array<mixed> $post
     */
    public function render(string $template, array $post = []): RenderedContent
    {
        try {
            $page = $this->renderPage($template, $post);
        } catch (\Throwable $e) {
            throw new RenderException(
                'BookOwl frontend render failed for template "' . $template . '": ' . $e->getMessage(),
                0,
                $e,
            );
        }

        return RenderedContent::complete($page);
    }

    public function supports(string $template): bool
    {
        return in_array($template, self::SUPPORTED, true);
    }

    /**
     * @param array<mixed> $post
     */
    private function renderPage(string $template, array $post): string
    {
        $isHome = !in_array($template, ['single', 'post', 'page', 'page-no-title', 'search', '404', 'archive'], true);
        $feed = $isHome && isset($_GET['feed']) && is_string($_GET['feed']) && $_GET['feed'] === 'following'
            ? 'following'
            : null;

        $home = $this->data->home($feed);

        $content = match ($template) {
            'single', 'post' => $this->view->render('pages/single', [
                'post' => $post,
                'home' => $home,
            ]),
            'page', 'page-no-title' => $this->view->render('pages/page', [
                'post' => $post,
                'home' => $home,
            ]),
            'search' => $this->view->render('pages/search', [
                'query' => $this->searchQuery(),
                'results' => $this->data->search($this->searchQuery()),
                'home' => $home,
            ]),
            '404' => $this->view->render('pages/404', [
                'home' => $home,
            ]),
            'archive' => $this->view->render('pages/archive', [
                'term' => $post['term'] ?? null,
                'posts' => $this->data->feed(10),
                'home' => $home,
            ]),
            'explore' => $this->view->render('pages/explore', [
                'home' => $home,
            ]),
            default => $this->view->render('pages/home', [
                'home' => $home,
            ]),
        };

        $title = $this->pageTitle($template, $post);

        return $this->view->render('layout', [
            'title' => $title,
            'description' => self::DEFAULT_DESCRIPTION,
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);
    }

    /**
     * @param array<mixed> $post
     */
    private function pageTitle(string $template, array $post): string
    {
        if (in_array($template, ['single', 'post', 'page', 'page-no-title'], true)) {
            $postTitle = (string) ($post['post_title'] ?? ($post['title'] ?? ''));
            if ($postTitle !== '') {
                return $postTitle . ' - BookOwl';
            }
        }

        if ($template === 'search') {
            $query = $this->searchQuery();
            if ($query !== '') {
                return 'Tìm kiếm: ' . $query . ' - BookOwl';
            }
        }

        if ($template === '404') {
            return 'Không tìm thấy trang - BookOwl';
        }

        if ($template === 'explore') {
            return 'Khám phá - BookOwl';
        }

        return self::DEFAULT_TITLE;
    }

    private function searchQuery(): string
    {
        $query = $_GET['q'] ?? $_GET['s'] ?? '';

        return is_string($query) ? trim($query) : '';
    }
}
