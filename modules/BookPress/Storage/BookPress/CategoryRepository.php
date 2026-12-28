<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class CategoryRepository extends AbstractRepository implements CategoryRepositoryInterface
{
    public function findById(string $businessId, string $categoryId): ?array
    {
        $query = $this->db->select('*')
            ->from($this->table('bookpress_categories'))
            ->where('external_id', $categoryId);
        if ($businessId !== '') {
            $query->where('business_id', $businessId);
        }
        $row = $query->run()->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByIdForSubsite(string $subsiteId, string $categoryId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_categories'))
            ->where('subsite_id', $subsiteId)
            ->where('external_id', $categoryId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findBySlug(string $businessId, string $subsiteId, string $slug): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_categories'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('slug', $slug)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $items = $this->applyFilters(
            $this->db->select('*')->from($this->table('bookpress_categories')),
            $businessId,
            $filters
        )->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

        $totalRow = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('bookpress_categories')),
            $businessId,
            $filters
        )->run()->fetch();
        $total = is_array($totalRow) ? (int) (array_values($totalRow)[0] ?? 0) : (int) $totalRow;

        return ['items' => $this->rows($items), 'total' => $total];
    }

    /**
     * Build a nested category tree for a sub-site (children under parent_id).
     *
     * @return list<array<string, mixed>>
     */
    public function tree(string $businessId, string $subsiteId): array
    {
        $query = $this->db->select('*')
            ->from($this->table('bookpress_categories'));
        // subsite_id is the partition key when provided; otherwise fall back
        // to business_id.
        if ($subsiteId !== '') {
            $query->where('subsite_id', $subsiteId);
        } else {
            $query->where('business_id', $businessId);
        }
        $rows = $query
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->run()
            ->fetchAll();

        $byId = [];
        foreach ($this->rows($rows) as $row) {
            $row['children'] = [];
            $byId[$row['external_id']] = $row;
        }

        $tree = [];
        foreach ($byId as $id => &$node) {
            $parentId = (string) ($node['parent_id'] ?? '');
            if ($parentId !== '' && isset($byId[$parentId])) {
                $byId[$parentId]['children'][] = &$node;
            } else {
                $tree[] = &$node;
            }
        }
        unset($node);

        return $tree;
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'bp_cat_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'store_id' => (string) ($data['store_id'] ?? ''),
            'subsite_id' => (string) ($data['subsite_id'] ?? ''),
            'parent_id' => ($data['parent_id'] ?? '') === '' ? null : (string) $data['parent_id'],
            'name' => (string) ($data['name'] ?? ''),
            'slug' => (string) ($data['slug'] ?? $this->slugify((string) ($data['name'] ?? ''))),
            'description' => ($data['description'] ?? '') === '' ? null : (string) $data['description'],
            'image' => ($data['image'] ?? '') === '' ? null : (string) $data['image'],
            'system_category_id' => ($data['system_category_id'] ?? '') === '' ? null : (string) $data['system_category_id'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => $now,
        ];

        $subsiteId = (string) ($data['subsite_id'] ?? '');
        $existingQuery = $this->db->select('id')
            ->from($this->table('bookpress_categories'))
            ->where('external_id', $externalId);
        if ($subsiteId !== '') {
            $existingQuery->where('subsite_id', $subsiteId);
        } else {
            $existingQuery->where('business_id', $businessId);
        }
        $existing = $existingQuery->run()->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_categories'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_categories'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $categoryId): bool
    {
        // Re-parent children to the deleted node's parent (keep the tree intact).
        $this->db->update($this->table('bookpress_categories'), ['parent_id' => null], [
            'business_id' => $businessId,
            'parent_id' => $categoryId,
        ])->run();

        $result = $this->db->delete($this->table('bookpress_categories'))
            ->where('business_id', $businessId)
            ->where('external_id', $categoryId)
            ->run();

        return $result > 0;
    }

    private function applyFilters($query, string $businessId, array $filters): mixed
    {
        // subsite_id is the partition key: when present, scope by it alone and
        // ignore business_id (the site catalog spans Nhanh business ids). Fall
        // back to business_id for callers that do not pass a subsite.
        if (!empty($filters['subsite_id'])) {
            $query->where('subsite_id', $filters['subsite_id']);
        } else {
            $query->where('business_id', $businessId);
        }

        if (!empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (!empty($filters['parent_id'])) {
            $query->where('parent_id', $filters['parent_id']);
        }

        if (!empty($filters['system_category_id'])) {
            $query->where('system_category_id', $filters['system_category_id']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('name', 'LIKE', $keyword)
                ->orWhere('description', 'LIKE', $keyword)
            );
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'sort_order';
        $direction = 'ASC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['sort_order', 'created_at', 'id', 'updated_at', 'name'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}
