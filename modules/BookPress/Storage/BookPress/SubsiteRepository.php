<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class SubsiteRepository extends AbstractRepository implements SubsiteRepositoryInterface
{
    public function findById(string $businessId, string $subsiteId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('external_id', $subsiteId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findBySiteId(string $businessId, string $siteId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $siteId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByDomain(string $businessId, string $domain): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('custom_domain', $domain)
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
            $externalId = 'bp_subsite_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'store_id' => (string) ($data['store_id'] ?? ''),
            'subsite_id' => (string) ($data['subsite_id'] ?? ''),
            'slug' => (string) ($data['slug'] ?? ''),
            'title' => (string) ($data['title'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'theme' => (string) ($data['theme'] ?? 'amber'),
            'layout' => (string) ($data['layout'] ?? 'default'),
            'is_active' => $data['is_active'] ?? false,
            'custom_domain' => $data['custom_domain'] ?? null,
            'ssl_status' => (string) ($data['ssl_status'] ?? 'none'),
            'config' => $this->encode($data['config'] ?? []),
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

        $values['config'] = $this->decode($values['config']);
        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $subsiteId): bool
    {
        $result = $this->db->delete($this->table('bookpress_subsites'))
            ->where('business_id', $businessId)
            ->where('external_id', $subsiteId)
            ->run();

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $subsiteId, string $status): bool
    {
        $isActive = $status === 'active';

        $result = $this->db->update($this->table('bookpress_subsites'), [
            'is_active' => $isActive,
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'external_id' => $subsiteId,
        ])->run();

        return $result > 0;
    }

    public function incrementSalesCount(string $businessId, string $subsiteId): bool
    {
        $result = $this->db->execute(
            'UPDATE ' . $this->table('bookpress_subsites')
            . ' SET sales_count = sales_count + 1, updated_at = ?'
            . ' WHERE business_id = ? AND external_id = ?',
            [time(), $businessId, $subsiteId]
        );

        return $result > 0;
    }

    public function incrementFollowers(string $businessId, string $subsiteId): bool
    {
        $result = $this->db->execute(
            'UPDATE ' . $this->table('bookpress_subsites')
            . ' SET followers_count = followers_count + 1, updated_at = ?'
            . ' WHERE business_id = ? AND external_id = ?',
            [time(), $businessId, $subsiteId]
        );

        return $result > 0;
    }

    public function toggleFollow(string $businessId, string $subsiteId, bool $following): bool
    {
        if ($following) {
            return $this->incrementFollowers($businessId, $subsiteId);
        }

        $result = $this->db->execute(
            'UPDATE ' . $this->table('bookpress_subsites')
            . ' SET followers_count = GREATEST(followers_count - 1, 0), updated_at = ?'
            . ' WHERE business_id = ? AND external_id = ?',
            [time(), $businessId, $subsiteId]
        );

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

        if (!empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (!empty($filters['subsite_id'])) {
            $query->where('subsite_id', $filters['subsite_id']);
        }

        if (!empty($filters['theme'])) {
            $query->where('theme', $filters['theme']);
        }

        if (!empty($filters['custom_domain'])) {
            $query->where('custom_domain', $filters['custom_domain']);
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'title', 'slug', 'theme'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}
