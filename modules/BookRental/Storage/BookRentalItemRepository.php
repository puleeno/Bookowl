<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental\Storage;

use Cycle\Database\Query\SelectQuery;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalItemRepositoryInterface;

final class BookRentalItemRepository extends BookRentalAbstractRepository implements BookRentalItemRepositoryInterface
{
    private const SORTABLE = ['created_at', 'id', 'rental_id', 'status'];

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort, self::SORTABLE);

        $query = $this->db->select('*')->from($this->table('book_rental_items'))->where('business_id', $businessId);

        if (isset($filters['rental_id']) && is_numeric($filters['rental_id'])) {
            $query->where('rental_id', (int) $filters['rental_id']);
        }

        if (isset($filters['status']) && is_string($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $query->count();

        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function find(string $businessId, string $externalId): ?array
    {
        $row = $this->db->select('*')->from($this->table('book_rental_items'))->where('business_id', $businessId)->where('id', (int) $externalId)->run()->fetch();

        return $row ? $this->decoded($row) : null;
    }

    public function save(string $businessId, array $data): array
    {
        $now = time();
        $id = (int) ($data['id'] ?? 0);

        $values = [
            'business_id' => $businessId,
            'rental_id' => (int) ($data['rental_id'] ?? 0),
            'product_master_id' => (int) ($data['product_master_id'] ?? 0),
            'product_variant_id' => (int) ($data['product_variant_id'] ?? 0),
            'product_variant_option_id' => (int) ($data['product_variant_option_id'] ?? 0),
            'product_code' => (string) ($data['product_code'] ?? ''),
            'product_name' => (string) ($data['product_name'] ?? ''),
            'isbn' => (string) ($data['isbn'] ?? ''),
            'quantity' => (int) ($data['quantity'] ?? 1),
            'sale_price' => (int) ($data['sale_price'] ?? 0),
            'daily_fee' => (int) ($data['daily_fee'] ?? 0),
            'deposit_amount' => (int) ($data['deposit_amount'] ?? 0),
            'rental_fee' => (int) ($data['rental_fee'] ?? 0),
            'refund_amount' => (int) ($data['refund_amount'] ?? 0),
            'status' => (string) ($data['status'] ?? 'renting'),
            'damage_fee' => (int) ($data['damage_fee'] ?? 0),
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $this->db->update($this->table('book_rental_items'))->where('id', $id)->where('business_id', $businessId)->values($values)->run();
            return ['id' => $id, 'status' => 'updated'];
        }

        $values['created_at'] = $now;
        $result = $this->db->insert($this->table('book_rental_items'))->values($values)->run();

        return ['id' => (int) $result, 'status' => 'created'];
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('book_rental_items'))->where('id', (int) $externalId)->where('business_id', $businessId)->run();

        return (bool) $result;
    }

    private function baseQuery(string $businessId, array $filters): SelectQuery
    {
        return $this->db->select('*')->from($this->table('book_rental_items'))->where('business_id', $businessId);
    }
}
