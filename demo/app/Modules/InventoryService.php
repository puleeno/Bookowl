<?php

declare(strict_types=1);

namespace Bookowl\Demo\Modules;

use Bookowl\Demo\Db;
use Bookowl\Demo\Render\Money;

/**
 * InventoryService — nơi duy nhất được phép thay đổi số lượng kho
 * (data-models.md §5.0 ghi chè: invariant stock_reserved <= stock_total).
 */
final class InventoryService
{
    public function __construct(private Db $db)
    {
    }

    /** @return array<string,mixed>|null */
    public function itemByBook(int $bookId): ?array
    {
        return $this->db->first(
            'SELECT * FROM bow_inventory_items WHERE book_id = :id LIMIT 1',
            ['id' => $bookId]
        );
    }

    public function available(int $inventoryId): int
    {
        $row = $this->db->first(
            'SELECT quantity - reserved_quantity AS available FROM bow_inventory_items WHERE id = :id',
            ['id' => $inventoryId]
        );

        return max(0, (int) ($row['available'] ?? 0));
    }

    /**
     * Khoá số lượng cho đơn. Gọi BÊN TRONG transaction của OrderService.
     *
     * @return array{ok:bool, error?:string}
     */
    public function reserve(int $inventoryId, int $quantity): array
    {
        $row = $this->db->first(
            'SELECT quantity, reserved_quantity FROM bow_inventory_items WHERE id = :id',
            ['id' => $inventoryId]
        );

        if ($row === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy mã kho của sản phẩm.'];
        }

        $available = (int) $row['quantity'] - (int) $row['reserved_quantity'];

        if ($quantity > $available) {
            return [
                'ok' => false,
                'error' => sprintf(
                    'Kho chỉ còn %d cuốn, bạn đặt %d cuốn.',
                    $available,
                    $quantity
                ),
            ];
        }

        $this->db->run(
            'UPDATE bow_inventory_items
             SET reserved_quantity = reserved_quantity + :q, updated_at = :now
             WHERE id = :id',
            ['q' => $quantity, 'now' => gmdate('Y-m-d H:i:s'), 'id' => $inventoryId]
        );

        return ['ok' => true];
    }

    public function release(int $inventoryId, int $quantity): void
    {
        // GREATEST(0, x) — SQLite không có 2-arg MAX
        $this->db->run(
            'UPDATE bow_inventory_items
             SET reserved_quantity = GREATEST(0, reserved_quantity - :q), updated_at = :now
             WHERE id = :id',
            ['q' => $quantity, 'now' => gmdate('Y-m-d H:i:s'), 'id' => $inventoryId]
        );
    }

    /** Nhập/xuất hàng (features-seller.md §6.2) */
    public function adjust(int $inventoryId, int $delta, string $reason, int $actorId): void
    {
        $this->db->run(
            'UPDATE bow_inventory_items
             SET quantity = quantity + :d, updated_at = :now
             WHERE id = :id',
            ['d' => $delta, 'now' => gmdate('Y-m-d H:i:s'), 'id' => $inventoryId]
        );

        $this->db->insert('bow_inventory_logs', [
            'inventory_id' => $inventoryId,
            'delta' => $delta,
            'reason' => $reason,
            'actor_id' => $actorId,
        ]);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function listForSeller(int $sellerId, ?string $query = null, bool $lowOnly = false): array
    {
        $sql = 'SELECT i.*, p.post_title, b.author_name, b.condition_slug
                FROM bow_inventory_items i
                JOIN pw_posts p ON p.id = i.book_id AND p.post_type = "book"
                LEFT JOIN pw_post_book b ON b.post_id = p.id
                WHERE i.seller_id = :sid';
        $params = ['sid' => $sellerId];

        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (p.post_title LIKE :q OR i.sku LIKE :q)';
            $params['q'] = '%' . trim($query) . '%';
        }

        if ($lowOnly) {
            $sql .= ' AND (i.quantity - i.reserved_quantity) <= 5';
        }

        $sql .= ' ORDER BY (i.quantity - i.reserved_quantity) ASC, p.post_title ASC';

        return array_map(static function (array $row): array {
            $available = (int) $row['quantity'] - (int) $row['reserved_quantity'];

            return [
                'id' => (int) $row['id'],
                'book_id' => (int) $row['book_id'],
                'sku' => (string) $row['sku'],
                'title' => (string) $row['post_title'],
                'author' => $row['author_name'] !== null ? (string) $row['author_name'] : '',
                'condition' => BookRepository::conditionLabel((string) $row['condition_slug']),
                'quantity' => (int) $row['quantity'],
                'reserved' => (int) $row['reserved_quantity'],
                'available' => $available,
                'unit_price' => (int) $row['unit_price'],
                'location' => (string) ($row['location'] ?? ''),
                'low' => $available <= 5,
                'price_text' => Money::format((int) $row['unit_price']),
            ];
        }, $this->db->all($sql, $params));
    }

    /** @return list<array<string,mixed>> */
    public function lots(int $sellerId): array
    {
        return $this->db->all(
            'SELECT * FROM bow_inventory_lots WHERE seller_id = :sid ORDER BY received_at DESC, id DESC',
            ['sid' => $sellerId]
        );
    }

    /** @return array{total:int,low:int} */
    public function summary(int $sellerId): array
    {
        $row = $this->db->first(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN (quantity - reserved_quantity) <= 5 THEN 1 ELSE 0 END) AS low
             FROM bow_inventory_items WHERE seller_id = :sid',
            ['sid' => $sellerId]
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'low' => (int) ($row['low'] ?? 0),
        ];
    }
}
