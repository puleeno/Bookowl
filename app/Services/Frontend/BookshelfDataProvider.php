<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Services\BookKey;
use App\Services\BookTokenService;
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
     * @return array{
     *     books: list<array<string, mixed>>,
     *     summary: array{total: int, unrated: int, listed: int, sold: int},
     *     filter: string, page: int, pages: int, total: int
     * }
     */
    public function list(string $filter = 'all', int $page = 1): array
    {
        if (!in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        $books = $this->shelfFromOrders();

        // Overlay persisted rating/pass/price state (bow_user_books) and the
        // book's ownership token (bow_book_tokens) — the shelf source and the
        // state/token tables are independent, so state survives order changes.
        $state = $this->fetchState();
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
     * (and back via "hoàn tác"), recording the desired price on listing.
     *
     * Listing requires a permanent ownership token (only tokenized books
     * may be resold) and stores $price as the desired pass price; marking
     * sold hands the token off (owner → 0) until the next successful order
     * claims it, and restoring ownership gives the token back to the reader.
     *
     * A negative or oversized price is rejected (returns false).
     */
    public function setPass(string $bookKey, string $status, int $price = 0): bool
    {
        if ($bookKey === '' || !in_array($status, self::STATUSES, true)) {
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

        if (!$this->upsertState($bookKey, $patch)) {
            return false;
        }

        // Token circulation: sold → the book leaves this owner (waits for the
        // buyer of the next successful order); owned → ownership comes back.
        if ($this->tokens !== null) {
            try {
                if ($status === 'sold') {
                    $this->tokens->release($bookKey);
                } elseif ($status === 'owned') {
                    $userId = $this->currentUserId();
                    if ($userId !== '') {
                        $this->tokens->claimBack($bookKey, (int) $userId);
                    }
                }
            } catch (\Throwable) {
                // Shelf mutation already succeeded — token side-effects are
                // best-effort and will reconcile on the next daemon pass.
            }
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
     * Only successfully purchased orders (confirmed → delivered) count;
     * empty when bow_orders is missing or has no successful orders.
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
     * Persisted per-book state for the current reader.
     *
     * @return array<string, array{rating: int, status: string, passPrice: int}>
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

    private function prefix(): string
    {
        return (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
    }
}
