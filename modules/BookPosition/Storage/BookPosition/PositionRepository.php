<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Storage\BookPosition;

use PrestoWorld\Modules\BookPosition\Contracts\PositionRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Patterns\Tree\WarehouseTreeBuilder;

final class PositionRepository extends AbstractRepository implements PositionRepositoryInterface
{
    /* =================================================================== */
    /* Warehouses (kho vật lý)                                             */
    /* =================================================================== */

    /**
     * @param array{code?: string, name?: string, type?: string, is_active?: string, is_default?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function searchWarehouses(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array
    {
        $offset = max(0, $offset);
        $limit = max(1, min(200, $limit));

        $query = $this->db->select('*')->from($this->table('warehouses'))->where('business_id', $businessId);
        if (!empty($filters['code'])) {
            $query->where('code', (string) $filters['code']);
        }
        if (!empty($filters['name'])) {
            $query->where('name', 'LIKE', '%' . (string) $filters['name'] . '%');
        }
        if (!empty($filters['type'])) {
            $query->where('type', (string) $filters['type']);
        }
        if (!empty($filters['is_active'])) {
            $query->where('is_active', (string) $filters['is_active'] === 'true' ? 1 : 0);
        }
        if (!empty($filters['is_default'])) {
            $query->where('is_default', (string) $filters['is_default'] === 'true' ? 1 : 0);
        }

        $count = clone $query;
        $items = $query->orderBy('code', 'ASC')->offset($offset)->limit($limit)->run()->fetchAll();

        return ['items' => $this->rows($items), 'total' => (int) $count->count()];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWarehouseById(string $businessId, string $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('warehouses'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function saveWarehouse(string $businessId, array $data): array
    {
        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            throw new \InvalidArgumentException('code (mã kho) là bắt buộc.');
        }

        $now = time();
        $values = [
            'business_id' => $businessId,
            'code' => $code,
            'name' => $data['name'] ?? null,
            'type' => (string) ($data['type'] ?? 'warehouse'),
            'address' => $data['address'] ?? null,
            'contact_name' => $data['contact_name'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'is_active' => (int) ($data['is_active'] ?? true),
            'is_default' => (int) ($data['is_default'] ?? false),
            'metadata' => $data['metadata'] ?? null,
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('warehouses'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run()
            ->fetch();

        if ($existing === false) {
            $id = $this->uuid();
            $this->db->insert($this->table('warehouses'))
                ->values(['id' => $id, 'created_at' => $now] + $values)
                ->run();
            $values['id'] = $id;
            $values['created_at'] = $now;
        } else {
            $id = $this->strId($existing);
            $this->db->update($this->table('warehouses'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        return $values;
    }

    public function deleteWarehouse(string $businessId, string $id): bool
    {
        $result = $this->db->delete($this->table('warehouses'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run();

        return $result > 0;
    }

    /* =================================================================== */
    /* Shelves (kệ)                                                        */
    /* =================================================================== */

    /**
     * @param array{warehouse_id?: string, code?: string, name?: string, is_active?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function searchShelves(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array
    {
        $offset = max(0, $offset);
        $limit = max(1, min(200, $limit));

        $query = $this->db->select('*')->from($this->table('shelves'))->where('business_id', $businessId);
        if (!empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', (string) $filters['warehouse_id']);
        }
        if (!empty($filters['code'])) {
            $query->where('code', (string) $filters['code']);
        }
        if (!empty($filters['name'])) {
            $query->where('name', 'LIKE', '%' . (string) $filters['name'] . '%');
        }
        if (!empty($filters['is_active'])) {
            $query->where('is_active', (string) $filters['is_active'] === 'true' ? 1 : 0);
        }

        $count = clone $query;
        $items = $query->orderBy('code', 'ASC')->offset($offset)->limit($limit)->run()->fetchAll();

        return ['items' => $this->rows($items), 'total' => (int) $count->count()];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findShelfById(string $businessId, string $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('shelves'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function saveShelf(string $businessId, array $data): array
    {
        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            throw new \InvalidArgumentException('code (mã kệ) là bắt buộc.');
        }

        $warehouseId = trim((string) ($data['warehouse_id'] ?? ''));
        if ($warehouseId === '') {
            throw new \InvalidArgumentException('warehouse_id (mã kho) là bắt buộc.');
        }

        $now = time();
        $values = [
            'business_id' => $businessId,
            'warehouse_id' => $warehouseId,
            'code' => $code,
            'name' => $data['name'] ?? null,
            'capacity' => (int) ($data['capacity'] ?? 0),
            'is_active' => (int) ($data['is_active'] ?? true),
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('shelves'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run()
            ->fetch();

        if ($existing === false) {
            $id = $this->uuid();
            $this->db->insert($this->table('shelves'))
                ->values(['id' => $id, 'created_at' => $now] + $values)
                ->run();
            $values['id'] = $id;
            $values['created_at'] = $now;
        } else {
            $id = $this->strId($existing);
            $this->db->update($this->table('shelves'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        return $values;
    }

    public function deleteShelf(string $businessId, string $id): bool
    {
        $result = $this->db->delete($this->table('shelves'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run();

        return $result > 0;
    }

    /* =================================================================== */
    /* Positions (ô kệ)                                                    */
    /* =================================================================== */

    /**
     * @param array{code?: string, shelf?: string, warehouse?: string, warehouse_id?: string, shelf_id?: string, status?: string, inventory_location_id?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array
    {
        $offset = max(0, $offset);
        $limit = max(1, min(200, $limit));

        $query = $this->db->select('*')->from($this->table('positions'))->where('business_id', $businessId);
        if (!empty($filters['code'])) {
            $query->where('code', (string) $filters['code']);
        }
        if (!empty($filters['shelf'])) {
            $query->where('shelf', (string) $filters['shelf']);
        }
        if (!empty($filters['warehouse'])) {
            $query->where('warehouse', (string) $filters['warehouse']);
        }
        if (!empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', (string) $filters['warehouse_id']);
        }
        if (!empty($filters['shelf_id'])) {
            $query->where('shelf_id', (string) $filters['shelf_id']);
        }
        if (!empty($filters['inventory_location_id'])) {
            $query->where('inventory_location_id', (string) $filters['inventory_location_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        $count = clone $query;
        $items = $query->orderBy('code', 'ASC')->offset($offset)->limit($limit)->run()->fetchAll();

        return ['items' => $this->rows($items), 'total' => (int) $count->count()];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $businessId, string $code): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('positions'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByInventoryLocation(string $businessId, string $inventoryLocationId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('positions'))
            ->where('business_id', $businessId)
            ->where('inventory_location_id', $inventoryLocationId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('positions'))
            ->where('business_id', $businessId)
            ->orderBy('code', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /**
     * Lấy vị trí theo cấp bậc (warehouse → shelf → position) cho Composite Pattern.
     *
     * @return list<array<string, mixed>>
     */
    public function getTree(string $businessId): array
    {
        $warehouses = $this->searchWarehouses($businessId, [], 0, 1000)['items'] ?? [];
        $shelves = $this->searchShelves($businessId, [], 0, 1000)['items'] ?? [];
        $positions = $this->all($businessId);

        $builder = new WarehouseTreeBuilder($this);
        $trees = $builder->build($warehouses, $shelves, $positions);

        return array_map(fn ($tree) => $tree->jsonSerialize(), $trees);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array
    {
        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            throw new \InvalidArgumentException('code (mã ô) là bắt buộc.');
        }

        $now = time();
        $values = [
            'business_id' => $businessId,
            'code' => $code,
            'shelf' => $data['shelf'] ?? null,
            'row' => $data['row'] ?? null,
            'column_' => $data['column_'] ?? $data['column'] ?? null,
            'warehouse' => $data['warehouse'] ?? null,
            'warehouse_id' => $data['warehouse_id'] ?? null,
            'shelf_id' => $data['shelf_id'] ?? null,
            'capacity' => (int) ($data['capacity'] ?? 0),
            'inventory_location_id' => $this->scopeValue($data['inventory_location_id'] ?? ''),
            'status' => (string) ($data['status'] ?? 'active'),
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('positions'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run()
            ->fetch();

        if ($existing === false) {
            $id = $this->uuid();
            $this->db->insert($this->table('positions'))
                ->values(['id' => $id, 'created_at' => $now] + $values)
                ->run();
            $values['id'] = $id;
            $values['created_at'] = $now;
        } else {
            $id = $this->strId($existing);
            $this->db->update($this->table('positions'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        return $values;
    }

    public function delete(string $businessId, string $code): bool
    {
        $result = $this->db->delete($this->table('positions'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run();

        return $result > 0;
    }
}
