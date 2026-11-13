<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;

final class GiftRepository extends AbstractRepository implements GiftRepositoryInterface
{
    public function table(string $name): string
    {
        return parent::table($name);
    }

    public function findById(string $businessId, string $royaltyExternalId, string $externalId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_gifts'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByRoyalty(string $businessId, string $royaltyExternalId, bool $activeOnly = false): array
    {
        $query = $this->db->select('*')
            ->from($this->table('owlroyalty_gifts'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        $rows = $query->orderBy('sort_order', 'ASC')->orderBy('created_at', 'ASC')->run()->fetchAll();

        return $this->rows($rows);
    }

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->db->select('*')
            ->from($this->table('owlroyalty_gifts'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('title', 'LIKE', $keyword)
                ->orWhere('description', 'LIKE', $keyword)
            );
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['min_points'])) {
            $query->where('points_cost', '>=', $filters['min_points']);
        }

        if (!empty($filters['max_points'])) {
            $query->where('points_cost', '<=', $filters['max_points']);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $totalQuery = $this->db->select('*')
            ->from($this->table('owlroyalty_gifts'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $totalQuery->where(fn ($q) => $q
                ->where('title', 'LIKE', $keyword)
                ->orWhere('description', 'LIKE', $keyword)
            );
        }

        if (array_key_exists('is_active', $filters)) {
            $totalQuery->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['type'])) {
            $totalQuery->where('type', $filters['type']);
        }

        if (!empty($filters['min_points'])) {
            $totalQuery->where('points_cost', '>=', $filters['min_points']);
        }

        if (!empty($filters['max_points'])) {
            $totalQuery->where('points_cost', '<=', $filters['max_points']);
        }

        $total = $totalQuery->count();

        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function save(string $businessId, string $royaltyExternalId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'or_gift_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'external_id' => $externalId,
            'title' => (string) ($data['title'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'image' => $data['image'] ?? null,
            'points_cost' => (int) ($data['points_cost'] ?? 0),
            'stock' => (int) ($data['stock'] ?? -1),
            'max_per_customer' => (int) ($data['max_per_customer'] ?? 1),
            'type' => (string) ($data['type'] ?? 'physical'),
            'meta' => $this->encode($data['meta'] ?? []),
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'available_from' => $data['available_from'] ?? null,
            'available_until' => $data['available_until'] ?? null,
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('owlroyalty_gifts'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('owlroyalty_gifts'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('owlroyalty_gifts'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['meta'] = $this->decode($values['meta']);
        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $royaltyExternalId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('owlroyalty_gifts'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('external_id', $externalId)
            ->run();

        return $result > 0;
    }

    public function updateStock(string $businessId, string $royaltyExternalId, string $externalId, int $quantity): bool
    {
        $result = $this->db->execute(
            'UPDATE ' . $this->table('owlroyalty_gifts')
            . ' SET stock = stock - ?, updated_at = ?'
            . ' WHERE business_id = ? AND royalty_external_id = ? AND external_id = ? AND stock > 0 AND stock >= ?',
            [$quantity, time(), $businessId, $royaltyExternalId, $externalId, $quantity]
        );

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $royaltyExternalId, string $externalId, bool $isActive): bool
    {
        $result = $this->db->update($this->table('owlroyalty_gifts'), [
            'is_active' => $isActive,
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'external_id' => $externalId,
        ])->run();

        return $result > 0;
    }

    public function getAvailableGifts(string $businessId, string $royaltyExternalId, int $customerPoints): array
    {
        $now = time();

        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_gifts'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('is_active', true)
            ->where('points_cost', '<=', $customerPoints)
            ->where(fn ($q) => $q
                ->where('stock', -1)
                ->orWhere('stock', '>', 0)
            )
            ->where(fn ($q) => $q
                ->where('available_from', null)
                ->orWhere('available_from', '<=', $now)
            )
            ->where(fn ($q) => $q
                ->where('available_until', null)
                ->orWhere('available_until', '>=', $now)
            )
            ->orderBy('sort_order', 'ASC')
            ->orderBy('points_cost', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    private function ordering(array $sort): array
    {
        $column = 'sort_order';
        $direction = 'ASC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['sort_order', 'created_at', 'id', 'updated_at', 'title', 'points_cost'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}