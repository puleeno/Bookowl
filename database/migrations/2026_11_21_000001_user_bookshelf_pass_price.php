<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_11_21_000001_user_bookshelf_pass_price
 *
 * Giá mong muốn (desired price) khi user "Pass lại" một cuốn sách:
 *
 * - pass_price = 0 nghĩa là chưa từng đặt giá (hiện giá bìa làm gợi ý);
 * - khi status chuyển sang 'listed', pass_price lưu giá user nhập;
 * - khi 'owned' (huỷ pass) giữ nguyên giá gần nhất để nhập lại nhanh;
 * - khi 'sold' giữ giá đã chốt — BookPress hiển thị badge "Đã mua"
 *   kèm mức giá bán.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'user_books';
        if (!$db->hasTable($table)) {
            return;
        }

        $tableObj = $db->table($table);
        if (!$tableObj instanceof Table) {
            return;
        }

        $schema = $tableObj->getSchema();
        if (!$schema->hasColumn('pass_price')) {
            $schema->column('pass_price')->bigInteger()->defaultValue(0);
            $schema->save();
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'user_books';
        if (!$db->hasTable($table)) {
            return;
        }

        $tableObj = $db->table($table);
        if (!$tableObj instanceof Table) {
            return;
        }

        $schema = $tableObj->getSchema();
        if ($schema->hasColumn('pass_price')) {
            $schema->dropColumn('pass_price');
            $schema->save();
        }
    }
};
