<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Contracts;

/**
 * Ô trên kệ (bp_positions) — vị trí đặt sách, mỗi ô gắn nhãn mã code.
 * Hỗ trợ mô hình cấp bậc: business_id → warehouse → shelf → position (Composite Pattern).
 */
interface PositionRepositoryInterface
{
    /* =================================================================== */
    /* Warehouses (kho vật lý)                                             */
    /* =================================================================== */

    /**
     * @param array{code?: string, name?: string, type?: string, is_active?: string, is_default?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function searchWarehouses(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findWarehouseById(string $businessId, string $id): ?array;

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function saveWarehouse(string $businessId, array $data): array;

    public function deleteWarehouse(string $businessId, string $id): bool;

    /* =================================================================== */
    /* Shelves (kệ)                                                        */
    /* =================================================================== */

    /**
     * @param array{warehouse_id?: string, code?: string, name?: string, is_active?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function searchShelves(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findShelfById(string $businessId, string $id): ?array;

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function saveShelf(string $businessId, array $data): array;

    public function deleteShelf(string $businessId, string $id): bool;

    /* =================================================================== */
    /* Positions (ô kệ)                                                    */
    /* =================================================================== */

    /**
     * @param array{code?: string, shelf?: string, warehouse?: string, warehouse_id?: string, shelf_id?: string, status?: string, inventory_location_id?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $businessId, string $code): ?array;

    /**
     * Tìm ô kệ theo inventory_location_id (liên kết với pw_locations.external_id).
     *
     * @return array<string, mixed>|null
     */
    public function findByInventoryLocation(string $businessId, string $inventoryLocationId): ?array;

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array;

    /**
     * Lấy vị trí theo cấp bậc (warehouse → shelf → position) cho Composite Pattern.
     *
     * @return list<array<string, mixed>>
     */
    public function getTree(string $businessId): array;

    /**
     * Upsert theo code. Bắt buộc: code.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $code): bool;
}
