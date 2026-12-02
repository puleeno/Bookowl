<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 002_link_title_to_master_product
 *
 * Liên kết bp_titles với pw_product_masters (master product / đầu sách chính
 * trong hệ thống BookCatalog). Một đầu sách trong kho (bp_titles) có thể tham
 * chiếu đến một master product qua product_master_external_id.
 *
 * Vì các lô sách cùng đầu sách đặt cùng ô, việc gán master product cho đầu sách
 * giúp quản lý vị trí sách liên được với danh mục sách chính của hệ thống.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'titles';
        if (!$db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);

        // Tham chiếu đến pw_product_masters.external_id (business-scoped unique).
        $schema->column('product_master_external_id')->string(64)->nullable();
        $schema->index(['business_id', 'product_master_external_id']);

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
            $schema->dropColumn('product_master_external_id');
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
