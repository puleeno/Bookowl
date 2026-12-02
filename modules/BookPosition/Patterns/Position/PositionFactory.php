<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Patterns\Position;

/**
 * Factory Pattern: tạo đối tượng vị trí kho theo loại (warehouse / shelf / position).
 * Giúp mở rộng loại vị trí mới mà không cần sửa code existing.
 */
enum PositionType: string
{
    case WAREHOUSE = 'warehouse';
    case SHELF = 'shelf';
    case POSITION = 'position';
}

final class PositionFactory
{
    /**
     * Tạo mảng dữ liệu mẫu cho loại vị trí.
     *
     * @param PositionType $type
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function create(PositionType $type, array $data = []): array
    {
        $base = [
            'business_id' => $data['business_id'] ?? '',
            'code' => $data['code'] ?? '',
            'name' => $data['name'] ?? '',
            'status' => $data['status'] ?? 'active',
            'is_active' => $data['is_active'] ?? true,
            'created_at' => time(),
            'updated_at' => time(),
        ];

        return match ($type) {
            PositionType::WAREHOUSE => array_merge($base, [
                'type' => $data['type'] ?? 'warehouse',
                'address' => $data['address'] ?? null,
                'contact_name' => $data['contact_name'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'contact_email' => $data['contact_email'] ?? null,
                'is_default' => $data['is_default'] ?? false,
                'metadata' => $data['metadata'] ?? null,
            ]),
            PositionType::SHELF => array_merge($base, [
                'warehouse_id' => $data['warehouse_id'] ?? '',
                'capacity' => (int) ($data['capacity'] ?? 0),
            ]),
            PositionType::POSITION => array_merge($base, [
                'warehouse_id' => $data['warehouse_id'] ?? '',
                'shelf_id' => $data['shelf_id'] ?? '',
                'shelf' => $data['shelf'] ?? null,
                'row' => $data['row'] ?? null,
                'column_' => $data['column_'] ?? null,
                'warehouse' => $data['warehouse'] ?? null,
                'capacity' => (int) ($data['capacity'] ?? 0),
                'inventory_location_id' => $data['inventory_location_id'] ?? '',
            ]),
        };
    }
}
