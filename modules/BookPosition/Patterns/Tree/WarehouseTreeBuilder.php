<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Patterns\Tree;

use PrestoWorld\Modules\BookPosition\Contracts\PositionRepositoryInterface;

/**
 * Composite Pattern Builder: xây dựng cây kho (warehouse > shelf > position)
 * từ dữ liệu flat đã truy xuất từ cơ sở dữ liệu.
 */
final class WarehouseTreeBuilder
{
    public function __construct(
        protected PositionRepositoryInterface $positionRepo,
    ) {}

    /**
     * Xây dựng cây kho cho một subsite (business_id).
     *
     * @param list<array<string, mixed>> $warehouses
     * @param list<array<string, mixed>> $shelves
     * @param list<array<string, mixed>> $positions
     * @return list<WarehouseTree>
     */
    public function build(array $warehouses, array $shelves, array $positions): array
    {
        // Index positions by shelf_id and warehouse_id.
        $positionsByShelf = [];
        $positionsByWarehouse = [];
        foreach ($positions as $pos) {
            $shelfId = (string) ($pos['shelf_id'] ?? '');
            $warehouseId = (string) ($pos['warehouse_id'] ?? '');
            if ($shelfId !== '') {
                $positionsByShelf[$shelfId][] = $pos;
            } elseif ($warehouseId !== '') {
                $positionsByWarehouse[$warehouseId][] = $pos;
            }
        }

        // Index shelves by warehouse_id.
        $shelvesByWarehouse = [];
        foreach ($shelves as $shelf) {
            $shelvesByWarehouse[(string) ($shelf['warehouse_id'] ?? '')][] = $shelf;
        }

        $trees = [];
        foreach ($warehouses as $warehouse) {
            $warehouseId = (string) ($warehouse['id'] ?? '');
            $warehouseNode = new WarehouseTree($warehouse);

            // Thêm shelves vào warehouse.
            foreach ($shelvesByWarehouse[$warehouseId] ?? [] as $shelf) {
                $shelfNode = new WarehouseTree($shelf);

                // Thêm positions vào shelf.
                foreach ($positionsByShelf[(string) ($shelf['id'] ?? '')] ?? [] as $pos) {
                    $shelfNode->addChild(new WarehouseTree($pos));
                }

                $warehouseNode->addChild($shelfNode);
            }

            // Thêm positions trực tiếp vào warehouse (nếu không có shelf_id).
            foreach ($positionsByWarehouse[$warehouseId] ?? [] as $pos) {
                $warehouseNode->addChild(new WarehouseTree($pos));
            }

            $trees[] = $warehouseNode;
        }

        return $trees;
    }
}
