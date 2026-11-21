<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_11_20_000001_user_bookshelf
 *
 * Tủ sách của tôi (/bookshelf): mỗi cuốn sách user đã mua thành một dòng
 * trên tủ sách, cho phép chấm sao (đánh giá cuốn đã đọc) và "pass" (bán lại).
 *
 * - status: owned (chưa pass) | listed (đang pass) | sold (đã bán);
 * - rating: 0 = chưa đánh giá, 1-5 = số sao;
 * - unique (user_id, book_key) — mỗi cuốn chỉ nằm trên tủ sách một lần;
 * - listed_at / sold_at đánh dấu thời điểm pass / bán để BookPress hiển thị
 *   badge "Đã mua" khi giao dịch hoàn tất.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'user_books';

        if ($db->hasTable($table)) {
            return;
        }

        $db->query(
            "CREATE TABLE `{$table}` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `book_key` VARCHAR(191) NOT NULL DEFAULT '',
                `rating` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `status` VARCHAR(20) NOT NULL DEFAULT 'owned',
                `listed_at` DATETIME NULL,
                `sold_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `{$table}_user_book_unique` (`user_id`, `book_key`),
                KEY `{$table}_status_index` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'user_books';

        if (!$db->hasTable($table)) {
            return;
        }

        $db->query("DROP TABLE `{$table}`");
    }
};
