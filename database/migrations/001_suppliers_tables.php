<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_suppliers_tables
 *
 * Tạo bảng cho module Suppliers:
 * - suppliers: nhà cung cấp
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->suppliers($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = ['suppliers'];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function suppliers(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'suppliers';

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
            $schema->column('mobile')->string(32)->defaultValue('');
            $schema->column('email')->string(128)->defaultValue('');
            $schema->column('address')->text()->nullable();
            $schema->column('tax_code')->string(64)->defaultValue('');
            $schema->column('type_id')->integer()->defaultValue(1);
            $schema->column('personal_id')->string(64)->defaultValue('');
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('bank')->text()->nullable();
            $schema->column('note')->text()->nullable();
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
