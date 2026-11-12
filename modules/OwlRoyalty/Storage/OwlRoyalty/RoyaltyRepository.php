<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;

final class RoyaltyRepository extends AbstractRepository implements RoyaltyRepositoryInterface
{
    public function findById(string $businessId, string $externalId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_royalties'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findBySubsiteId(string $businessId, string $subsiteId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_royalties'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findBySlug(string $businessId, string $slug): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_royalties'))
            ->where('business_id', $businessId)
            ->where('slug', $slug)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByOwnerId(string $businessId, string $ownerId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_royalties'))
            ->where('business_id', $businessId)
            ->where('owner_id', $ownerId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->applyFilters(
            $this->db->select('*')->from($this->table('owlroyalty_royalties')),
            $businessId,
            $filters
        );

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('owlroyalty_royalties')),
            $businessId,
            $filters
        )->run()->fetchSingle();

        return ['items' => $this->rows($items), 'total' => (int) $total];
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'or_royalty_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'owner_id' => (string) ($data['owner_id'] ?? ''),
            'subsite_id' => (string) ($data['subsite_id'] ?? ''),
            'slug' => (string) ($data['slug'] ?? ''),
            'title' => (string) ($data['title'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'currency_label' => (string) ($data['currency_label'] ?? 'xu'),
            'currency_symbol' => (string) ($data['currency_symbol'] ?? '🪙'),
            'points_per_currency' => (int) ($data['points_per_currency'] ?? 1000),
            'min_redemption_points' => (int) ($data['min_redemption_points'] ?? 1000),
            'is_active' => $data['is_active'] ?? true,
            'config' => $this->encode($data['config'] ?? []),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('owlroyalty_royalties'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('owlroyalty_royalties'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('owlroyalty_royalties'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['config'] = $this->decode($values['config']);
        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('owlroyalty_royalties'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run();

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $externalId, bool $isActive): bool
    {
        $result = $this->db->update($this->table('owlroyalty_royalties'), [
            'is_active' => $isActive,
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'external_id' => $externalId,
        ])->run();

        return $result > 0;
    }

    private function applyFilters($query, string $businessId, array $filters): mixed
    {
        $query->where('business_id', $businessId);

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('title', 'LIKE', $keyword)
                ->orWhere('slug', 'LIKE', $keyword)
                ->orWhere('description', 'LIKE', $keyword)
            );
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }

        if (!empty($filters['subsite_id'])) {
            $query->where('subsite_id', $filters['subsite_id']);
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'title', 'slug'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}