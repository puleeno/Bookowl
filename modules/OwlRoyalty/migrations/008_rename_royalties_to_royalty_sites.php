<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 008_rename_royalties_to_royalty_sites
 *
 * Đổi tên bow_owlroyalty_royalties → bow_royalty_sites cho khớp cách gọi trong
 * module OwlRoyalty (cùng hệ với bow_royalty_... của module này).
 *
 * Chỉ đổi tên — cấu trúc và dữ liệu giữ nguyên, nên:
 *   - bow_owlroyalty_linked_sites không bị ảnh hưởng vì nó nối sang chương
 *     trình royalty qua royalty_external_id (chuỗi), không có foreign key;
 *   - 001_owlroyalty_royalties KHÔNG đổi tên file: migration đã nằm trong
 *     ledger theo tên file, đổi tên sẽ làm nó chạy lại từ đầu.
 *
 * ALTER TABLE ... RENAME TO ... chạy được trên cả MySQL lẫn SQLite nên test
 * không phải tự dựng bảng theo tên mới.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->rename($db, $prefix . 'owlroyalty_royalties', $prefix . 'royalty_sites');
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $this->rename($db, $prefix . 'royalty_sites', $prefix . 'owlroyalty_royalties');
    }

    private function rename(DatabaseInterface $db, string $from, string $to): void
    {
        // Idempotent: đã đổi tên rồi (hoặc migration mới tạo) thì bỏ qua.
        if (!$db->hasTable($from) || $db->hasTable($to)) {
            return;
        }

        $db->execute(sprintf('ALTER TABLE `%s` RENAME TO `%s`', $from, $to));
    }
};
