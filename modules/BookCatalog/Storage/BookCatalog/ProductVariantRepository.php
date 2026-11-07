<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Storage\BookCatalog;

use Cycle\Database\Query\SelectQuery;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Storage\AbstractRepository;

final class ProductVariantRepository extends AbstractRepository implements ProductVariantRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }

        $query = $this->applyFilters(
            $this->db->select('*')->from($table),
            $businessId,
            $filters,
        );

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

        $total = $this->applyFilters(
            $this->db->select('*')->from($table),
            $businessId,
            $filters,
        )->count();

        return [
            'items' => $this->rows($items),
            'total' => $total,
        ];
    }

    public function find(string $businessId, string $externalId): ?array
    {
        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }
        $row = $this->db->select('*')->from($table)
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findBySku(string $businessId, string $sku): ?array
    {
        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }
        $row = $this->db->select('*')->from($table)
            ->where('business_id', $businessId)
            ->where('sku', $sku)
            ->run()->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByMaster(string $businessId, string $masterExternalId): array
    {
        $masterRepo = new ProductMasterRepository($this->db, $this->prefix);
        $master = $masterRepo->find($businessId, $masterExternalId);
        if (!$master) {
            return [];
        }

        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }
        $rows = $this->db->select('*')->from($table)
            ->where('business_id', $businessId)
            ->where('master_id', $master['id'])
            ->orderBy('edition', 'ASC')
            ->run()->fetchAll();

        return $this->rows($rows);
    }

    public function findDefaultByMaster(string $businessId, string $masterExternalId): ?array
    {
        $variants = $this->findByMaster($businessId, $masterExternalId);
        foreach ($variants as $variant) {
            if (!empty($variant['is_default'])) {
                return $variant;
            }
        }

        return $variants[0] ?? null;
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');
        if ($externalId === '') {
            $externalId = 'var_' . bin2hex(random_bytes(8));
        }
        $now = time();

        $masterRepo = new ProductMasterRepository($this->db, $this->prefix);
        $masterExternal = (string) ($data['master_external_id'] ?? '');
        $masterId = $data['master_id'] ?? null;
        if (!$masterId && $masterExternal !== '') {
            $master = $masterRepo->find($businessId, $masterExternal);
            $masterId = $master['id'] ?? null;
        }
        if (!$masterId) {
            throw new \InvalidArgumentException('master_id required');
        }

        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'master_id' => (int) $masterId,
            'sku' => (string) ($data['sku'] ?? ''),
            'barcode' => $data['barcode'] ?? null,
            'edition' => (int) ($data['edition'] ?? 1),
            'edition_name' => $data['edition_name'] ?? null,
            'publication_year' => $data['publication_year'] ?? null,
            'publisher' => $data['publisher'] ?? null,
            'print_run' => $data['print_run'] ?? null,
            'print_date' => $data['print_date'] ?? null,
            'cover_price' => (int) ($data['cover_price'] ?? 0),
            'wholesale_price' => (int) ($data['wholesale_price'] ?? 0),
            'cost_price' => (int) ($data['cost_price'] ?? 0),
            'currency' => (string) ($data['currency'] ?? 'VND'),
            'stock_on_hand' => (int) ($data['stock_on_hand'] ?? 0),
            'stock_reserved' => (int) ($data['stock_reserved'] ?? 0),
            'stock_available' => (int) ($data['stock_available'] ?? 0),
            'reorder_point' => (int) ($data['reorder_point'] ?? 0),
            'reorder_qty' => (int) ($data['reorder_qty'] ?? 0),
            'location' => $data['location'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
            'supplier_sku' => $data['supplier_sku'] ?? null,
            'weight' => $data['weight'] ?? null,
            'dimensions' => $data['dimensions'] ?? null,
            'cover_image' => $data['cover_image'] ?? null,
            'status' => (string) ($data['status'] ?? 'active'),
            'is_default' => (bool) ($data['is_default'] ?? false),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
            'ai_audit' => (bool) ($data['ai_audit'] ?? false),
            'manual_audit' => (bool) ($data['manual_audit'] ?? false),
        ];

        $existing = $this->db->select('id')->from($table)
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()->fetch();

        if ($existing === false) {
            $result = $this->db->insert($table)->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $existing = (array) $existing;
            $id = $this->int($existing, 'id');
            $this->db->update($table, $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }
        $result = $this->db->delete($table)
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run();

        return $result > 0;
    }

    public function getChannelProducts(string $businessId, string $variantExternalId): array
    {
        $variant = $this->find($businessId, $variantExternalId);
        if (!$variant) {
            return [];
        }

        $rows = $this->db->select('*')->from($this->table('channel_products'))
            ->where('business_id', $businessId)
            ->where('variant_id', $variant['id'])
            ->run()->fetchAll();

        return $this->rows($rows);
    }

    public function updateStock(string $businessId, string $externalId, int $quantity, string $operation = 'add'): array
    {
        $variant = $this->find($businessId, $externalId);
        if (!$variant) {
            throw new \InvalidArgumentException("Variant not found: $externalId");
        }
        $currentOnHand = (int) ($variant['stock_on_hand'] ?? 0);
        if ($operation === 'add') {
            $newOnHand = $currentOnHand + $quantity;
        } elseif ($operation === 'subtract') {
            $newOnHand = max(0, $currentOnHand - $quantity);
        } else {
            $newOnHand = max(0, $quantity);
        }
        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }
        $this->db->update($table, ['stock_on_hand' => $newOnHand, 'updated_at' => time()], ['business_id' => $businessId, 'external_id' => $externalId])->run();
        return $this->find($businessId, $externalId) ?? [];
    }

    public function reserveStock(string $businessId, string $externalId, int $quantity): array
    {
        $variant = $this->find($businessId, $externalId);
        if (!$variant) {
            throw new \InvalidArgumentException("Variant not found: $externalId");
        }
        $currentAvailable = (int) ($variant['stock_available'] ?? 0);
        if ($currentAvailable < $quantity) {
            throw new \RuntimeException("Insufficient stock: available $currentAvailable");
        }
        $newReserved = (int) ($variant['stock_reserved'] ?? 0) + $quantity;
        $newAvailable = $currentAvailable - $quantity;
        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }
        $this->db->update($table, ['stock_reserved' => $newReserved, 'stock_available' => $newAvailable, 'updated_at' => time()], ['business_id' => $businessId, 'external_id' => $externalId])->run();
        return $this->find($businessId, $externalId) ?? [];
    }

    public function releaseStock(string $businessId, string $externalId, int $quantity): array
    {
        $variant = $this->find($businessId, $externalId);
        if (!$variant) {
            throw new \InvalidArgumentException("Variant not found: $externalId");
        }
        $currentReserved = (int) ($variant['stock_reserved'] ?? 0);
        $currentAvailable = (int) ($variant['stock_available'] ?? 0);
        $newReserved = max(0, $currentReserved - $quantity);
        $newAvailable = $currentAvailable + min($quantity, $currentReserved);
        $table = $this->table('product_master_variations');
        if (!$this->db->hasTable($table)) {
            $table = $this->table('product_variants');
        }
        $this->db->update($table, ['stock_reserved' => $newReserved, 'stock_available' => $newAvailable, 'updated_at' => time()], ['business_id' => $businessId, 'external_id' => $externalId])->run();
        return $this->find($businessId, $externalId) ?? [];
    }
}
