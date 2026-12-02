<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_nhanh_connections
 *
 * Per-scope Nhanh.vn API credentials owned by the NhanhDataConnector
 * module. Each row binds one scope (a Bookowl user account, or the
 * site-wide global scope) to the Nhanh app/business credentials used for
 * syncing into that scope's partition.
 *
 * access_token is stored encrypted by SecretVault (enc:v1:... prefix).
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->schema($db, $prefix . 'nhanh_connections');
        $table->primary('id');
        $table->column('scope_type')->string(16)->defaultValue('account');
        $table->column('scope_id')->string(64)->defaultValue('');
        $table->column('business_id')->string(64)->defaultValue('');
        $table->column('app_id')->string(64)->defaultValue('');
        $table->column('access_token')->text()->nullable();
        $table->column('status')->string(16)->defaultValue('active');
        $table->column('last_test_at')->bigInteger()->defaultValue(0);
        $table->column('last_sync_at')->bigInteger()->defaultValue(0);
        $table->column('settings')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);
        $table->index(['scope_type', 'scope_id'])->unique();
        $table->index(['business_id']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'nhanh_connections';

        if ($db->hasTable($name)) {
            $schema = $this->schema($db, $name);
            $schema->declareDropped();
            $schema->save();
        }
    }

    /**
     * DatabaseInterface only promises TableInterface, but schema editing lives
     * on the concrete Cycle Table — fail loudly otherwise.
     *
     * @param non-empty-string $name
     */
    private function schema(DatabaseInterface $db, string $name): AbstractTable
    {
        $table = $db->table($name);

        if (!$table instanceof \Cycle\Database\Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
