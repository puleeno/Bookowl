<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 004_multi_level_warehouse_shelf_position
 *
 * Thiết kế cấp bậc kho linh động theo yêu cầu cửa hàng online có nhiều kho vật lý:
 *
 *   subsite (business_id) → kho vật lý (bp_warehouses) → kệ (bp_shelves) → ô (bp_positions)
 *
 * Áp dụng Composite Pattern: mỗi node trong cây (warehouse, shelf, position) có thể
 * quản lý các node con, hỗ trợ truy vấn tồn kho theo từng cấp bậc.
 *
 * Bảng mới:
 *  - bp_warehouses: kho vật lý, thuộc subsite (business_id)
 *  - bp_shelves:    kệ, thuộc warehouse
 *
 * Cập nhật bp_positions: thêm warehouse_id, shelf_id để liên kết vào cây cấp bậc.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->warehouses($db, $prefix);
        $this->shelves($db, $prefix);
        $this->updatePositions($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        // Xóa cột mới trên positions trước (vì có thể tham chiếu shelves/warehouses).
        $positions = $prefix . 'positions';
        if ($db->hasTable($positions)) {
            $schema = $this->schema($db, $positions);
            try {
                $schema->dropColumn('warehouse_id');
                $schema->dropColumn('shelf_id');
            } catch (\Throwable) {
                // Bỏ qua nếu driver không hỗ trợ dropColumn.
            }
            $schema->save();
        }

        foreach (['bp_shelves', 'bp_warehouses'] as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    /**
     * Kho vật lý (warehouse), cấp cao nhất trong cây vị trí, thuộc subsite.
     */
    private function warehouses(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'warehouses';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false);
        $schema->column('business_id')->string(64); // subsite_id
        $schema->column('code')->string(64); // mã kho, vd: WH-01
        $schema->column('name')->string(255); // tên kho
        $schema->column('type')->string(32)->defaultValue('warehouse'); // warehouse | store | dropship | virtual
        $schema->column('address')->text()->nullable(); // JSON
        $schema->column('contact_name')->string(255)->nullable();
        $schema->column('contact_phone')->string(32)->nullable();
        $schema->column('contact_email')->string(128)->nullable();
        $schema->column('is_active')->boolean()->defaultValue(true);
        $schema->column('is_default')->boolean()->defaultValue(false);
        $schema->column('metadata')->text()->nullable(); // JSON
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'code'])->unique();
        $schema->index(['business_id', 'type']);
        $schema->index(['business_id', 'is_active']);
        $schema->index(['business_id', 'is_default']);
        $schema->save();
    }

    /**
     * Kệ (shelf), thuộc một warehouse, chứa các ô (position).
     */
    private function shelves(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'shelves';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false);
        $schema->column('business_id')->string(64); // subsite_id
        $schema->column('warehouse_id')->string(36); // tham chiếu bp_warehouses.id
        $schema->column('code')->string(64); // mã kệ, vd: SH-A
        $schema->column('name')->string(255); // tên kệ
        $schema->column('capacity')->integer()->defaultValue(0); // số ô tối đa
        $schema->column('is_active')->boolean()->defaultValue(true);
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'code'])->unique();
        $schema->index(['business_id', 'warehouse_id']);
        $schema->index(['business_id', 'is_active']);
        $schema->save();
    }

    /**
     * Cập nhật bp_positions: thêm warehouse_id, shelf_id để liên kết vào cây cấp bậc.
     * Giữ nguyên cột cũ (shelf, row, column_, warehouse) để tương thích ngược.
     */
    private function updatePositions(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'positions';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('warehouse_id')->string(36)->nullable(); // tham chiếu bp_warehouses.id
        $schema->column('shelf_id')->string(36)->nullable(); // tham chiếu bp_shelves.id
        $schema->index(['business_id', 'warehouse_id']);
        $schema->index(['business_id', 'shelf_id']);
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
