<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_organization_tables
 *
 * Tạo bảng cho module Organization:
 * - departments: bộ phận / phòng ban
 * - depots: kho hàng / điểm bán
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->departments($db, $prefix);
        $this->depots($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = ['departments', 'depots'];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function departments(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'departments';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('name')->string(255)->defaultValue('');
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('parent_id')->integer()->defaultValue(0);
            $schema->column('level')->integer()->defaultValue(1);
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('sort_order')->integer()->defaultValue(0);
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['code']);
            $schema->index(['status']);
            $schema->save();
        }
    }

    private function depots(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'depots';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('name')->string(255)->defaultValue('');
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('type')->integer()->defaultValue(1);
            $schema->column('address')->text()->nullable();
            $schema->column('mobile')->string(32)->defaultValue('');
            $schema->column('email')->string(128)->defaultValue('');
            $schema->column('manager_id')->integer()->defaultValue(0);
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['code']);
            $schema->index(['status']);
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
