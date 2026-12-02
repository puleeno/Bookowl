<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 002_link_title_to_product
 *
 * Liên kết bp_titles với bow_products (sản phẩm BookPress). Một đầu sách trong
 * kho (bp_titles) có thể tham chiếu đến một sản phẩm BookPress qua
 * product_external_id. Vì bow_products đã liên kết với master product
 * (pw_product_masters), việc gán bow_products cho đầu sách giúp quản lý vị trí
 * sách liên được với danh mục sách chính của hệ thống mà không cần trùng lắp
 * dữ liệu master.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'titles';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);

        // Tham chiếu đến bow_products.external_id (business-scoped unique).
        $schema->column('product_external_id')->string(64)->nullable();
        $schema->index(['business_id', 'product_external_id']);

        $schema->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'titles';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        // SQLite/MySQL: xóa cột nếu hỗ trợ, nếu không thì bỏ qua.
        try {
            $schema->dropColumn('product_external_id');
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
