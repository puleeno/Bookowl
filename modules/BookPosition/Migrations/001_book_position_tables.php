<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_book_position_tables
 *
 * Bảng của module BookPosition (quản lý vị trí đặt sách trong kho):
 *
 *  - bp_positions         ô trên kệ, mỗi ô gắn nhãn mã code (vd: A-01-05).
 *  - bp_titles            đầu sách: nhóm theo tên sách + tác giả + NXB + năm
 *                         xuất bản = 1 đầu sách. Mỗi đầu sách gán 1 mã ô (position_code).
 *  - bp_book_copies       từng quyển sách/lô sách, tham chiếu đến đầu sách.
 *                         Vì vị trí nằm trên đầu sách → các lô cùng đầu sách đặt cùng ô.
 *
 * PK là UUID string (VARCHAR 36) — chuẩn mới của hệ thống.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->positions($db, $prefix);
        $this->titles($db, $prefix);
        $this->bookCopies($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = [
            'bp_book_copies',
            'bp_titles',
            'bp_positions',
        ];

        foreach ($tables as $name) {
            $db->execute('DROP TABLE IF EXISTS ' . $prefix . $name);
        }
    }

    /**
     * Ô trên kệ (vị trí đặt sách). Mã code là nhãn quản lý (vd: A-01-05).
     */
    private function positions(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'positions';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false);
        $schema->column('business_id')->string(64);
        $schema->column('code')->string(64); // nhãn ô, vd: A-01-05 (unique trong business)
        $schema->column('shelf')->string(100)->nullable(); // tên kệ
        $schema->column('row')->string(50)->nullable(); // hàng
        $schema->column('column_')->string(50)->nullable(); // cột
        $schema->column('warehouse')->string(100)->nullable(); // tên kho
        $schema->column('capacity')->integer()->defaultValue(0); // sức chứa tối đa
        $schema->column('status')->string(16)->defaultValue('active'); // active | inactive
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'code'])->unique();
        $schema->index(['business_id', 'warehouse']);
        $schema->index(['business_id', 'status']);
        $schema->save();
    }

    /**
     * Đầu sách: nhóm theo tên sách + tác giả + nhà xuất bản + năm xuất bản
     * = 1 đầu sách. position_code là ô kệ lưu toàn bộ lô sách của đầu sách này.
     */
    private function titles(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'titles';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false);
        $schema->column('business_id')->string(64);
        $schema->column('title')->string(255); // tên sách
        $schema->column('author')->string(255); // tác giả
        $schema->column('publisher')->string(255); // nhà xuất bản
        $schema->column('publication_year')->integer()->nullable(); // năm xuất bản
        $schema->column('title_code')->string(64)->nullable(); // mã đầu sách (tự sinh nếu trống)
        $schema->column('position_code')->string(64)->nullable(); // mã ô kệ đặt sách (tham chiếu bp_positions.code)
        $schema->column('status')->string(16)->defaultValue('active'); // active | inactive
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        // Ràng buộc: 1 tổ hợp (tên + tác giả + NXB + năm) = 1 đầu sách duy nhất.
        // Dùng title_code (sinh từ 4 trường) làm unique key thay vì composite index quá dài.
        $schema->index(['business_id', 'title_code'])->unique();
        $schema->index(['business_id', 'position_code']);
        $schema->index(['business_id', 'status']);
        $schema->save();
    }

    /**
     * Từng quyển sách / lô sách. Tham chiếu title_id → vị trí được kế thừa từ đầu sách.
     */
    private function bookCopies(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'book_copies';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false);
        $schema->column('business_id')->string(64);
        $schema->column('title_id')->string(36); // tham chiếu bp_titles.id
        $schema->column('copy_code')->string(64); // mã quyển (barcode), unique trong business
        $schema->column('condition')->string(32)->defaultValue(''); // tình trạng (mới/cũ/hỏng...)
        $schema->column('status')->string(16)->defaultValue('available'); // available | borrowed | lost | reserved
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'copy_code'])->unique();
        $schema->index(['business_id', 'title_id']);
        $schema->index(['business_id', 'status']);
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
