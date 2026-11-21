<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_11_21_000002_book_tokens
 *
 * Token sở hữu sách — "token đi theo cuốn sách vĩnh viễn":
 *
 * - bow_book_tokens: mỗi cuốn sách (book_key) có đúng MỘT token vĩnh viễn.
 *   Daemon (book-tokens:work) tạo token từ đơn hàng thành công, và LUÂN
 *   CHUYỂN owner_user_id sang người mua kế tiếp khi đơn mới chứa sách đó
 *   được xử lý — token không bao giờ bị xoá, chỉ đổi chủ.
 *     · owner_user_id = 0  → sách đã bán, chờ chủ mới từ đơn hàng tiếp theo;
 *     · source_order_id   → đơn hàng mới nhất đã tác động lên token (bảo vệ
 *       xử lý out-of-order: job cũ không được ghi đè đơn mới hơn);
 *     · unique(book_key)  → một cuốn = một token (mô hình tủ sách theo tên).
 *
 * - bow_book_token_orders: cờ claim mỗi đơn hàng — đơn thành công được
 *   enqueue đúng một lần (idempotent); processed_at = job đã xử lý xong.
 *   Job lỗi quá thử sẽ tự retry qua queue; xem lại bằng cách xoá claim.
 *
 * Chỉ sách đã có token mới được pass (bán lại) — BookshelfDataProvider
 * kiểm tra bow_book_tokens trước khi cho listing.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $tokens = $prefix . 'book_tokens';
        if (!$db->hasTable($tokens)) {
            $db->query(
                "CREATE TABLE `{$tokens}` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `token` VARCHAR(64) NOT NULL,
                    `book_key` VARCHAR(191) NOT NULL,
                    `owner_user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `minted_order_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `minted_user_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `source_order_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `{$tokens}_token_unique` (`token`),
                    UNIQUE KEY `{$tokens}_book_key_unique` (`book_key`),
                    KEY `{$tokens}_owner_index` (`owner_user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        $claims = $prefix . 'book_token_orders';
        if (!$db->hasTable($claims)) {
            $db->query(
                "CREATE TABLE `{$claims}` (
                    `order_id` BIGINT UNSIGNED NOT NULL,
                    `enqueued_at` DATETIME NOT NULL,
                    `processed_at` DATETIME NULL,
                    PRIMARY KEY (`order_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach ([$prefix . 'book_token_orders', $prefix . 'book_tokens'] as $table) {
            if ($db->hasTable($table)) {
                $db->query("DROP TABLE `{$table}`");
            }
        }
    }
};
