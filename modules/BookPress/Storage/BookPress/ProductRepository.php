<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class ProductRepository extends AbstractRepository implements ProductRepositoryInterface
{
    public function findById(string $businessId, string $productId): ?array
    {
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
        $total = is_array($totalRow) ? (int) ($totalRow['COUNT(*)'] ?? $totalRow[0] ?? 0) : (int) $totalRow;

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

        $result = $this->db->delete($this->table('bookpress_products'))
            ->where('business_id', $businessId)
            ->where('external_id', $productId)
            ->run();

        return $result > 0;
    }

    public function syncCategories(string $businessId, string $productId, array $categoryIds): void
    {
        $this->db->delete($this->table('bookpress_product_categories'))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run();

        foreach (array_unique(array_map('strval', $categoryIds)) as $categoryId) {
            if ($categoryId === '') {
                continue;
            }

            $this->db->insert($this->table('bookpress_product_categories'))->values([
                'business_id' => $businessId,
                'product_id' => $productId,
                'category_id' => $categoryId,
            ])->run();
        }
    }

    public function syncTags(string $businessId, string $productId, array $tagIds): void
    {
        $this->db->delete($this->table('bookpress_product_tags'))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run();

        foreach (array_unique(array_map('strval', $tagIds)) as $tagId) {
            if ($tagId === '') {
                continue;
            }

            $this->db->insert($this->table('bookpress_product_tags'))->values([
                'business_id' => $businessId,
                'product_id' => $productId,
                'tag_id' => $tagId,
            ])->run();
        }
    }

    public function categoriesOf(string $businessId, string $productId): array
    {
        $categoryIds = $this->categoryIdsOf($businessId, $productId);
        if ($categoryIds === []) {
            return [];
        }

        $rows = $this->db->select('*')
            ->from($this->table('bookpress_categories'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $this->subsiteOfProduct($businessId, $productId))
            ->run()
            ->fetchAll();

        return array_values(array_filter(
            $this->rows($rows),
            fn (array $c): bool => in_array($c['external_id'], $categoryIds, true)
        ));
    }

    public function tagsOf(string $businessId, string $productId): array
    {
        $tagIds = $this->tagIdsOf($businessId, $productId);
        if ($tagIds === []) {
            return [];
        }

        $rows = $this->db->select('*')
            ->from($this->table('bookpress_tags'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $this->subsiteOfProduct($businessId, $productId))
            ->run()
            ->fetchAll();

        return array_values(array_filter(
            $this->rows($rows),
            fn (array $t): bool => in_array($t['external_id'], $tagIds, true)
        ));
    }

    /**
     * @return list<string>
     */
    private function categoryIdsOf(string $businessId, string $productId): array
    {
        $rows = $this->db->select('category_id')
            ->from($this->table('bookpress_product_categories'))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run()
            ->fetchAll();

        return array_column((array) $rows, 'category_id');
    }

    /**
     * @return list<string>
     */
    private function tagIdsOf(string $businessId, string $productId): array
    {
        $rows = $this->db->select('tag_id')
            ->from($this->table('bookpress_product_tags'))
            ->where('business_id', $businessId)
            ->where('product_id', $productId)
            ->run()
            ->fetchAll();

        return array_column((array) $rows, 'tag_id');
    }

    private function subsiteOfProduct(string $businessId, string $productId): string
    {
        $product = $this->findById($businessId, $productId);
        return (string) ($product['subsite_id'] ?? '');
    }

    private function applyFilters($query, string $businessId, array $filters): mixed
    {
        $query->where('business_id', $businessId);

        if (!empty($filters['subsite_id'])) {
            $query->where('subsite_id', $filters['subsite_id']);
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
            $query->join($this->table('bookpress_product_categories'), 'pc')
                ->on('pc.product_id', 'external_id')
                ->where('pc.category_id', $filters['category_id'])
                ->where('pc.business_id', $businessId);
        }

        // Narrow to products carrying a given BookPress tag (by external_id).
        if (!empty($filters['tag_id'])) {
            $query->join($this->table('bookpress_product_tags'), 'pt')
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
