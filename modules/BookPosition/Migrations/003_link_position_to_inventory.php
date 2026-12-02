<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 003_link_position_to_inventory
 *
 * Liên kết ô kệ BookPosition (bp_positions) với kho hàng Inventory (pw_locations).
 * Mỗi ô kệ có thể tham chiếu đến một location trong hệ thống Inventory qua
 * inventory_location_id (pw_locations.external_id). Điều này cho phép quản lý
 * tồn kho, điều chỉnh hàng hoá tại từng ô sử dụng StockRepository của module Inventory.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'positions';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);

        // Tham chiếu đến pw_locations.external_id (business-scoped unique).
        $schema->column('inventory_location_id')->string(64)->nullable();
        $schema->index(['business_id', 'inventory_location_id']);

        $schema->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'positions';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        try {
            $schema->dropColumn('inventory_location_id');
        } catch (\Throwable) {
            // Bỏ qua nếu driver không hỗ trợ dropColumn.
        }
        $schema->save();
    }

    private function schema(DatabaseInterface $db, string $name): AbstractTable
    {
        assert($name !== '');
        $table = $db->table($name);

        if (!$table instanceof Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
