<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Services\BookKey;
use App\Services\BookTokenService;
use App\Support\Slug;
use Cycle\Database\DatabaseInterface;

/**
 * Read model for the public bookshelf page (/bookshelf).
 *
 * The shelf is derived ONLY from successfully purchased orders
 * (bow_orders with status confirmed → delivered — see BookKey::SUCCESS_STATUSES);
 * there is no demo fallback, so an empty orders table means an empty shelf.
 *
 * Per-book state (rating + pass status + desired price) lives in
 * bow_user_books and is merged over the shelf, and each book's permanent
 * ownership token (bow_book_tokens, minted by the book-tokens daemon) is
 * merged alongside — only tokenized books may be passed (resold).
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

    /** Upper bound for a desired pass price (VNĐ), mirrors the HTML input. */
    public const MAX_PASS_PRICE = 999999999;

    public function __construct(
        private readonly ?DatabaseInterface $db,
        private readonly ?BookTokenService $tokens = null,
    ) {}

    /**
     * Shelf for the page: merged state, summary, filter, pagination.
     *
     * The shelf is per-reader — $userId is the signed-in account (null or
     * '' yields an empty shelf; there is no demo fallback).
     *
     * @return array{
     *     books: list<array<string, mixed>>,
     *     summary: array{total: int, unrated: int, listed: int, sold: int},
     *     filter: string, page: int, pages: int, total: int
     * }
     */
    public function list(string $filter = 'all', int $page = 1, ?string $userId = null): array
    {
        if (!in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        $signedIn = $userId !== null && $userId !== '';
        $books = $signedIn ? $this->shelfFromOrders($userId) : [];

        // Overlay persisted rating/pass/price state (bow_user_books) and the
        // book's ownership token (bow_book_tokens) — the shelf source and the
        // state/token tables are independent, so state survives order changes.
        $state = $signedIn ? $this->fetchState($userId) : [];
        $tokenRows = $this->tokens?->fetchAll() ?? [];
        foreach ($books as &$book) {
            $key = (string) ($book['key'] ?? '');
            $row = $state[$key] ?? null;
            if ($row !== null) {
                $book['rating'] = (int) $row['rating'];
                $book['status'] = (string) $row['status'];
                $book['passPrice'] = (int) $row['passPrice'];
            }
            $token = $tokenRows[$key] ?? null;
            $book['token'] = $token['token'] ?? '';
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
        ];
    }

    /**
     * Every book on the reader's shelf, unpaginated (bounded by $limit).
     *
     * Collections need the reader's FULL shelf to offer "add to collection"
     * choices and to resolve the titles/covers of collected books — list()
     * only returns one page.
     *
     * @return list<array<string, mixed>>
     */
    public function owned(?string $userId, int $limit = 200): array
    {
        if ($userId === null || $userId === '') {
            return [];
        }

        $books = $this->shelfFromOrders($userId);
        $state = $this->fetchState($userId);

        foreach ($books as &$book) {
            $row = $state[(string) ($book['key'] ?? '')] ?? null;
            if ($row !== null) {
                $book['rating'] = $row['rating'];
                $book['status'] = $row['status'];
                $book['passPrice'] = $row['passPrice'];
            }
        }
        unset($book);

        return array_slice($books, 0, max(1, $limit));
    }

    /**
     * Persist a 1-5 star rating for one shelf book (upsert).
     *
     * Returns false when there is no database/user to store it against —
     * the caller surfaces that as an error flash instead of a fake success.
     */
    public function rate(string $bookKey, int $rating, ?string $userId = null): bool
    {
        if ($bookKey === '') {
            return false;
        }

        $rating = max(1, min(5, $rating));

        return $this->upsertState($bookKey, ['rating' => $rating], $userId);
    }

    /**
     * Random, de-duplicated feed of books currently listed for pass
     * (status=listed) across ALL readers — the public resell showcase used
     * by GET /feed/passing and the home "Sách bán lại" block, so it needs
     * no user context.
     *
     * @return list<array<string, mixed>>
     */
    public function passingFeed(int $limit = 20): array
    {
        if ($this->db === null) {
            return [];
        }

        $table = $this->prefix() . 'user_books';
        if (!$this->db->hasTable($table)) {
            return [];
        }

        try {
            $rows = $this->db->select('book_key', 'pass_price')
                ->from($table)
                ->where('status', 'listed')
                ->orderBy('updated_at', 'DESC')
                ->limit(1000)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $prices = [];
        foreach ($rows as $row) {
            $key = (string) ($row['book_key'] ?? '');
            if ($key === '') {
                continue;
            }
            $prices[$key] = (int) ($row['pass_price'] ?? 0);
        }

        $keys = array_keys($prices);
        shuffle($keys);
        $keys = array_slice($keys, 0, max(1, $limit));

        $byKey = [];
        foreach ($this->shelfFromOrders() as $book) {
            $byKey[(string) $book['key']] = $book;
        }

        $tokenRows = $this->tokens?->fetchAll() ?? [];

        $feed = [];
        foreach ($keys as $key) {
            $book = $byKey[$key] ?? [
                'key' => $key,
                'title' => $key,
                'author' => '',
                'price' => 0,
                'cover' => '',
                'rating' => 0,
                'status' => 'owned',
                'passPrice' => 0,
                'token' => '',
            ];
            $token = $tokenRows[$key] ?? null;
            $book['status'] = 'listed';
            $book['passPrice'] = $prices[$key];
            $book['token'] = $token['token'] ?? '';
            $book['condition'] = 'used';
            $book['isResale'] = true;
            $master = $this->findMasterByBookKey($key);
            $book['slug'] = $master !== null
                ? (string) ($master['slug'] ?? '')
                : Slug::make((string) ($book['title'] ?? $key));
            $feed[] = $book;
        }

        return $feed;
    }

    /**
     * Move a shelf book between pass states: owned → listed → sold
     * (and back via "hoàn tác"), recording the desired price on listing.
     *
     * Listing requires a permanent ownership token (only tokenized books
     * may be resold) and stores $price as the desired pass price; marking
     * sold hands the token off (owner → 0) until the next successful order
     * claims it, and restoring ownership gives the token back to the reader.
     *
     * A negative or oversized price is rejected (returns false).
     */
    public function setPass(string $bookKey, string $status, int $price = 0, ?string $userId = null): bool
    {
        if ($bookKey === '' || !in_array($status, self::STATUSES, true)) {
            return false;
        }

        // A pass action belongs to a signed-in reader — without one there
        // is no shelf row to move and no token to hand back.
        if ($userId === null || $userId === '') {
            return false;
        }

        if ($status === 'listed') {
            if ($price < 0 || $price > self::MAX_PASS_PRICE || !$this->hasToken($bookKey)) {
                return false;
            }
        }

        $now = date('Y-m-d H:i:s');
        $patch = ['status' => $status];
        if ($status === 'listed') {
            $patch['listed_at'] = $now;
            $patch['sold_at'] = null;
            $patch['pass_price'] = $price;
        } elseif ($status === 'sold') {
            $patch['sold_at'] = $now;
        } else {
            $patch['listed_at'] = null;
            $patch['sold_at'] = null;
        }

        if (!$this->upsertState($bookKey, $patch, $userId)) {
            return false;
        }

        // Token circulation: sold → the book leaves this owner (waits for the
        // buyer of the next successful order); owned → ownership comes back.
        if ($this->tokens !== null) {
            try {
                if ($status === 'sold') {
                    $this->tokens->release($bookKey);
                } elseif ($status === 'owned') {
                    $this->tokens->claimBack($bookKey, (int) $userId);
                }
            } catch (\Throwable) {
                // Shelf mutation already succeeded — token side-effects are
                // best-effort and will reconcile on the next daemon pass.
            }
        }

        if ($status === 'listed') {
            $this->linkVariation($bookKey, $price);
        }

        return true;
    }

    /**
     * Whether the book has its permanent ownership token (pass gate).
     */
    public function hasToken(string $bookKey): bool
    {
        if ($bookKey === '' || $this->tokens === null) {
            return false;
        }

        return $this->tokens->hasToken($bookKey);
    }

    /**
     * Create or update a product variation for a listed (resold) book,
     * linked to its master product by token. If no master product can be
     * found, the book stays unlinked and the dashboard should report it.
     */
    private function linkVariation(string $bookKey, int $price): void
    {
        if ($bookKey === '' || $this->db === null || $this->tokens === null) {
            return;
        }

        $tokenRows = $this->tokens->fetchAll();
        $token = (string) ($tokenRows[$bookKey]['token'] ?? '');
        if ($token === '') {
            return;
        }

        $master = $this->findMasterByBookKey($bookKey);
        if ($master === null) {
            return;
        }

        $variants = $this->prefix() . 'product_variants';
        if (!$this->db->hasTable($variants)) {
            $variants = $this->prefix() . 'product_master_variations';
            if (!$this->db->hasTable($variants)) {
                return;
            }
        }

        $now = time();
        try {
            $existing = $this->db->select('id')
                ->from($variants)
                ->where('external_id', $token)
                ->run()
                ->fetch();

            $values = [
                'business_id' => (string) ($master['business_id'] ?? ''),
                'external_id' => $token,
                'master_id' => (int) ($master['id'] ?? 0),
                'sku' => $token,
                'edition' => 1,
                'edition_name' => 'Bản pass lại',
                'price' => $price,
                'stock' => 1,
                'status' => 'active',
                'is_default' => 0,
                'item_condition' => 'used',
                'updated_at' => $now,
            ];

            if (is_array($existing) && $existing !== []) {
                $update = $this->db->update($variants);
                foreach ($values as $column => $value) {
                    if ($column !== 'external_id') {
                        $update->set((string) $column, $value);
                    }
                }
                $update->where('id', (int) $existing['id'])->run();
            } else {
                $this->db->insert($variants)->values(array_merge($values, [
                    'created_at' => $now,
                ]))->run();
            }
        } catch (\Throwable) {
            // Linking is best-effort — unlinked books surface in the dashboard.
        }
    }

    /**
     * Find the master product for a book key by slug or title.
     *
     * @return array<string, mixed>|null
     */
    private function findMasterByBookKey(string $bookKey): ?array
    {
        if ($bookKey === '' || $this->db === null) {
            return null;
        }

        $table = $this->prefix() . 'product_masters';
        if (!$this->db->hasTable($table)) {
            return null;
        }

        $candidates = array_unique([
            $bookKey,
            Slug::make($bookKey),
            str_replace('-', ' ', $bookKey),
        ]);

        foreach ($candidates as $candidate) {
            try {
                $row = $this->db->select('*')
                    ->from($table)
                    ->where('slug', $candidate)
                    ->limit(1)
                    ->run()
                    ->fetch();

                if (is_array($row) && $row !== []) {
                    return $row;
                }

                $row = $this->db->select('*')
                    ->from($table)
                    ->where('title', $candidate)
                    ->limit(1)
                    ->run()
                    ->fetch();

                if (is_array($row) && $row !== []) {
                    return $row;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * Listed books that have no linked master product/variation — the
     * dashboard should surface these as data-linking issues.
     *
     * $userId filters to one reader; null checks EVERY reader (the admin
     * data-link overview needs the full list).
     *
     * @return list<array{book_key: string, pass_price: int, reason: string}>
     */
    public function unlinkedListedBooks(?int $userId = null): array
    {
        if ($this->db === null) {
            return [];
        }

        $table = $this->prefix() . 'user_books';
        if (!$this->db->hasTable($table)) {
            return [];
        }

        try {
            $query = $this->db->select('book_key', 'pass_price')
                ->from($table)
                ->where('status', 'listed');
            if ($userId !== null && $userId > 0) {
                $query->where('user_id', $userId);
            }
            $rows = $query->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $issues = [];
        foreach ($rows as $row) {
            $key = (string) ($row['book_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $master = $this->findMasterByBookKey($key);
            if ($master !== null) {
                continue;
            }

            $issues[] = [
                'book_key' => $key,
                'pass_price' => (int) ($row['pass_price'] ?? 0),
                'reason' => 'Không tìm thấy master product tương ứng',
            ];
        }

        return $issues;
    }

    /**
     * Insert or update the (user, book) state row.
     *
     * @param array<string, mixed> $patch
     */
    private function upsertState(string $bookKey, array $patch, ?string $userId): bool
    {
        if ($userId === null || $userId === '' || $this->db === null) {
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
     * Only successfully purchased orders (confirmed → delivered) count;
     * empty when bow_orders is missing or has no successful orders.
     *
     * $userId scopes the shelf to ONE reader's purchases — their orders
     * match by customer_id, or customer_mobile when the account has a
     * phone (the same rule /orders uses). null = no scoping, used by the
     * public pass feed for title/cover enrichment; '' (signed out) yields
     * no books.
     *
     * @return list<array<string, mixed>>
     */
    private function shelfFromOrders(?string $userId = null): array
    {
        if ($this->db === null || $userId === '') {
            return [];
        }

        $table = $this->prefix() . 'orders';
        if (!$this->db->hasTable($table)) {
            return [];
        }

        // Resolve the phone BEFORE building the orders query: it runs its
        // own from() and must not sit between this query's from() and its
        // fetchAll() (same ordering OrderDataProvider::fetchOrders uses).
        $phone = $userId !== null ? $this->userPhone($userId) : '';

        try {
            $query = $this->db->select('items', 'status')->from($table);
            if ($userId !== null) {
                $query->where(function ($q) use ($userId, $phone): void {
                    $q->where('customer_id', $userId);
                    if ($phone !== '') {
                        $q->orWhere('customer_mobile', $phone);
                    }
                });
            }
            $rows = $query
                ->orderBy('id', 'DESC')
                ->limit(self::RECENT_LIMIT)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $books = [];
        foreach ($rows as $row) {
            if (!BookKey::isSuccessful((string) ($row['status'] ?? ''))) {
                continue;
            }

            foreach (BookKey::decodeItems((string) ($row['items'] ?? '')) as $item) {
                $key = BookKey::of($item['name']);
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
                    'passPrice' => 0,
                    'token' => '',
                ];
            }
        }

        return array_values($books);
    }

    /**
     * Persisted per-book state for the signed-in reader.
     *
     * @return array<string, array{rating: int, status: string, passPrice: int}>
     */
    private function fetchState(?string $userId): array
    {
        if ($userId === null || $userId === '' || $this->db === null) {
            return [];
        }

        $table = $this->prefix() . 'user_books';
        if (!$this->db->hasTable($table)) {
            return [];
        }

        try {
            $rows = $this->db->select('book_key', 'rating', 'status', 'pass_price')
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
                'passPrice' => max(0, (int) ($row['pass_price'] ?? 0)),
            ];
        }

        return $state;
    }

    /**
     * The reader's phone, for matching orders that carry customer_mobile
     * instead of customer_id (same rule as OrderDataProvider::fetchOrders).
     * Empty when the account has no phone or the users table is missing.
     */
    private function userPhone(string $userId): string
    {
        if ($this->db === null || $userId === '') {
            return '';
        }

        $table = $this->prefix() . 'users';
        if (!$this->db->hasTable($table)) {
            return '';
        }

        try {
            $row = $this->db->select('phone')
                ->from($table)
                ->where('id', $userId)
                ->run()
                ->fetch();

            return is_array($row) ? (string) ($row['phone'] ?? '') : '';
        } catch (\Throwable) {
            return '';
        }
    }

    private function prefix(): string
    {
        return (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
    }
}
