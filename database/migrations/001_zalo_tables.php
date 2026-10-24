<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_zalo_tables
 *
 * Tạo bảng cho module ZaloBusiness:
 * - zalo_oa: tài khoản Official Account Zalo
 * - zalo_quotas: hạn mức nhắn tin Zalo OA
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->zaloOa($db, $prefix);
        $this->zaloQuotas($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = ['zalo_quotas', 'zalo_oa'];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function zaloOa(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'zalo_oa';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('oa_id')->string(64)->defaultValue('');
            $schema->column('name')->string(255)->defaultValue('');
            $schema->column('app_id')->string(64)->defaultValue('');
            $schema->column('secret_key')->string(255)->defaultValue('');
            $schema->column('access_token')->text()->nullable();
            $schema->column('refresh_token')->text()->nullable();
            $schema->column('expires_at')->bigInteger()->defaultValue(0);
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['oa_id']);
            $schema->save();
        }
    }

    private function zaloQuotas(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'zalo_quotas';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('oa_id')->string(64)->defaultValue('');
            $schema->column('date')->string(16)->defaultValue('');
            $schema->column('total')->integer()->defaultValue(0);
            $schema->column('used')->integer()->defaultValue(0);
            $schema->column('remaining')->integer()->defaultValue(0);
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->index(['business_id']);
            $schema->index(['oa_id']);
            $schema->index(['date']);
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
