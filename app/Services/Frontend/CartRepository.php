<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use Cycle\Database\DatabaseInterface;

/**
 * Read/write model for the public cart (giỏ hàng) — bow_carts.
 *
 * One row per cart, keyed by customer_external_id:
 *   - signed-in reader → "user:{userId}"
 *   - guest            → "guest:{sessionId}"
 *
 * items is a JSON array of line items:
 *   {sku, type, masterId, title, cover, price, quantity}
 * The cart never stores the variant edition as a separate DB id — the
 * public book page exposes variants by SKU, so the SKU plus the order
 * type (rent | buy) is the line key: the same book can sit in the cart
 * both as a rental (deposit) and as a purchase at once.
 */
final class CartRepository
{
    private const MAX_QTY = 99;

    /** Valid line types — "buy" is the default for legacy lines without a type. */
    public const TYPES = ['rent', 'buy'];

    public function __construct(
        private readonly ?DatabaseInterface $db,
    ) {}

    /**
     * The cart key for this request, or '' when there is no DB/cart.
     * Signed-in readers key on their user id; guests on their session id
     * (bridged into PHP session by Application::syncSessionGlobals).
     */
    public function resolveKey(?string $userId, ?string $sessionId): string
    {
        $userId = trim((string) $userId);
        if ($userId !== '') {
            return 'user:' . $userId;
        }

        $sessionId = trim((string) $sessionId);
        if ($sessionId !== '') {
            return 'guest:' . $sessionId;
        }

        return '';
    }

    /**
     * All line items in a cart (empty list when the cart is missing).
     *
     * @return list<array{sku: string, type: string, masterId: int, title: string, cover: string, price: int, quantity: int}>
     */
    public function items(string $key): array
    {
        $row = $this->fetchRow($key);
        if ($row === null) {
            return [];
        }

        $decoded = json_decode((string) $row['items'], true);
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $sku = trim((string) ($item['sku'] ?? ''));
            if ($sku === '') {
                continue;
            }
            $items[] = [
                'sku' => $sku,
                'type' => self::normalizeType((string) ($item['type'] ?? '')),
                'masterId' => (int) ($item['masterId'] ?? 0),
                'title' => (string) ($item['title'] ?? ''),
                'cover' => (string) ($item['cover'] ?? ''),
                'price' => max(0, (int) ($item['price'] ?? 0)),
                'quantity' => max(1, min(self::MAX_QTY, (int) ($item['quantity'] ?? 1))),
            ];
        }

        return $items;
    }

    /** Total units across all lines (the navbar badge count). */
    public function count(string $key): int
    {
        $total = 0;
        foreach ($this->items($key) as $item) {
            $total += $item['quantity'];
        }

        return $total;
    }

    /**
     * Add one unit-set of a SKU. Existing line for the same SKU + type is
     * incremented (capped at MAX_QTY) rather than duplicated.
     *
     * @param array{sku: string, type?: string, masterId?: int, title?: string, cover?: string, price?: int, quantity?: int} $item
     */
    public function add(string $key, array $item): bool
    {
        $sku = trim((string) ($item['sku'] ?? ''));
        if ($key === '' || $sku === '') {
            return false;
        }

        $type = self::normalizeType((string) ($item['type'] ?? ''));
        $quantity = max(1, min(self::MAX_QTY, (int) ($item['quantity'] ?? 1)));

        $items = $this->items($key);
        foreach ($items as $index => $line) {
            if ($line['sku'] === $sku && $line['type'] === $type) {
                $items[$index]['quantity'] = min(self::MAX_QTY, $line['quantity'] + $quantity);

                return $this->write($key, $items);
            }
        }

        $items[] = [
            'sku' => $sku,
            'type' => $type,
            'masterId' => (int) ($item['masterId'] ?? 0),
            'title' => (string) ($item['title'] ?? ''),
            'cover' => (string) ($item['cover'] ?? ''),
            'price' => max(0, (int) ($item['price'] ?? 0)),
            'quantity' => $quantity,
        ];

        return $this->write($key, $items);
    }

    /** Set an exact quantity for a SKU line (scoped by type). qty <= 0 removes the line. */
    public function setQuantity(string $key, string $sku, int $quantity, string $type = 'buy'): bool
    {
        $sku = trim($sku);
        if ($key === '' || $sku === '') {
            return false;
        }

        $type = self::normalizeType($type);
        $items = $this->items($key);
        $found = false;
        foreach ($items as $index => $line) {
            if ($line['sku'] === $sku && $line['type'] === $type) {
                $found = true;
                if ($quantity <= 0) {
                    array_splice($items, $index, 1);
                } else {
                    $items[$index]['quantity'] = min(self::MAX_QTY, $quantity);
                }
                break;
            }
        }

        if (!$found) {
            return false;
        }

        return $this->write($key, $items);
    }

    /** Remove a single SKU line (scoped by type). */
    public function remove(string $key, string $sku, string $type = 'buy'): bool
    {
        return $this->setQuantity($key, $sku, 0, $type);
    }

    /** Empty the cart row (items reset to []). */
    public function clear(string $key): bool
    {
        return $this->write($key, []);
    }

    /** Full cart snapshot for the page: items + derived totals. */
    public function snapshot(string $key): array
    {
        $items = $this->items($key);
        $count = 0;
        $subtotal = 0;
        foreach ($items as $item) {
            $count += $item['quantity'];
            $subtotal += $item['price'] * $item['quantity'];
        }

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
        ];
    }

    private function fetchRow(string $key): ?array
    {
        if ($this->db === null || $key === '') {
            return null;
        }

        $table = $this->prefix() . 'carts';
        if (!$this->db->hasTable($table)) {
            return null;
        }

        $row = $this->db->select('items')
            ->from($table)
            ->where('customer_external_id', $key)
            ->orderBy('updated_at', 'DESC')
            ->limit(1)
            ->run()
            ->fetch();

        return is_array($row) && $row !== [] ? $row : null;
    }

    /**
     * @param list<array{sku: string, type: string, masterId: int, title: string, cover: string, price: int, quantity: int}> $items
     */
    private function write(string $key, array $items): bool
    {
        if ($this->db === null || $key === '') {
            return false;
        }

        $table = $this->prefix() . 'carts';
        if (!$this->db->hasTable($table)) {
            return false;
        }

        $now = time();
        $encoded = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $existing = $this->db->select('id')
                ->from($table)
                ->where('customer_external_id', $key)
                ->orderBy('updated_at', 'DESC')
                ->limit(1)
                ->run()
                ->fetch();

            if (is_array($existing) && $existing !== []) {
                $this->db->update($table)
                    ->set('items', $encoded === false ? '[]' : $encoded)
                    ->set('updated_at', $now)
                    ->where('id', (int) $existing['id'])
                    ->run();

                return true;
            }

            $this->db->insert($table)
                ->values([
                    'customer_external_id' => $key,
                    'items' => $encoded === false ? '[]' : $encoded,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->run();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Coerce a raw type value to a known line type (legacy lines → buy). */
    private static function normalizeType(string $type): string
    {
        $type = strtolower(trim($type));

        return in_array($type, self::TYPES, true) ? $type : 'buy';
    }

    private function prefix(): string
    {
        return (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
    }
}