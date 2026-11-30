<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Frontend\FeedDataProvider;
use PrestoWorld\Modules\SocialFeed\Contracts\SocialPostRepositoryInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Community feed post creation — POST /api/feed/posts.
 *
 * Stores a new reader post into bow_social_posts (business_id = '',
 * status = published) which the SSR home feed and GET /api/feed read.
 * The CSR composer (assets/frontend/composer.js) calls this endpoint.
 */
final class FeedPostController
{
    /** Post types the composer can create. */
    private const ALLOWED_TYPES = ['status', 'image', 'quote', 'review', 'book'];

    private const MAX_CONTENT_LENGTH = 5000;
    private const MAX_IMAGES = 4;
    private const MAX_IMAGE_LENGTH = 2000;

    public function __construct(
        private readonly FeedDataProvider $feed,
        private readonly SocialPostRepositoryInterface $posts,
    ) {}

    public function store(Request $request): Response
    {
        $user = $this->feed->currentUser();
        if (($user['id'] ?? '') === '') {
            return Response::json(
                ['ok' => false, 'error' => 'Bạn cần đăng nhập để đăng bài viết.'],
                401,
            );
        }

        $payload = $request->getJson() ?? [];

        $type = (string) ($payload['type'] ?? 'status');
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            $type = 'status';
        }

        $content = trim((string) ($payload['content'] ?? ''));
        if (mb_strlen($content) > self::MAX_CONTENT_LENGTH) {
            return Response::json(
                ['ok' => false, 'error' => 'Nội dung tối đa ' . self::MAX_CONTENT_LENGTH . ' ký tự.'],
                422,
            );
        }

        $images = $this->sanitizeImages($payload['images'] ?? null);
        $book = $this->sanitizeBook($payload);
        $quoteAuthor = trim((string) ($payload['quote_author'] ?? ''));
        $rating = max(0, min(5, (int) ($payload['rating'] ?? 0)));

        // Per-type requirements — one meaningful piece of content is required.
        if ($type === 'image' && $images === []) {
            return Response::json(['ok' => false, 'error' => 'Hãy thêm ít nhất một ảnh.'], 422);
        }
        if ($type === 'book' && ($book['title'] ?? '') === '') {
            return Response::json(['ok' => false, 'error' => 'Hãy nhập tên sách.'], 422);
        }
        if ($content === '' && $images === [] && ($book['title'] ?? '') === '' && $type === 'status') {
            return Response::json(['ok' => false, 'error' => 'Hãy nhập nội dung bài viết.'], 422);
        }

        $payloadBag = [
            'quote_author' => $quoteAuthor,
            'rating' => $rating,
            'book_title' => $book['title'] ?? '',
            'book_author' => $book['author'] ?? '',
            'book_price' => (int) ($book['price'] ?? 0),
            'book_image' => $book['image'] ?? '',
        ];

        try {
            $saved = $this->posts->save('', [
                'user_id' => (string) $user['id'],
                'user_name' => (string) ($user['name'] ?? 'Độc giả BookOwl'),
                'user_avatar' => (string) ($user['avatar'] ?? ''),
                'type' => $type,
                'content' => $content,
                'images' => $images,
                'status' => 'published',
                'payload' => $payloadBag,
            ]);
        } catch (\Throwable $e) {
            error_log('[feed-post-create] ' . $e->getMessage());

            return Response::json(['ok' => false, 'error' => 'Không thể đăng bài. Vui lòng thử lại.'], 500);
        }

        // Re-read through the feed mapper so the response matches the feed
        // shape the client already knows how to render.
        $post = $this->feed->findStatus((string) ($saved['id'] ?? ''));

        // Bump the full-page cache generation so the next GET / (anonymous,
        // no cookies) re-renders with the new post instead of serving a
        // stale cached page until TTL expiry.
        \PrestoWorld\Core\Cache\CacheGen::bump(\PrestoWorld\Core\Cache\FileCacheStore::NS);

        return Response::json(['ok' => true, 'post' => $post]);
    }

    /**
     * @param mixed $raw
     * @return list<string>
     */
    private function sanitizeImages(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $images = [];
        foreach ($raw as $url) {
            $url = trim((string) $url);
            if ($url === '' || mb_strlen($url) > self::MAX_IMAGE_LENGTH) {
                continue;
            }
            $images[] = $url;
            if (count($images) >= self::MAX_IMAGES) {
                break;
            }
        }

        return $images;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{title: string, author: string, price: int, image: string}
     */
    private function sanitizeBook(array $payload): array
    {
        $title = trim((string) ($payload['book_title'] ?? ''));
        if ($title === '') {
            return ['title' => '', 'author' => '', 'price' => 0, 'image' => ''];
        }

        $image = trim((string) ($payload['book_image'] ?? ''));
        if ($image !== '' && mb_strlen($image) > self::MAX_IMAGE_LENGTH) {
            $image = '';
        }

        return [
            'title' => mb_substr($title, 0, 255),
            'author' => mb_substr(trim((string) ($payload['book_author'] ?? '')), 0, 255),
            'price' => max(0, (int) ($payload['book_price'] ?? 0)),
            'image' => $image,
        ];
    }
}