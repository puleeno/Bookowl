<?php

declare(strict_types=1);

namespace App\Services;

use Cycle\Database\DatabaseInterface;

/**
 * Ownership-token lifecycle for the bookshelf.
 *
 * A token is minted per book (book_key) from a successful order and follows
 * the book forever — it is never deleted, only transferred between users:
 *
 *   order confirmed+ ──daemon──▶ mint token (owner = buyer)
 *   user marks sold ──setPass──▶ owner = 0 (waiting for the next buyer)
 *   next order contains book ──daemon──▶ owner = new buyer (transfer)
 *
 * The daemon side (claimPending/processOrder) is driven by
 * BookTokensWorkCommand through the book-tokens queue; the read side
 * (fetchAll/hasToken) feeds the shelf UI and its pass gate.
 */
final class BookTokenService
{
    /** Claims older than this without processed_at are re-enqueued. */
    private const STALE_CLAIM_MINUTES = 10;

    public function __construct(
        private readonly ?DatabaseInterface $db,
    ) {}

    /**
     * Tokens keyed by book_key for shelf merging.
     *
     * @return array<string, array{token: string, owner: int}>
     */
    public function fetchAll(): array
    {
        $table = $this->prefix() . 'book_tokens';
        if ($this->db === null || !$this->db->hasTable($table)) {
            return [];
        }

        try {
            $rows = $this->db->select('book_key', 'token', 'owner_user_id')
                ->from($table)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        $tokens = [];
        foreach ($rows as $row) {
            $key = (string) ($row['book_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $tokens[$key] = [
                'token' => (string) ($row['token'] ?? ''),
                'owner' => (int) ($row['owner_user_id'] ?? 0),
            ];
        }

        return $tokens;
    }

    /** Whether the book has its permanent token (the pass gate). */
    public function hasToken(string $bookKey): bool
    {
        if ($bookKey === '' || $this->db === null) {
            return false;
        }

        $table = $this->prefix() . 'book_tokens';
        if (!$this->db->hasTable($table)) {
            return false;
        }

        try {
            $row = $this->db->select('id')
                ->from($table)
                ->where('book_key', $bookKey)
                ->run()
                ->fetch();
        } catch (\Throwable) {
            return false;
        }

        return is_array($row) && $row !== [];
    }

    /**
     * The seller hands the book off: token stays with the book but waits
     * for its next owner (owner 0) — called when a book is marked sold.
     * Best-effort: never throws (shelf mutation already succeeded).
     */
    public function release(string $bookKey): void
    {
        $this->updateOwner($bookKey, 0);
    }

    /**
     * Ownership returns to the reader (huỷ pass / hoàn tác from sold).
     * Best-effort: never throws.
     */
    public function claimBack(string $bookKey, int $userId): void
    {
        if ($userId > 0) {
            $this->updateOwner($bookKey, $userId);
        }
    }

    /**
     * Daemon scan: claim successful orders that have not been enqueued yet
     * (plus stale failed claims) and return their ids for queueing.
     *
     * The claim row prevents duplicate jobs across scans; a job that fails
     * permanently can be retried by deleting its claim.
     *
     * @return list<int>
     */
    public function claimPending(int $limit = 50): array
    {
        $orders = $this->prefix() . 'orders';
        $claims = $this->prefix() . 'book_token_orders';
        if ($this->db === null || !$this->db->hasTable($orders) || !$this->db->hasTable($claims)) {
            return [];
        }

        $now = date('Y-m-d H:i:s');
        $claimed = [];

        // 1) Re-claim stale jobs (enqueued but never processed) so a
        //    permanently failed order self-heals instead of vanishing.
        $cutoff = date('Y-m-d H:i:s', time() - self::STALE_CLAIM_MINUTES * 60);
        try {
            $stale = $this->db->select('order_id')
                ->from($claims)
                ->where('processed_at', 'is', null)
                ->where('enqueued_at', '<', $cutoff)
                ->limit($limit)
                ->run()
                ->fetchAll();

            foreach ($stale as $row) {
                $orderId = (int) ($row['order_id'] ?? 0);
                if ($orderId <= 0) {
                    continue;
                }
                $this->db->update($claims)
                    ->set('enqueued_at', $now)
                    ->where('order_id', $orderId)
                    ->run();
                $claimed[] = $orderId;
            }
        } catch (\Throwable) {
            // Claim bookkeeping is best-effort — fresh claims still run below.
        }

        // 2) New successful orders without any claim row.
        try {
            $claimedIds = [];
            foreach ($this->db->select('order_id')->from($claims)->run()->fetchAll() as $row) {
                $claimedIds[(int) ($row['order_id'] ?? 0)] = true;
            }

            // Prefilter in SQL: bow_orders also holds synced POS rows (numeric
            // Nhanh statuses) that would otherwise fill the id-ASC window and
            // hide newer website orders from the scan. Excluding claimed ids
            // in SQL keeps the window full of *unclaimed* candidates forever —
            // PHP-side skipping alone stalls once `limit` claimed rows pile
            // up at the head of the window.
            $query = $this->db->select('id', 'status')
                ->from($orders)
                ->where('status', 'IN', BookKey::SUCCESS_STATUSES)
                ->orderBy('id', 'ASC')
                ->limit(max($limit * 3, 100));
            if ($claimedIds !== []) {
                $query->where('id', 'NOT IN', array_keys($claimedIds));
            }
            $rows = $query->run()->fetchAll();
        } catch (\Throwable) {
            return $claimed;
        }

        foreach ($rows as $row) {
            if (count($claimed) >= $limit) {
                break;
            }

            $orderId = (int) ($row['id'] ?? 0);
            if ($orderId <= 0 || isset($claimedIds[$orderId]) || in_array($orderId, $claimed, true)) {
                continue;
            }
            if (!BookKey::isSuccessful((string) ($row['status'] ?? ''))) {
                continue;
            }

            try {
                $this->db->insert($claims)->values([
                    'order_id' => $orderId,
                    'enqueued_at' => $now,
                    'processed_at' => null,
                ])->run();
            } catch (\Throwable) {
                // Duplicate claim (raced) — skip, the other worker owns it.
                continue;
            }

            $claimed[] = $orderId;
        }

        return $claimed;
    }

    /** Roll a claim back when the job could not even be enqueued. */
    public function unclaim(int $orderId): void
    {
        if ($orderId <= 0 || $this->db === null) {
            return;
        }

        $claims = $this->prefix() . 'book_token_orders';
        if (!$this->db->hasTable($claims)) {
            return;
        }

        try {
            $this->db->delete($claims, ['order_id' => $orderId])->run();
        } catch (\Throwable) {
            // Best-effort; the stale-claim sweep will retry this order anyway.
        }
    }

    /**
     * Queue job payload: mint a token per purchased book of one order and
     * transfer any existing token to the buyer, then mark the claim done.
     *
     * Idempotent and monotonic — a token only ever moves forward to a newer
     * order (source_order_id), so retries or out-of-order jobs cannot undo a
     * later transfer.
     */
    public function processOrder(int $orderId): void
    {
        if ($orderId <= 0) {
            throw new \InvalidArgumentException('Invalid order id.');
        }

        $orders = $this->prefix() . 'orders';
        $tokens = $this->prefix() . 'book_tokens';
        $claims = $this->prefix() . 'book_token_orders';
        if ($this->db === null || !$this->db->hasTable($orders)) {
            throw new \RuntimeException('Orders table unavailable.');
        }

        $row = $this->db->select('id', 'status', 'customer_id', 'items')
            ->from($orders)
            ->where('id', $orderId)
            ->run()
            ->fetch();

        if (!is_array($row) || $row === []) {
            // Order vanished — settle the claim so the scan stops requeueing it.
            $this->markProcessed($orderId);

            return;
        }

        if (BookKey::isSuccessful((string) ($row['status'] ?? ''))) {
            if (!$this->db->hasTable($tokens)) {
                throw new \RuntimeException('Token table unavailable.');
            }

            $owner = $this->resolveOwner((string) ($row['customer_id'] ?? ''));
            $now = date('Y-m-d H:i:s');

            foreach (BookKey::decodeItems((string) ($row['items'] ?? '')) as $item) {
                $key = BookKey::of($item['name']);
                if ($key === '') {
                    continue;
                }

                $existing = $this->db->select('id', 'owner_user_id', 'source_order_id')
                    ->from($tokens)
                    ->where('book_key', $key)
                    ->run()
                    ->fetch();

                if (is_array($existing) && $existing !== []) {
                    // Monotonic guard: only a NEWER order may move the token.
                    if ($orderId <= (int) ($existing['source_order_id'] ?? 0)) {
                        continue;
                    }

                    $update = $this->db->update($tokens);
                    $update->set('owner_user_id', $owner);
                    $update->set('source_order_id', $orderId);
                    $update->set('updated_at', $now);
                    $update->where('id', (int) $existing['id'])->run();

                    continue;
                }

                $this->db->insert($tokens)->values([
                    'token' => bin2hex(random_bytes(16)),
                    'book_key' => $key,
                    'owner_user_id' => $owner,
                    'minted_order_id' => $orderId,
                    'minted_user_id' => $owner,
                    'source_order_id' => $orderId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->run();
            }
        }

        $this->markProcessed($orderId);
    }

    /** Set owner_user_id on a book's token (no-op when absent). */
    private function updateOwner(string $bookKey, int $userId): void
    {
        if ($bookKey === '' || $this->db === null) {
            return;
        }

        $table = $this->prefix() . 'book_tokens';
        if (!$this->db->hasTable($table)) {
            return;
        }

        try {
            $update = $this->db->update($table);
            $update->set('owner_user_id', $userId);
            $update->set('updated_at', date('Y-m-d H:i:s'));
            $update->where('book_key', $bookKey)->run();
        } catch (\Throwable) {
            // Best-effort side-effect of a shelf action.
        }
    }

    private function markProcessed(int $orderId): void
    {
        $claims = $this->prefix() . 'book_token_orders';
        if ($this->db === null || !$this->db->hasTable($claims)) {
            return;
        }

        $update = $this->db->update($claims);
        $update->set('processed_at', date('Y-m-d H:i:s'));
        $update->where('order_id', $orderId)->run();
    }

    /**
     * Token owner for an order: its customer, or — for manual orders without
     * one — the latest active reader (same rule the shelf attributes to).
     */
    private function resolveOwner(string $customerId): int
    {
        if (ctype_digit($customerId) && (int) $customerId > 0) {
            return (int) $customerId;
        }

        if ($this->db === null) {
            return 0;
        }

        $users = $this->prefix() . 'users';
        if (!$this->db->hasTable($users)) {
            return 0;
        }

        try {
            $row = $this->db->select('id')
                ->from($users)
                ->where('status', 'active')
                ->orderBy('created_at', 'DESC')
                ->limit(1)
                ->run()
                ->fetch();

            return is_array($row) ? (int) ($row['id'] ?? 0) : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    private function prefix(): string
    {
        return (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
    }
}
