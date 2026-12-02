<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 005_rename_product_master_external_id_to_product_external_id
 *
 * Đổi tên cột product_master_external_id → product_external_id trên bp_titles
 * để liên kết với bow_products (BookPress) thay vì pw_product_masters
 * (BookCatalog master). Vì bow_products đã liên kết với master product, việc
 * liên kết trực tiếp với bow_products tránh trùng lắp dữ liệu và đơn giản hóa
 * truy vấn.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'titles';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);

        // Thêm cột mới product_external_id (nullable).
        $schema->column('product_external_id')->string(64)->nullable();
        $schema->index(['business_id', 'product_external_id']);

        $schema->save();

        // Sao chép dữ liệu từ cột cũ sang cột mới (nếu có).
        try {
            $rows = $db->select('*')->from($table)->run()->fetchAll();

            foreach ((array) $rows as $row) {
                $row = (array) $row;
                $id = $row['id'] ?? null;
                $extId = $row['product_master_external_id'] ?? null;
                if ($id !== null && $extId !== null && $extId !== '') {
                    $db->update($table, ['product_external_id' => $extId], ['id' => $id])->run();
                }
            }
        } catch (\Throwable) {
            // Bỏ qua nếu driver không hỗ trợ sao chép dữ liệu.
        }

        // Xóa cột cũ (nếu driver hỗ trợ).
        try {
            $schema = $this->schema($db, $table);
            $schema->dropColumn('product_master_external_id');
            $schema->save();
        } catch (\Throwable) {
            // Bỏ qua nếu driver không hỗ trợ dropColumn.
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'titles';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);

        // Khôi phục cột cũ product_master_external_id.
        try {
            $schema->column('product_master_external_id')->string(64)->nullable();
            $schema->index(['business_id', 'product_master_external_id']);
            $schema->save();
        } catch (\Throwable) {
            // Bỏ qua nếu driver không hỗ trợ addColumn.
        }

        // Sao chép dữ liệu ngược lại.
        try {
            $rows = $db->select('*')->from($table)->run()->fetchAll();

            foreach ((array) $rows as $row) {
                $row = (array) $row;
                $id = $row['id'] ?? null;
                $extId = $row['product_external_id'] ?? null;
                if ($id !== null && $extId !== null && $extId !== '') {
                    $db->update($table, ['product_master_external_id' => $extId], ['id' => $id])->run();
                }
            }
        } catch (\Throwable) {
            // Bỏ qua.
        }

        // Xóa cột mới.
        try {
            $schema = $this->schema($db, $table);
            $schema->dropColumn('product_external_id');
            $schema->save();
        } catch (\Throwable) {
            // Bỏ qua nếu driver không hỗ trợ dropColumn.
        }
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
