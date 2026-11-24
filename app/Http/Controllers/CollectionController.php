<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\BookshelfDataProvider;
use App\Services\Frontend\CollectionDataProvider;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public collections page — /collections.
 *
 * A reader has many collections but always exactly one protected default
 * ("Yêu thích") that can neither be renamed nor deleted — see
 * CollectionDataProvider. Collections hold the reader's own shelf books, so
 * the add-list and the item titles both come from BookshelfDataProvider.
 *
 * Mutations are plain form POSTs that redirect back with a ?flash= message
 * (the CSP forbids inline scripts, so no JS confirm/prompt here).
 */
class CollectionController
{
    /** Shelf books the page offers as "add to collection" choices. */
    private const SHELF_LIMIT = 200;

    public function __construct(
        private readonly BookowlView $view,
        private readonly CollectionDataProvider $collections,
        private readonly BookshelfDataProvider $shelf,
        private readonly FeedDataProvider $data,
    ) {}

    public function index(Request $request): Response
    {
        $home = $this->data->home();
        $userId = $this->resolveUserId($request);
        $loggedIn = $userId !== '';

        $collections = $loggedIn ? $this->collections->list($userId) : [];
        $requested = (int) $request->query('collection', 0);
        $selected = $this->select($collections, $requested);

        $items = [];
        $available = [];

        if ($loggedIn) {
            $shelfBooks = $this->shelf->owned($userId, self::SHELF_LIMIT);
            $byKey = [];
            foreach ($shelfBooks as $book) {
                $byKey[(string) ($book['key'] ?? '')] = $book;
            }

            if ($selected !== null) {
                $collected = $this->collections->items($userId, (int) $selected['id']);

                foreach ($collected as $item) {
                    $book = $byKey[$item['key']] ?? null;
                    $items[] = [
                        'key' => $item['key'],
                        'title' => $book !== null ? (string) ($book['title'] ?? '') : '',
                        'author' => $book !== null ? (string) ($book['author'] ?? '') : '',
                        'cover' => $book !== null ? (string) ($book['cover'] ?? '') : '',
                        'missing' => $book === null,
                    ];
                }

                $used = array_column($items, 'key');
                foreach ($shelfBooks as $book) {
                    $key = (string) ($book['key'] ?? '');
                    if ($key === '' || in_array($key, $used, true)) {
                        continue;
                    }

                    $available[] = [
                        'key' => $key,
                        'title' => (string) ($book['title'] ?? ''),
                        'author' => (string) ($book['author'] ?? ''),
                    ];
                }
            }
        }

        $content = $this->view->render('pages/collections', [
            'home' => $home,
            'collections' => $collections,
            'selected' => $selected,
            'items' => $items,
            'available' => $available,
            'flash' => mb_substr((string) $request->query('flash', ''), 0, 160),
            'flashTone' => (string) $request->query('tone', 'ok') === 'error' ? 'error' : 'ok',
            'loggedIn' => $loggedIn,
            'maxNameLength' => CollectionDataProvider::MAX_NAME_LENGTH,
            'defaultName' => CollectionDataProvider::DEFAULT_NAME,
        ]);

        $html = $this->view->render('layout', [
            'title' => 'Bộ sưu tập - BookOwl',
            'description' => 'Quản lý các bộ sưu tập sách của bạn trên BookOwl.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }

    /** POST /collections/create */
    public function create(Request $request): Response
    {
        $userId = $this->resolveUserId($request);
        $result = $this->collections->create($userId, (string) $request->post('name', ''));

        if (!$result['ok']) {
            return $this->back($this->selectedId($request), $result['error'], 'error');
        }

        $target = (int) ($result['id'] ?? 0);

        return $this->back($target, 'Đã tạo bộ sưu tập mới.');
    }

    /** POST /collections/rename */
    public function rename(Request $request): Response
    {
        $result = $this->collections->rename(
            $this->resolveUserId($request),
            (int) $request->post('collection', 0),
            (string) $request->post('name', ''),
        );

        return $result['ok']
            ? $this->back($this->selectedId($request), 'Đã đổi tên bộ sưu tập.')
            : $this->back($this->selectedId($request), $result['error'], 'error');
    }

    /** POST /collections/delete */
    public function delete(Request $request): Response
    {
        $collectionId = (int) $request->post('collection', 0);
        $redirectTo = $this->selectedId($request);

        $result = $this->collections->delete($this->resolveUserId($request), $collectionId);

        if (!$result['ok']) {
            return $this->back($redirectTo, $result['error'], 'error');
        }

        // The deleted collection can no longer be selected — fall back to the
        // reader's default one.
        return $this->back($redirectTo === $collectionId ? 0 : $redirectTo, 'Đã xoá bộ sưu tập.');
    }

    /** POST /collections/item/add */
    public function addItem(Request $request): Response
    {
        $userId = $this->resolveUserId($request);
        $collectionId = (int) $request->post('collection', 0);
        $bookKey = trim((string) $request->post('book_key', ''));

        if ($bookKey === '' || !$this->shelfOwns($userId, $bookKey)) {
            return $this->back($collectionId, 'Chỉ có thể thêm sách đang có trong tủ sách của bạn.', 'error');
        }

        $result = $this->collections->addItem($userId, $collectionId, $bookKey);

        return $result['ok']
            ? $this->back($collectionId, 'Đã thêm sách vào bộ sưu tập.')
            : $this->back($collectionId, $result['error'], 'error');
    }

    /** POST /collections/item/remove */
    public function removeItem(Request $request): Response
    {
        $collectionId = (int) $request->post('collection', 0);
        $result = $this->collections->removeItem(
            $this->resolveUserId($request),
            $collectionId,
            (string) $request->post('book_key', ''),
        );

        return $result['ok']
            ? $this->back($collectionId, 'Đã bỏ sách khỏi bộ sưu tập.')
            : $this->back($collectionId, $result['error'], 'error');
    }

    /**
     * The collection to render: the requested one when it belongs to the
     * reader, otherwise their default "Yêu thích".
     *
     * @param list<array{id: int, name: string, isDefault: bool, itemCount: int}> $collections
     * @return array{id: int, name: string, isDefault: bool, itemCount: int}|null
     */
    private function select(array $collections, int $requested): ?array
    {
        foreach ($collections as $collection) {
            if ((int) $collection['id'] === $requested) {
                return $collection;
            }
        }

        foreach ($collections as $collection) {
            if ($collection['isDefault']) {
                return $collection;
            }
        }

        return $collections[0] ?? null;
    }

    /** Whether the reader owns the book (only shelf books can be collected). */
    private function shelfOwns(string $userId, string $bookKey): bool
    {
        if ($userId === '' || $bookKey === '') {
            return false;
        }

        foreach ($this->shelf->owned($userId, self::SHELF_LIMIT) as $book) {
            if ((string) ($book['key'] ?? '') === $bookKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * Collection to return to after a mutation: the `redirect` field when the
     * form posted one (0 = let the page pick the default), otherwise the
     * edited collection itself.
     */
    private function selectedId(Request $request): int
    {
        $redirect = $request->post('redirect');

        if ($redirect !== null) {
            return max(0, (int) $redirect);
        }

        return max(0, (int) $request->post('collection', 0));
    }

    /** Redirect back to the collection list, preserving the flash message. */
    private function back(int $collectionId, string $flash, string $tone = 'ok'): Response
    {
        $query = http_build_query([
            'collection' => $collectionId > 0 ? $collectionId : null,
            'flash' => $flash,
            'tone' => $tone,
        ]);

        return Response::redirect('/collections?' . $query);
    }

    /**
     * The signed-in reader's id — same resolution as /bookshelf: the auth
     * context first, then the auth cookie for requests the middleware
     * pipeline skipped. '' when signed out.
     */
    private function resolveUserId(Request $request): string
    {
        $user = function_exists('auth_user') ? auth_user() : null;
        $userId = is_array($user) ? trim((string) ($user['user_id'] ?? '')) : '';
        if ($userId === '') {
            $tokenId = $request->cookie('token');
            if (is_string($tokenId) && $tokenId !== '') {
                $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                if ($tokenStorage instanceof \Witals\Framework\Contracts\Auth\TokenStorageInterface) {
                    $token = $tokenStorage->load($tokenId);
                    if ($token !== null && is_array($payload = $token->getPayload())) {
                        $userId = trim((string) ($payload['user_id'] ?? ''));
                    }
                }
            }
        }

        return $userId;
    }
}