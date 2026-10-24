<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental\Storage;

use Cycle\Database\Query\SelectQuery;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalPriceTierRepositoryInterface;

final class BookRentalPriceTierRepository extends BookRentalAbstractRepository implements BookRentalPriceTierRepositoryInterface
{
    private const SORTABLE = ['created_at', 'id', 'min_days', 'is_active', 'sort_order'];

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort, self::SORTABLE);

        $query = $this->db->select('*')->from($this->table('book_rental_price_tiers'))->where('business_id', $businessId);

        if (isset($filters['is_active']) && is_bool($filters['is_active'])) {
            $query->where('is_active', $filters['is_active'] ? 1 : 0);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $query->count();

        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function find(string $businessId, string $externalId): ?array
    {
        $row = $this->db->select('*')->from($this->table('book_rental_price_tiers'))->where('business_id', $businessId)->where('id', (int) $externalId)->run()->fetch();

        return $row ? $this->decoded($row) : null;
    }

    public function save(string $businessId, array $data): array
    {
        $now = time();
        $id = (int) ($data['id'] ?? 0);

        $values = [
            'business_id' => $businessId,
            'min_days' => (int) ($data['min_days'] ?? 1),
            'max_days' => isset($data['max_days']) ? (int) $data['max_days'] : null,
            'daily_fee' => (int) ($data['daily_fee'] ?? 0),
            'deposit_percent' => (int) ($data['deposit_percent'] ?? 100),
            'is_active' => (bool) ($data['is_active'] ?? true) ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'note' => (string) ($data['note'] ?? ''),
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $this->db->update($this->table('book_rental_price_tiers'))->where('id', $id)->where('business_id', $businessId)->values($values)->run();
            return ['id' => $id, 'status' => 'updated'];
        }

        $values['created_at'] = $now;
        $result = $this->db->insert($this->table('book_rental_price_tiers'))->values($values)->run();

        return ['id' => (int) $result, 'status' => 'created'];
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('book_rental_price_tiers'))->where('id', (int) $externalId)->where('business_id', $businessId)->run();

        return (bool) $result;
    }

    public function findActiveByDays(string $businessId, int $days): ?array
    {
        $rows = $this->db->select('*')->from($this->table('book_rental_price_tiers'))
            ->where('business_id', $businessId)
            ->where('is_active', 1)
            ->where('min_days', '<=', $days)
            ->orderBy('min_days', 'DESC')
            ->limit(1)
            ->run()->fetchAll();

        foreach ($rows as $row) {
            $maxDays = $this->int($row, 'max_days');
            if ($maxDays === null || $maxDays === 0 || $days <= $maxDays) {
                return $this->decoded($row);
            }
        }

        return null;
    }

    private function baseQuery(string $businessId, array $filters): SelectQuery
    {
        return $this->db->select('*')->from($this->table('book_rental_price_tiers'))->where('business_id', $businessId);
    }
}
