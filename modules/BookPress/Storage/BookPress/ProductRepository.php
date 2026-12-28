<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use Cycle\Database\Injection\Fragment;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class ProductRepository extends AbstractRepository implements ProductRepositoryInterface
{
    public function findById(string $businessId, string $productId, string $subsiteId = ''): ?array
    {
        // Lookup order: external_id (Nhanh ids / slugs), then — for numeric
        // slugs like /product/59164 — the internal id column.
        // When $subsiteId is given, subsite_id is the partition key (same
        // convention as search()/findByExternalRef()); fail-closed: rows with
        // a NULL/empty subsite_id never match.
        if ($this->db->hasTable($this->table('products'))) {
            $q = $this->db->select('*')
                ->from($this->table('products'))
                ->where('external_id', $productId);
            $q = $subsiteId !== '' ? $q->where('subsite_id', $subsiteId) : $q->where('business_id', $businessId);
            $row = $q->run()->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }

            if (ctype_digit($productId)) {
                $q = $this->db->select('*')
                    ->from($this->table('products'))
                    ->where('id', (int) $productId);
                $q = $subsiteId !== '' ? $q->where('subsite_id', $subsiteId) : $q->where('business_id', $businessId);
                $row = $q->run()->fetch();

                if ($row !== false) {
                    return $this->decoded($row);
                }
            }
        }

        // Fallback to bookpress_products (pre-unification installs only —
        // fresh installs no longer create the legacy table).
        if ($this->db->hasTable($this->table('bookpress_products'))) {
            $q = $this->db->select('*')
                ->from($this->table('bookpress_products'))
                ->where('external_id', $productId);
            $q = $subsiteId !== '' ? $q->where('subsite_id', $subsiteId) : $q->where('business_id', $businessId);
            $row = $q->run()->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }

            if (ctype_digit($productId)) {
                $q = $this->db->select('*')
                    ->from($this->table('bookpress_products'))
                    ->where('id', (int) $productId);
                $q = $subsiteId !== '' ? $q->where('subsite_id', $subsiteId) : $q->where('business_id', $businessId);
                $row = $q->run()->fetch();

                if ($row !== false) {
                    return $this->decoded($row);
                }
            }
        }

        return null;
    }

    public function findByExternalRef(string $businessId, string $subsiteId, string $externalRef): ?array
    {
        if ($this->db->hasTable($this->table('products'))) {
            $query = $this->db->select('*')
                ->from($this->table('products'))
                ->where('external_ref', $externalRef);
            // subsite_id is the partition key when provided; otherwise fall
            // back to business_id.
            if ($subsiteId !== '') {
                $query->where('subsite_id', $subsiteId);
            } else {
                $query->where('business_id', $businessId);
            }
            $row = $query->run()->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        }

        if ($this->db->hasTable($this->table('bookpress_products'))) {
            $query = $this->db->select('*')
                ->from($this->table('bookpress_products'))
                ->where('external_ref', $externalRef);
            if ($subsiteId !== '') {
                $query->where('subsite_id', $subsiteId);
            } else {
                $query->where('business_id', $businessId);
            }
            $row = $query->run()->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        }

        return null;
    }

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        // Try bow_products first
        if ($this->db->hasTable($this->table('products'))) {
            // Alias the products table so ORDER BY / selected columns stay
            // unambiguous when a category/tag filter joins a pivot table
            // (both carry created_at / id / business_id columns).
            $items = $this->applyFilters(
                $this->db->select(new Fragment('p.*'))->from($this->table('products') . ' AS p'),
                $businessId,
                $filters
            )->orderBy('p.' . $column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

            $totalRow = $this->applyFilters(
                $this->db->select('COUNT(*)')->from($this->table('products') . ' AS p'),
                $businessId,
                $filters
            )->run()->fetch();
            $total = is_array($totalRow) ? (int) (array_values($totalRow)[0] ?? 0) : (int) $totalRow;

            return ['items' => $this->rows($items), 'total' => $total];
        }

        if (!$this->db->hasTable($this->table('bookpress_products'))) {
            return ['items' => [], 'total' => 0];
        }

        $items = $this->applyFilters(
            $this->db->select(new Fragment('p.*'))->from($this->table('bookpress_products') . ' AS p'),
            $businessId,
            $filters
        )->orderBy('p.' . $column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

        $totalRow = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('bookpress_products') . ' AS p'),
            $businessId,
            $filters
        )->run()->fetch();
        $total = is_array($totalRow) ? (int) (array_values($totalRow)[0] ?? 0) : (int) $totalRow;

        return ['items' => $this->rows($items), 'total' => $total];
    }

    /**
     * Duplicate Nhanh external_ids within a subsite — two BookOwl products
     * linked to the same Nhanh id would clash on the next sync. Returns a map
     * of external_id => count for entries that appear more than once.
     *
     * @return array<string, int>
     */
    public function duplicateExternalIds(string $subsiteId): array
    {
        if ($subsiteId === '' || !$this->db->hasTable($this->table('products'))) {
            return [];
        }

        $rows = $this->db->select('external_id')
            ->from($this->table('products'))
            ->where('subsite_id', $subsiteId)
            ->run()
            ->fetchAll();

        $counts = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $extId = (string) ($row['external_id'] ?? '');
            if ($extId !== '') {
                $counts[$extId] = ($counts[$extId] ?? 0) + 1;
            }
        }

        return array_filter($counts, static fn (int $c): bool => $c > 1);
    }

    /**
     * Products of accounts owned by $ownerId — account-scoped audit queues.
     *
     * Joins bow_bookpress_owners on store_id (subsites.store_id →
     * owners.id, the1:1 key from migration010_split_bookpress_owners) so
     * ownership is enforced in the query itself
     * (bookpress_owners.owner_id === auth user_id); only applies to
     * the unified products table (the legacy table has no audit columns).
     *
     * @param array<string, mixed> $filters state (locked|pending|all), id, subsite_id, keyword, sort
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function searchForOwner(string $ownerId, array $filters, int $offset, int $size): array
    {
        if (!$this->db->hasTable($this->table('products'))) {
            return ['items' => [], 'total' => 0];
        }

        [$column, $direction] = $this->ordering($filters['sort'] ?? []);

        // Root / behalf access: ownerId === '' means "all owners" — skip the
        // owners join and scope by subsite_id only.
        $isRoot = $ownerId === '';

        if ($isRoot) {
            $items = $this->applyRootFilters(
                $this->db->select('*')->from($this->table('products')),
                $filters,
            )->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

            $totalRow = $this->applyRootFilters(
                $this->db->select('COUNT(*)')->from($this->table('products')),
                $filters,
            )->run()->fetch();

            $total = is_array($totalRow) ? (int) (array_values($totalRow)[0] ?? 0) : (int) $totalRow;

            return ['items' => $this->rows($items), 'total' => $total];
        }

        if (!$this->db->hasTable($this->table('bookpress_owners'))) {
            return ['items' => [], 'total' => 0];
        }

        $items = $this->applyOwnerFilters(
            $this->db->select('p.*')
                ->from($this->table('products') . ' AS p')
                ->join('INNER', $this->table('bookpress_owners'), 'st')
                ->on('st.id', 'p.store_id'),
            $ownerId,
            $filters,
        )->orderBy('p.' . $column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

        $totalRow = $this->applyOwnerFilters(
            $this->db->select('COUNT(*)')
                ->from($this->table('products') . ' AS p')
                ->join('INNER', $this->table('bookpress_owners'), 'st')
                ->on('st.id', 'p.store_id'),
            $ownerId,
            $filters,
        )->run()->fetch();

        $total = is_array($totalRow) ? (int) (array_values($totalRow)[0] ?? 0) : (int) $totalRow;

        return ['items' => $this->rows($items), 'total' => $total];
    }

    /**
     * Root/behalf filters: scope by subsite_id + state, no owner join.
     *
     * @param mixed $query
     * @param array<string, mixed> $filters
     */
    private function applyRootFilters($query, array $filters): mixed
    {
        if (!empty($filters['subsite_id'])) {
            $query->where('subsite_id', $filters['subsite_id']);
        }
        if (isset($filters['id'])) {
            $query->where('id', (int) $filters['id']);
        }
        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('name', 'LIKE', $keyword)
                ->orWhere('sku', 'LIKE', $keyword)
            );
        }

        return $this->applyState($query, (string) ($filters['state'] ?? ''), '');
    }

    /**
     * @param mixed $query
     * @param array<string, mixed> $filters
     */
    private function applyOwnerFilters($query, string $ownerId, array $filters): mixed
    {
        $query->where('st.owner_id', $ownerId);

        if (isset($filters['id'])) {
            $query->where('p.id', (int) $filters['id']);
        }

        if (!empty($filters['subsite_id'])) {
            $query->where('p.subsite_id', $filters['subsite_id']);
        }

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('p.name', 'LIKE', $keyword)
                ->orWhere('p.sku', 'LIKE', $keyword)
                ->orWhere('p.description', 'LIKE', $keyword)
            );
        }

        return $this->applyState($query, (string) ($filters['state'] ?? ''), 'p');
    }

    /**
     * Audit-queue state filters:
     *   locked  — status='locked' (failed import validation)
     *   pending — ai_audit=false AND manual_audit=false (awaiting audit)
     *   all     — the union of both
     *
     * @param mixed $query
     */
    private function applyState($query, string $state, string $alias = ''): mixed
    {
        $c = $alias === '' ? '' : $alias . '.';

        return match ($state) {
            'locked' => $query->where($c . 'status', 'locked'),
            'pending' => $query->where(fn ($q) => $q
                ->where($c . 'ai_audit', 0)
                ->where($c . 'manual_audit', 0)
            ),
            'all' => $query->where(fn ($q) => $q
                ->where($c . 'status', 'locked')
                ->orWhere(fn ($q2) => $q2
                    ->where($c . 'ai_audit', 0)
                    ->where($c . 'manual_audit', 0)
                )
            ),
            default => $query,
        };
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');
        if ($externalId === '') {
            $externalId = 'bp_prod_' . bin2hex(random_bytes(8));
        }

        $now = time();
        $source = (string) ($data['source'] ?? 'manual');
        $externalRef = (string) ($data['external_ref'] ?? '');
        $subsiteId = ($data['subsite_id'] ?? '') === '' ? null : (string) $data['subsite_id'];

        // Use bow_products if exists
        $useNewTable = $this->db->hasTable($this->table('products'));

        if ($useNewTable) {
            $existing = null;
            $byRef = null;
            if ($subsiteId !== null && $externalRef !== '') {
                $byRef = $this->db->select('id')
                    ->from($this->table('products'))
                    ->where('subsite_id', $subsiteId)
                    ->where('external_ref', $externalRef)
                    ->run()->fetch();
                $existing = $byRef;
            }
            if ($existing === false || $existing === null) {
                $q = $this->db->select('id')
                    ->from($this->table('products'))
                    ->where('external_id', $externalId);
                $q = $subsiteId !== null ? $q->where('subsite_id', $subsiteId) : $q->where('business_id', $businessId);
                $existing = $q->run()->fetch();
            }

            $values = [
                'business_id' => $businessId,
                'master_id' => isset($data['master_id']) ? (int) $data['master_id'] : null,
                'external_id' => $externalId,
                'store_id' => ($data['store_id'] ?? '') === '' ? null : (string) $data['store_id'],
                'subsite_id' => $subsiteId,
                'source' => $source,
                'external_ref' => $externalRef,
                'name' => (string) ($data['name'] ?? ''),
                'sku' => (string) ($data['sku'] ?? ''),
                'description' => (string) ($data['description'] ?? ''),
                'price' => array_key_exists('price', $data) && $data['price'] !== null ? (int) $data['price'] : 0,
                'sale_price' => array_key_exists('sale_price', $data) ? ($data['sale_price'] === null ? null : (int) $data['sale_price']) : null,
                'stock' => (int) ($data['stock'] ?? 0),
                'image' => (string) ($data['image'] ?? ''),
                'images' => $this->encode($data['images'] ?? []),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'payload' => $this->encode($data['payload'] ?? []),
                'updated_at' => $now,
            ];

            // Preserve explicit created_at when provided (imports/migrations).
            if (array_key_exists('created_at', $data) && $data['created_at'] !== null && $data['created_at'] !== '') {
                $values['created_at'] = (int) $data['created_at'];
            }

            // Preserve curated storefront fields on re-import unless explicitly set.
            $preserve = ['slug', 'category_id', 'system_category_id', 'is_deleted', 'status', 'ai_audit', 'manual_audit', 'validation_errors', 'deleted_at', 'deleted_by'];
            if ($existing !== false && $existing !== null) {
                foreach ($preserve as $field) {
                    if (array_key_exists($field, $data)) {
                        $values[$field] = $data[$field];
                    }
                }
                // Normalize smallint/bool flags for Postgres (smallint columns reject 't'/'f').
                foreach (['is_deleted', 'ai_audit', 'manual_audit'] as $flag) {
                    if (array_key_exists($flag, $values)) {
                        $values[$flag] = (int) ((bool) $values[$flag]);
                    }
                }
                if (array_key_exists('is_active', $values)) {
                    $values['is_active'] = (bool) $values['is_active'];
                }
                // Do not clobber curated name/description with empty sync payloads.
                foreach (['name', 'description', 'image', 'sku'] as $field) {
                    if (array_key_exists($field, $data) && trim((string) $data[$field]) === '') {
                        unset($values[$field]);
                    }
                }
                $id = $this->toInt((array) $existing, 'id');
                $this->db->update($this->table('products'), $values, ['id' => $id])->run();
                $values['id'] = $id;
            } else {
                $values['created_at'] = (int) ($values['created_at'] ?? $now);
                $values['slug'] = (string) ($data['slug'] ?? $externalId);
                $values['is_deleted'] = (int) ($data['is_deleted'] ?? 0);
                $values['status'] = (string) ($data['status'] ?? ((bool) ($values['is_active'] ?? true) ? 'active' : 'inactive'));
                $values['ai_audit'] = (int) ($data['ai_audit'] ?? 0);
                $values['manual_audit'] = (int) ($data['manual_audit'] ?? 0);
                $values['validation_errors'] = $this->encode($data['validation_errors'] ?? []);
                if (array_key_exists('category_id', $data)) $values['category_id'] = $data['category_id'];
                if (array_key_exists('system_category_id', $data)) $values['system_category_id'] = $data['system_category_id'];
                $result = $this->db->insert($this->table('products'))->values($values)->run();
                $values['id'] = (int) $result;
            }

            $values['images'] = $this->decode((string) ($values['images'] ?? '[]'));
            $values['payload'] = $this->decode((string) ($values['payload'] ?? '[]'));
            $values['validation_errors'] = $this->decode((string) ($values['validation_errors'] ?? '[]'));
            return $values;
        }

        // Legacy table (pre-unification).
        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'store_id' => ($data['store_id'] ?? '') === '' ? null : (string) $data['store_id'],
            'subsite_id' => $subsiteId,
            'external_ref' => $externalRef,
            'name' => (string) ($data['name'] ?? ''),
            'sku' => (string) ($data['sku'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'price' => array_key_exists('price', $data) && $data['price'] !== null ? (int) $data['price'] : 0,
            'sale_price' => array_key_exists('sale_price', $data) ? ($data['sale_price'] === null ? null : (int) $data['sale_price']) : null,
            'stock' => (int) ($data['stock'] ?? 0),
            'image' => ($data['image'] ?? '') === '' ? null : (string) $data['image'],
            'images' => $this->encode($data['images'] ?? []),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => $now,
        ];

        $q = $this->db->select('id')
            ->from($this->table('bookpress_products'))
            ->where('external_id', $externalId);
        $q = $subsiteId !== null ? $q->where('subsite_id', $subsiteId) : $q->where('business_id', $businessId);
        $existing = $q->run()->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_products'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt((array) $existing, 'id');
            $this->db->update($this->table('bookpress_products'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['images'] = $this->decode((string) ($values['images'] ?? '[]'));
        $values['payload'] = $this->decode((string) ($values['payload'] ?? '[]'));
        return $values;
    }

    public function delete(string $businessId, string $productId): bool
    {
        $this->syncCategories($businessId, $productId, []);
        $this->syncTags($businessId, $productId, []);

        if ($this->db->hasTable($this->table('products'))) {
            $result = $this->db->delete($this->table('products'))
                ->where('business_id', $businessId)
                ->where('external_id', $productId)
                ->run();
            if ($result > 0) {
                return true;
            }
        }

        if (!$this->db->hasTable($this->table('bookpress_products'))) {
            return false;
        }

        $result = $this->db->delete($this->table('bookpress_products'))
            ->where('business_id', $businessId)
            ->where('external_id', $productId)
            ->run();

        return $result > 0;
    }

    public function syncCategories(string $businessId, string $productId, array $categoryIds): void
    {
        $useNewTable = $this->db->hasTable($this->table('product_categories'));
        $pivotTable = $useNewTable ? 'product_categories' : 'bookpress_product_categories';

        $this->db->delete($this->table($pivotTable))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run();

        foreach (array_unique(array_map('strval', $categoryIds)) as $categoryId) {
            if ($categoryId === '') {
                continue;
            }

            $values = [
                'business_id' => $businessId,
                'product_id' => $productId,
                'category_id' => $categoryId,
            ];
            if ($useNewTable) {
                $values['created_at'] = time();
            }
            $this->db->insert($this->table($pivotTable))->values($values)->run();
        }
    }

    public function syncTags(string $businessId, string $productId, array $tagIds): void
    {
        $useNewTable = $this->db->hasTable($this->table('product_tags'));
        $pivotTable = $useNewTable ? 'product_tags' : 'bookpress_product_tags';

        $this->db->delete($this->table($pivotTable))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run();

        foreach (array_unique(array_map('strval', $tagIds)) as $tagId) {
            if ($tagId === '') {
                continue;
            }

            $values = [
                'business_id' => $businessId,
                'product_id' => $productId,
                'tag_id' => $tagId,
            ];
            if ($useNewTable) {
                $values['created_at'] = time();
            }
            $this->db->insert($this->table($pivotTable))->values($values)->run();
        }
    }

    public function getCategories(string $businessId, string $productId): array
    {
        $useNewTable = $this->db->hasTable($this->table('product_categories'));
        $pivotTable = $useNewTable ? 'product_categories' : 'bookpress_product_categories';

        $rows = $this->db->select('category_id')
            ->from($this->table($pivotTable))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run()
            ->fetchAll();

        $ids = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['category_id'])) {
                $ids[] = (string) $row['category_id'];
                continue;
            }
            if (is_object($row) && isset($row->category_id)) {
                $ids[] = (string) $row->category_id;
            }
        }

        return $ids;
    }

    public function getTags(string $businessId, string $productId): array
    {
        $useNewTable = $this->db->hasTable($this->table('product_tags'));
        $pivotTable = $useNewTable ? 'product_tags' : 'bookpress_product_tags';

        $rows = $this->db->select('tag_id')
            ->from($this->table($pivotTable))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run()
            ->fetchAll();

        $ids = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['tag_id'])) {
                $ids[] = (string) $row['tag_id'];
                continue;
            }
            if (is_object($row) && isset($row->tag_id)) {
                $ids[] = (string) $row->tag_id;
            }
        }

        return $ids;
    }

    public function categoriesOf(string $businessId, string $productId): array
    {
        $ids = $this->getCategories($businessId, $productId);
        if ($ids === []) {
            return [];
        }

        $rows = $this->db->select('*')
            ->from($this->table('bookpress_categories'))
            ->where('business_id', $businessId)
            ->run()
            ->fetchAll();

        return array_values(array_filter(
            $this->rows($rows),
            fn (array $c): bool => in_array($c['external_id'], $ids, true)
        ));
    }

    public function tagsOf(string $businessId, string $productId): array
    {
        $ids = $this->getTags($businessId, $productId);
        if ($ids === []) {
            return [];
        }

        $rows = $this->db->select('*')
            ->from($this->table('bookpress_tags'))
            ->where('business_id', $businessId)
            ->run()
            ->fetchAll();

        return array_values(array_filter(
            $this->rows($rows),
            fn (array $t): bool => in_array($t['external_id'], $ids, true)
        ));
    }

    public function countBySubsite(string $businessId, string $subsiteId): int
    {
        if ($this->db->hasTable($this->table('products'))) {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($this->table('products'))
                ->where('business_id', $businessId)
                ->where('subsite_id', $subsiteId)
                ->run()
                ->fetch();
        } elseif ($this->db->hasTable($this->table('bookpress_products'))) {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($this->table('bookpress_products'))
                ->where('business_id', $businessId)
                ->where('subsite_id', $subsiteId)
                ->run()
                ->fetch();
        } else {
            return 0;
        }

        if (is_array($row)) {
            return (int) ($row['cnt'] ?? $row['COUNT(*)'] ?? 0);
        }

        return 0;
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

        if (!empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        if (!empty($filters['external_ref'])) {
            $query->where('external_ref', $filters['external_ref']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        // Soft-deleted products (excluded Nhanh categories) stay stored
        // for order history but are hidden from listings/search by
        // default. Pass is_deleted explicitly (0/1) to filter either
        // way, or ''/'all' to list everything.
        if ($this->hasColumn($this->table('products'), 'is_deleted')) {
            if (!array_key_exists('is_deleted', $filters)) {
                $query->where('p.is_deleted', 0);
            } elseif ($filters['is_deleted'] !== '' && $filters['is_deleted'] !== 'all') {
                $query->where('p.is_deleted', (bool) $filters['is_deleted'] ? 1 : 0);
            }
        }

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('name', 'LIKE', $keyword)
                ->orWhere('sku', 'LIKE', $keyword)
                ->orWhere('description', 'LIKE', $keyword)
            );
        }

        // Narrow to products in a given BookPress category (by external_id).
        if (!empty($filters['category_id'])) {
            $pivot = $this->db->hasTable($this->table('product_categories'))
                ? 'product_categories'
                : 'bookpress_product_categories';
            $query->join('INNER', $this->table($pivot), 'pc')
                ->on('pc.product_id', 'external_id')
                ->where('pc.category_id', $filters['category_id'])
                ->where('pc.business_id', $businessId);
        }

        // Narrow to products carrying a given BookPress tag (by external_id).
        if (!empty($filters['tag_id'])) {
            $pivot = $this->db->hasTable($this->table('product_tags'))
                ? 'product_tags'
                : 'bookpress_product_tags';
            $query->join('INNER', $this->table($pivot), 'pt')
                ->on('pt.product_id', 'external_id')
                ->where('pt.tag_id', $filters['tag_id'])
                ->where('pt.business_id', $businessId);
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'name', 'price', 'stock'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}
