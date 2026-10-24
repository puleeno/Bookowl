<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_identity_tables
 *
 * Tạo bảng cho module Identity:
 * - business_users: nhân viên doanh nghiệp
 *
 * Bảng `users` lõi do PrestoCMS sở hữu (root migration 2026_10_09_000001).
 * Module này không được tạo lại bảng đó: schema hai bên khác nhau (cột `role`
 * so với `role_name`) và migration nào chạy trước sẽ chiếm bảng, khiến
 * installer không tạo được tài khoản quản trị.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->businessUsers($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = ['business_users'];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function businessUsers(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'business_users';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('username')->string(100)->defaultValue('');
            $schema->column('full_name')->string(255)->defaultValue('');
            $schema->column('email')->string(128)->defaultValue('');
            $schema->column('mobile')->string(32)->defaultValue('');
            $schema->column('role_name')->string(50)->defaultValue('');
            $schema->column('depots')->text()->nullable();
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['username']);
            $schema->index(['mobile']);
            $schema->save();
        }
    }

    private function schema(DatabaseInterface $db, string $name): \Cycle\Database\Schema\AbstractTable
    {
        $table = $db->table($name);

        if (!$table instanceof Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
