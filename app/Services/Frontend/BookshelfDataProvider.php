<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use Cycle\Database\DatabaseInterface;

/**
 * Read model for the public bookshelf page (/bookshelf).
 *
 * The shelf itself is derived from the reader's purchased order items
 * (bow_orders) and falls back to a demo shelf while the table is empty —
 * the same DB-then-demo convention as OrderDataProvider. Per-book state
 * (rating + pass status) lives in bow_user_books and is merged over the
 * shelf, so ratings and pass actions survive even while the shelf is
 * still demo data.
 */
final class BookshelfDataProvider
{
    /** Books per page. */
    private const PAGE_SIZE = 12;

    /** Cap on the recent orders scanned for purchased items. */
    private const RECENT_LIMIT = 500;

    /** Valid ?filter= values. */
    private const FILTERS = ['all', 'unrated', 'listed', 'sold'];

    /** Allowed pass statuses written by setPass(). */
    private const STATUSES = ['owned', 'listed', 'sold'];

    public function __construct(
        private readonly ?DatabaseInterface $db,
    ) {}

    /**
     * Shelf for the page: merged state, summary, filter, pagination.
     *
     * @return array{
     *     books: list<array<string, mixed>>,
     *     summary: array{total: int, unrated: int, listed: int, sold: int},
     *     filter: string, page: int, pages: int, total: int, isDemo: bool
     * }
     */
    public function list(string $filter = 'all', int $page = 1): array
    {
        if (!in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        $purchased = $this->shelfFromOrders();
        $isDemo = $purchased === [];
        $books = $isDemo ? $this->demoShelf() : $purchased;

        // Overlay persisted rating/pass state (bow_user_books) — the shelf
        // source and the state table are independent, so demo books can be
        // rated too and the state survives a later switch to real orders.
        $state = $this->fetchState();
        foreach ($books as &$book) {
            $row = $state[(string) ($book['key'] ?? '')] ?? null;
            if ($row !== null) {
                $book['rating'] = (int) $row['rating'];
                $book['status'] = (string) $row['status'];
            }
        }
        unset($book);

        $summary = ['total' => count($books), 'unrated' => 0, 'listed' => 0, 'sold' => 0];
        foreach ($books as $book) {
            if ((int) $book['rating'] === 0) {
                $summary['unrated']++;
            }
            if ($book['status'] === 'listed') {
                $summary['listed']++;
            }
            if ($book['status'] === 'sold') {
                $summary['sold']++;
            }
        }

        $filtered = $filter === 'all'
            ? $books
            : array_values(array_filter(
                $books,
                static function (array $book) use ($filter): bool {
                    if ($filter === 'unrated') {
                        return (int) $book['rating'] === 0;
                    }

                    return $book['status'] === $filter;
                },
            ));

        $pages = max(1, (int) ceil(count($filtered) / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);

        return [
            'books' => array_slice($filtered, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE),
            'summary' => $summary,
            'filter' => $filter,
            'page' => $page,
            'pages' => $pages,
            'total' => count($filtered),
            'isDemo' => $isDemo,
        ];
    }

    /**
     * Persist a 1-5 star rating for one shelf book (upsert).
     *
     * Returns false when there is no database/user to store it against —
     * the caller surfaces that as an error flash instead of a fake success.
     */
    public function rate(string $bookKey, int $rating): bool
    {
        if ($bookKey === '') {
            return false;
        }

        $rating = max(1, min(5, $rating));

        return $this->upsertState($bookKey, ['rating' => $rating]);
    }

    /**
     * Move a shelf book between pass states: owned → listed → sold
     * (and back via "hoàn tác").
     */
    public function setPass(string $bookKey, string $status): bool
    {
        if ($bookKey === '' || !in_array($status, self::STATUSES, true)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $patch = ['status' => $status];
        if ($status === 'listed') {
            $patch['listed_at'] = $now;
            $patch['sold_at'] = null;
        } elseif ($status === 'sold') {
            $patch['sold_at'] = $now;
        } else {
            $patch['listed_at'] = null;
            $patch['sold_at'] = null;
        }

        return $this->upsertState($bookKey, $patch);
    }

    /**
     * Insert or update the (user, book) state row.
     *
     * @param array<string, mixed> $patch
     */
    private function upsertState(string $bookKey, array $patch): bool
    {
        $userId = $this->currentUserId();
        if ($userId === '' || $this->db === null) {
            return false;
        }

        $table = $this->prefix() . 'user_books';
        if (!$this->db->hasTable($table)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        try {
            $existing = $this->db->select('id')
                ->from($table)
                ->where('user_id', $userId)
                ->where('book_key', $bookKey)
                ->run()
                ->fetch();

            if (is_array($existing) && $existing !== []) {
                // Cycle's UpdateQuery::set() takes (column, value) per column —
                // passing the whole patch array throws a TypeError.
                $update = $this->db->update($table);
                foreach ($patch as $column => $value) {
                    $update->set((string) $column, $value);
                }
                $update->set('updated_at', $now)
                    ->where('id', (int) $existing['id'])
                    ->run();

                return true;
            }

            $this->db->insert($table)->values(array_merge([
                'user_id' => $userId,
                'book_key' => $bookKey,
                'rating' => 0,
                'status' => 'owned',
                'created_at' => $now,
                'updated_at' => $now,
            ], $patch))->run();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Purchased books derived from recent orders, deduped by title key.
     * Empty when bow_orders is missing or has no non-cancelled orders.
     *
     * @return list<array<string, mixed>>
     */
    private function shelfFromOrders(): array
    {
        if ($this->db === null) {
            return [];
        }

        $table = $this->prefix() . 'orders';
        if (!$this->db->hasTable($table)) {
            return [];
        }

        try {
            $rows = $this->db->select('items', 'status')
                ->from($table)
                ->orderBy('id', 'DESC')
                ->limit(self::RECENT_LIMIT)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $books = [];
        foreach ($rows as $row) {
            if (strtolower((string) ($row['status'] ?? '')) === 'cancelled') {
                continue;
            }

            foreach ($this->decodeItems((string) ($row['items'] ?? '')) as $item) {
                $key = $this->keyOf($item['name']);
                if ($key === '' || isset($books[$key])) {
                    continue;
                }

                $books[$key] = [
                    'key' => $key,
                    'title' => $item['name'],
                    'author' => '',
                    'price' => $item['price'],
                    'cover' => $item['cover'],
                    'rating' => 0,
                    'status' => 'owned',
                ];
            }
        }

        return array_values($books);
    }

    /**
     * Persisted per-book state for the current reader.
     *
     * @return array<string, array{rating: int, status: string}>
     */
    private function fetchState(): array
    {
        $userId = $this->currentUserId();
        if ($userId === '' || $this->db === null) {
            return [];
        }

        $table = $this->prefix() . 'user_books';
        if (!$this->db->hasTable($table)) {
            return [];
        }

        try {
            $rows = $this->db->select('book_key', 'rating', 'status')
                ->from($table)
                ->where('user_id', $userId)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $state = [];
        foreach ($rows as $row) {
            $key = (string) ($row['book_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $status = (string) ($row['status'] ?? '');
            $state[$key] = [
                'rating' => (int) ($row['rating'] ?? 0),
                'status' => in_array($status, self::STATUSES, true) ? $status : 'owned',
            ];
        }

        return $state;
    }

    /**
     * The reader we attribute shelf actions to. The public frontend has no
     * session yet, so — same as FeedDataProvider::queryCurrentUser — we use
     * the latest active user row.
     */
    private function currentUserId(): string
    {
        if ($this->db === null) {
            return '';
        }

        try {
            $table = $this->prefix() . 'users';
            if (!$this->db->hasTable($table)) {
                return '';
            }

            $row = $this->db->select('id')
                ->from($table)
                ->where('status', 'active')
                ->orderBy('created_at', 'DESC')
                ->limit(1)
                ->run()
                ->fetch();

            return is_array($row) && $row !== [] ? (string) ($row['id'] ?? '') : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Decode a bow_orders.items JSON blob into displayable lines.
     *
     * @return list<array{name: string, price: int, cover: string}>
     */
    private function decodeItems(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $name = (string) ($entry['name'] ?? $entry['title'] ?? $entry['product_name'] ?? '');
            if ($name === '') {
                continue;
            }

            $items[] = [
                'name' => $name,
                'price' => (int) ($entry['price'] ?? $entry['unit_price'] ?? 0),
                'cover' => (string) ($entry['cover'] ?? $entry['image'] ?? ''),
            ];
        }

        return $items;
    }

    /**
     * Stable shelf key for a title: lowercase, letters/numbers kept
     * (including Vietnamese diacritics), everything else collapsed to "-".
     */
    private function keyOf(string $title): string
    {
        $key = mb_strtolower(trim($title));
        $key = (string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $key);

        return trim($key, '-');
    }

    /**
     * Demo shelf used while bow_orders is empty (see demoOrders pattern).
     * Every filter bucket is populated so the tabs are never empty.
     *
     * @return list<array<string, mixed>>
     */
    private function demoShelf(): array
    {
        $coverA = 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400';
        $coverB = 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400';
        $coverC = 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?auto=format&fit=crop&q=80&w=400';

        $entries = [
            ['Nhà giả kim', 'Paulo Coelho', 129000, $coverB, 5, 'owned'],
            ['Dế mèn phiêu lưu ký', 'Tô Hoài', 89000, $coverA, 4, 'owned'],
            ['Mắt biếc', 'Nguyễn Nhật Ánh', 135000, $coverC, 5, 'owned'],
            ['Tuổi thơ dữ dội', 'Phùng Quán', 116000, '', 4, 'owned'],
            ['Atomic Habits', 'James Clear', 199000, $coverB, 5, 'sold'],
            ['Đắc nhân tâm', 'Dale Carnegie', 134000, '', 0, 'owned'],
            ['Sapiens: Lược sử loài người', 'Yuval Noah Harari', 245000, $coverA, 0, 'owned'],
            ['Đi tìm lẽ sống', 'Viktor E. Frankl', 129000, $coverC, 0, 'owned'],
            ['Muôn kiếp nhân sinh', 'Nguyễn Phong', 186000, '', 0, 'owned'],
            ['Cây cam ngọt của tôi', 'José Mauro de Vasconcelos', 108000, $coverA, 0, 'listed'],
            ['Chiến tranh tiền tệ', 'Song Hongbing', 165000, $coverB, 0, 'listed'],
            ['Bố già', 'Mario Puzo', 179000, $coverC, 4, 'sold'],
            ['Điều kỳ diệu của thói quen', 'Charles Duhigg', 112000, '', 0, 'owned'],
            ['Tôi thấy hoa vàng trên cỏ xanh', 'Nguyễn Nhật Ánh', 126000, $coverA, 0, 'owned'],
            ['Homo Deus: Lược sử tương lai', 'Yuval Noah Harari', 229000, $coverB, 0, 'owned'],
        ];

        $shelf = [];
        foreach ($entries as [$title, $author, $price, $cover, $rating, $status]) {
            $key = $this->keyOf($title);
            if ($key === '') {
                continue;
            }

            $shelf[$key] = [
                'key' => $key,
                'title' => $title,
                'author' => $author,
                'price' => $price,
                'cover' => $cover,
                'rating' => $rating,
                'status' => $status,
            ];
        }

        return array_values($shelf);
    }

    private function prefix(): string
    {
        return (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
    }
}
