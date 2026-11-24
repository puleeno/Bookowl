<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_11_23_000001_user_collections
 *
 * Bộ sưu tập của người đọc (/collections): mỗi user có NHIỀU bộ sưu tập,
 * nhưng luôn có đúng MỘT bộ mặc định "Yêu thích" (is_default = 1) —
 * CollectionDataProvider không cho đổi tên / xoá bộ này.
 *
 * Sách trong bộ sưu tập chỉ lưu book_key (khoá sách đã có trên tủ sách
 * bow_user_books); tên/bìa được resolve lúc render từ tủ sách, nên không
 * nhân bản dữ liệu.
 *
 * - unique (user_id, name): tên bộ sưu tập là duy nhất trong 1 user;
 * - unique (collection_id, book_key): một cuốn chỉ xuất hiện 1 lần / bộ.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $collections = $prefix . 'collections';

        if (!$db->hasTable($collections)) {
            $db->query(
                "CREATE TABLE `{$collections}` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `name` VARCHAR(120) NOT NULL DEFAULT '',
                    `is_default` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `{$collections}_user_name_unique` (`user_id`, `name`),
                    KEY `{$collections}_user_default_index` (`user_id`, `is_default`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        $items = $prefix . 'collection_items';

        if (!$db->hasTable($items)) {
            $db->query(
                "CREATE TABLE `{$items}` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `collection_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `book_key` VARCHAR(191) NOT NULL DEFAULT '',
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `{$items}_collection_book_unique` (`collection_id`, `book_key`),
                    KEY `{$items}_collection_index` (`collection_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = [$prefix . 'collection_items', $prefix . 'collections'];

        foreach ($tables as $table) {
            if ($db->hasTable($table)) {
                $db->query("DROP TABLE `{$table}`");
            }
        }
    }
};