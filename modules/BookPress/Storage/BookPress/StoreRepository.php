<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class StoreRepository extends AbstractRepository implements StoreRepositoryInterface
{
    public function findById(string $businessId, string $storeId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('external_id', $storeId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findBySlug(string $businessId, string $slug): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('slug', $slug)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByOwnerId(string $businessId, string $ownerId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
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
            $this->db->select('*')->from($this->table('bookpress_subsites')),
            $businessId,
            $filters
        );

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('bookpress_subsites')),
            $businessId,
            $filters
        )->run()->fetchSingle();

        return ['items' => $this->rows($items), 'total' => (int) $total];
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'bp_store_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'owner_id' => (string) ($data['owner_id'] ?? ''),
            'store_name' => (string) ($data['store_name'] ?? ''),
            'slug' => (string) ($data['slug'] ?? ''),
            'slogan' => (string) ($data['slogan'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'logo' => (string) ($data['logo'] ?? ''),
            'banner' => (string) ($data['banner'] ?? ''),
            'theme' => (string) ($data['theme'] ?? 'amber'),
            'rating' => (int) ($data['rating'] ?? 0),
            'reviews_count' => (int) ($data['reviews_count'] ?? 0),
            'followers_count' => (int) ($data['followers_count'] ?? 0),
            'sales_count' => (int) ($data['sales_count'] ?? 0),
            'location' => $data['location'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'status' => (string) ($data['status'] ?? 'draft'),
            'verified_at' => $data['verified_at'] ?? null,
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_subsites'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_subsites'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $storeId): bool
    {
        $result = $this->db->delete($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('external_id', $storeId)
            ->run();

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $storeId, string $status): bool
    {
        $result = $this->db->update($this->table('bookpress_subsites'), ['status' => $status, 'updated_at' => time()], [
            'business_id' => $businessId,
            'external_id' => $storeId,
        ])->run();

        return $result > 0;
    }

    private function applyFilters($query, string $businessId, array $filters): mixed
    {
        $query->where('business_id', $businessId);

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('store_name', 'LIKE', $keyword)
                ->orWhere('slug', 'LIKE', $keyword)
                ->orWhere('slogan', 'LIKE', $keyword)
            );
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }

        if (!empty($filters['theme'])) {
            $query->where('theme', $filters['theme']);
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'store_name', 'slug', 'rating', 'sales_count', 'followers_count'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}
