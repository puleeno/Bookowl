<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_11_15_000001_media_library
 *
 * Media Library (kiểu WordPress) cho PrestoCMS.
 *
 * Trước migration này, MediaController chỉ quét `storage/uploads` (id = 0) hoặc
 * đọc `posts` với cột WP (`post_type`, `post_mime_type`, `post_date`) không tồn
 * tại trên schema thật (`type`, `created_at`, ...), nên danh sách media luôn rỗng
 * và không có bản ghi nào để agents đọc.
 *
 * `bow_media` là bảng canonical: mỗi dòng = 1 attachment. Cột bám WP
 * (`_wp_attached_file`, `_wp_attachment_metadata`, `_wp_attachment_image_alt`)
 * nhưng phẳng để truy vấn nhanh.
 *
 * - relative_path: đường dẫn tương đối trong thư mục uploads (2026/11/foo.jpg),
 *   unique để chống trùng;
 * - url / thumbnail_url: public URL tuyệt đối trên VPS/hosting;
 * - blogger_status / blogger_url / blogger_synced_at: trạng thái reupload ảnh
 *   lên Blogger do agents thực hiện (đồng bộ với agents dashboard).
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'media';

        if ($db->hasTable($table)) {
            return;
        }

        $db->query(
            "CREATE TABLE `{$table}` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `filename` VARCHAR(255) NOT NULL DEFAULT '',
                `relative_path` VARCHAR(500) NOT NULL DEFAULT '',
                `url` VARCHAR(1000) NOT NULL DEFAULT '',
                `thumbnail_url` VARCHAR(1000) NOT NULL DEFAULT '',
                `mime_type` VARCHAR(120) NOT NULL DEFAULT '',
                `size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `width` INT NOT NULL DEFAULT 0,
                `height` INT NOT NULL DEFAULT 0,
                `alt_text` VARCHAR(500) NOT NULL DEFAULT '',
                `caption` TEXT NULL,
                `description` TEXT NULL,
                `storage_driver` VARCHAR(40) NOT NULL DEFAULT 'local',
                `parent_id` BIGINT UNSIGNED NULL,
                `user_id` BIGINT UNSIGNED NULL,
                `blogger_status` ENUM('pending','uploaded','failed','skipped') NOT NULL DEFAULT 'pending',
                `blogger_url` VARCHAR(1000) NOT NULL DEFAULT '',
                `blogger_synced_at` DATETIME NULL,
                `meta` JSON NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `{$table}_relative_path_unique` (`relative_path`),
                KEY `{$table}_mime_type_index` (`mime_type`),
                KEY `{$table}_blogger_status_index` (`blogger_status`),
                KEY `{$table}_created_at_index` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'media';

        if (!$db->hasTable($table)) {
            return;
        }

        $db->query("DROP TABLE `{$table}`");
    }
};