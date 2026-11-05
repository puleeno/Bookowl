<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class ProductRepository extends AbstractRepository implements ProductRepositoryInterface
{
    public function findById(string $businessId, string $productId): ?array
    {
        // Try bow_products first (new structure)
        $row = $this->db->select('*')
            ->from($this->table('products'))
            ->where('business_id', $businessId)
            ->where('external_id', $productId)
            ->run()
            ->fetch();

        if ($row !== false) {
            return $this->decoded($row);
        }

        // Fallback to bookpress_products for backward compatibility
        $row = $this->db->select('*')
            ->from($this->table('bookpress_products'))
            ->where('business_id', $businessId)
            ->where('external_id', $productId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByExternalRef(string $businessId, string $subsiteId, string $externalRef): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('products'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('external_ref', $externalRef)
            ->run()
            ->fetch();

        if ($row !== false) {
            return $this->decoded($row);
        }

        $row = $this->db->select('*')
            ->from($this->table('bookpress_products'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('external_ref', $externalRef)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        // Try bow_products first
        if ($this->db->hasTable($this->table('products'))) {
            $items = $this->applyFilters(
                $this->db->select('*')->from($this->table('products')),
                $businessId,
                $filters
            )->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

            $totalRow = $this->applyFilters(
                $this->db->select('COUNT(*)')->from($this->table('products')),
                $businessId,
                $filters
            )->run()->fetch();
            $total = is_array($totalRow) ? (int) ($totalRow['COUNT(*)'] ?? $totalRow[0] ?? 0) : (int) $totalRow;

            return ['items' => $this->rows($items), 'total' => $total];
        }

        $items = $this->applyFilters(
            $this->db->select('*')->from($this->table('bookpress_products')),
            $businessId,
            $filters
        )->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

        $totalRow = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('bookpress_products')),
            $businessId,
            $filters
        )->run()->fetch();
        $total = is_array($totalRow) ? (int) ($totalRow['COUNT(*)'] ?? $totalRow[0 ?? 0] ?? 0) : (int) $totalRow;

        return ['items' => $this->rows($items), 'total' => $total];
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

        // Use bow_products if exists
        $useNewTable = $this->db->hasTable($this->table('products'));

        if ($useNewTable) {
            $values = [
                'business_id' => $businessId,
                'master_id' => isset($data['master_id']) ? (int) $data['master_id'] : null,
                'external_id' => $externalId,
                'store_id' => ($data['store_id'] ?? '') === '' ? null : (string) $data['store_id'],
                'subsite_id' => ($data['subsite_id'] ?? '') === '' ? null : (string) $data['subsite_id'],
                'source' => $source,
                'external_ref' => $externalRef === '' ? null : $externalRef,
                'name' => (string) ($data['name'] ?? ''),
                'slug' => (string) ($data['slug'] ?? $this->slugify((string) ($data['name'] ?? ''))),
                'sku' => ($data['sku'] ?? '') === '' ? null : (string) $data['sku'],
                'description' => ($data['description'] ?? '') === '' ? null : (string) $data['description'],
                'description_short' => ($data['description_short'] ?? '') === '' ? null : (string) $data['description_short'],
                'price' => (int) ($data['price'] ?? 0),
                'sale_price' => ($data['sale_price'] ?? null) === null || $data['sale_price'] === '' ? null : (int) $data['sale_price'],
                'cost_price' => ($data['cost_price'] ?? null) === null || $data['cost_price'] === '' ? null : (int) $data['cost_price'],
                'currency' => (string) ($data['currency'] ?? 'VND'),
                'stock' => (int) ($data['stock'] ?? 0),
                'stock_on_hand' => (int) ($data['stock_on_hand'] ?? ($data['stock'] ?? 0)),
                'stock_reserved' => (int) ($data['stock_reserved'] ?? 0),
                'stock_available' => (int) ($data['stock_available'] ?? ($data['stock'] ?? 0)),
                'image' => ($data['image'] ?? '') === '' ? null : (string) $data['image'],
                'images' => $this->encode($data['images'] ?? []),
                'brand_id' => isset($data['brand_id']) ? (int) $data['brand_id'] : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'status' => (string) ($data['status'] ?? (($data['is_active'] ?? true) ? 'active' : 'inactive')),
                'payload' => $this->encode($data['payload'] ?? []),
                'created_at' => (int) ($data['created_at'] ?? $now),
                'updated_at' => $now,
            ];

            $existing = $this->db->select('id')
                ->from($this->table('products'))
                ->where('business_id', $businessId)
                ->where('external_id', $externalId)
                ->run()
                ->fetch();

            if ($existing === false) {
                $result = $this->db->insert($this->table('products'))->values($values)->run();
                $values['id'] = (int) $result;
            } else {
                $id = $this->toInt($existing, 'id');
                $this->db->update($this->table('products'), $values, ['id' => $id])->run();
                $values['id'] = $id;
            }

            $values['images'] = $this->decode($values['images']);
            $values['payload'] = $this->decode($values['payload']);
            return $values;
        }

        // Fallback to old table
        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'store_id' => (string) ($data['store_id'] ?? ''),
            'subsite_id' => (string) ($data['subsite_id'] ?? ''),
            'source' => $source,
            'external_ref' => $externalRef === '' ? null : $externalRef,
            'name' => (string) ($data['name'] ?? ''),
            'slug' => (string) ($data['slug'] ?? $this->slugify((string) ($data['name'] ?? ''))),
            'sku' => ($data['sku'] ?? '') === '' ? null : (string) $data['sku'],
            'description' => ($data['description'] ?? '') === '' ? null : (string) $data['description'],
            'price' => (int) ($data['price'] ?? 0),
            'sale_price' => ($data['sale_price'] ?? null) === null ? null : (int) $data['sale_price'],
            'stock' => (int) ($data['stock'] ?? 0),
            'image' => ($data['image'] ?? '') === '' ? null : (string) $data['image'],
            'images' => $this->encode($data['images'] ?? []),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_products'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_products'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_products'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['images'] = $this->decode($values['images']);
        $values['payload'] = $this->decode($values['payload']);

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

    public function countBySubsite(string $businessId, string $subsiteId): int
    {
        if ($this->db->hasTable($this->table('products'))) {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($this->table('products'))
                ->where('business_id', $businessId)
                ->where('subsite_id', $subsiteId)
                ->run()
                ->fetch();
        } else {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($this->table('bookpress_products'))
                ->where('business_id', $businessId)
                ->where('subsite_id', $subsiteId)
                ->run()
                ->fetch();
        }

        if (is_array($row)) {
            return (int) ($row['cnt'] ?? $row['COUNT(*)'] ?? 0);
        }

        return 0;
    }

    private function slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? $value;
        $value = trim($value, '-');

        return $value === '' ? 'product' : $value;
    }
}
