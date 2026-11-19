<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookDataProvider;
use App\Services\Frontend\BookowlView;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public book (product master) detail page — /books/{slug}.
 *
 * Shows one title with all of its editions/variants plus SEO tags
 * (canonical, Open Graph, Book JSON-LD).
 */
class BookController
{
    public function __construct(
        private readonly BookowlView $view,
        private readonly BookDataProvider $books,
        private readonly FeedDataProvider $data,
    ) {}

    public function show(Request $request, string $slug): Response
    {
        // Paths arrive percent-encoded; decode so legacy diacritic URLs still
        // resolve (the provider retries with the normalized ASCII slug).
        $slug = rawurldecode($slug);

        $book = $this->books->findBySlug($slug);
        $home = $this->data->home();

        if ($book === null) {
            return $this->notFound($home);
        }

        // Canonical slugs are ASCII — one permanent redirect instead of two
        // URLs for the same book.
        if ($book['slug'] !== $slug) {
            return Response::redirect('/books/' . $book['slug'], 301);
        }

        $title = $book['metaTitle'] !== ''
            ? $book['metaTitle']
            : $book['title'] . ($book['publicationYear'] !== null ? ' (' . $book['publicationYear'] . ')' : '') . ' - BookOwl';
        $description = $book['metaDescription'] !== ''
            ? $book['metaDescription']
            : $this->excerpt($book);
        $canonical = $this->canonical($request, '/books/' . $book['slug']);

        $content = $this->view->render('pages/book', [
            'book' => $book,
            'home' => $home,
        ]);

        $html = $this->view->render('layout', [
            'title' => $title,
            'description' => $description,
            'content' => $content,
            'canonical' => $canonical,
            'ogImage' => $book['cover'],
            'ogType' => 'book',
            'jsonLd' => $this->jsonLd($book, $canonical),
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }

    /**
     * @param array<string, mixed> $home
     */
    private function notFound(array $home): Response
    {
        $content = $this->view->render('pages/404', [
            'home' => $home,
        ]);
        $html = $this->view->render('layout', [
            'title' => 'Không tìm thấy sách - BookOwl',
            'description' => 'Quyển sách bạn tìm không tồn tại hoặc đã được gỡ xuống.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html, 404);
    }

    /**
     * @param array<string, mixed> $book
     */
    private function excerpt(array $book): string
    {
        $description = trim(strip_tags((string) $book['description']));
        if ($description !== '') {
            $description = (string) preg_replace('/\s+/u', ' ', $description);
            if (mb_strlen($description) > 155) {
                return mb_substr($description, 0, 152) . '…';
            }

            return $description;
        }

        $authors = $book['authors'];
        $author = is_array($authors) && $authors !== [] ? implode(', ', array_map('strval', $authors)) : 'đa dạng tác giả';

        return sprintf(
            '%s — %s. Xem thông tin các phiên bản, giá bán và nhà cung cấp tại BookOwl.',
            $book['title'],
            $author,
        );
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

    /**
     * Schema.org Book markup (with an Offer built from the cheapest variant).
     *
     * @param array<string, mixed> $book
     */
    private function jsonLd(array $book, string $canonical): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Book',
            'name' => $book['title'],
            'url' => $canonical,
            'image' => $book['cover'],
        ];

        if ($book['subtitle'] !== '') {
            $data['alternateName'] = $book['subtitle'];
        }

        $authors = $book['authors'];
        if (is_array($authors) && $authors !== []) {
            $data['author'] = array_map(
                static fn ($name): array => ['@type' => 'Person', 'name' => (string) $name],
                array_values($authors),
            );
        }

        if ($book['isbn13'] !== '') {
            $data['isbn'] = $book['isbn13'];
        }

        if ($book['publisher'] !== '') {
            $data['publisher'] = ['@type' => 'Organization', 'name' => $book['publisher']];
        }

        if ($book['publicationYear'] !== null) {
            $data['datePublished'] = (string) $book['publicationYear'];
        }

        $description = trim(strip_tags((string) $book['description']));
        if ($description !== '') {
            $data['description'] = $description;
        }

        $price = (int) $book['price'];
        if ($price > 0) {
            $data['offers'] = [
                '@type' => 'Offer',
                'price' => $price,
                'priceCurrency' => 'VND',
                'availability' => 'https://schema.org/InStock',
                'url' => $canonical,
            ];
        }

        $encoded = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP,
        );

        return $encoded === false ? '' : $encoded;
    }
}
