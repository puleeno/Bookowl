<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_inventory_tables
 *
 * Tạo bảng cho module Inventory:
 * - inventory_movements: phiếu nhập/xuất kho
 * - inventory_items: chi tiết sản phẩm trong phiếu
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->inventoryMovements($db, $prefix);
        $this->inventoryItems($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = ['inventory_items', 'inventory_movements'];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function inventoryMovements(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'inventory_movements';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('type')->integer()->defaultValue(1);
            $schema->column('supplier_id')->integer()->defaultValue(0);
            $schema->column('depot_id')->integer()->defaultValue(0);
            $schema->column('user_id')->integer()->defaultValue(0);
            $schema->column('warehouse_id')->integer()->defaultValue(0);
            $schema->column('total_amount')->bigInteger()->defaultValue(0);
            $schema->column('total_quantity')->integer()->defaultValue(0);
            $schema->column('note')->text()->nullable();
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['code']);
            $schema->index(['type']);
            $schema->index(['status']);
            $schema->save();
        }
    }

    private function inventoryItems(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'inventory_items';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('movement_id')->integer()->defaultValue(0);
            $schema->column('product_id')->integer()->defaultValue(0);
            $schema->column('product_code')->string(64)->defaultValue('');
            $schema->column('product_name')->string(255)->defaultValue('');
            $schema->column('quantity')->integer()->defaultValue(0);
            $schema->column('price')->bigInteger()->defaultValue(0);
            $schema->column('amount')->bigInteger()->defaultValue(0);
            $schema->column('unit')->string(32)->defaultValue('');
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['movement_id']);
            $schema->index(['product_id']);
            $schema->save();
        }
    }

    private function schema(DatabaseInterface $db, string $name): \Cycle\Database\Schema\AbstractTable
    {
        $table = $db->table($name);

        if (!$table instanceof Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
