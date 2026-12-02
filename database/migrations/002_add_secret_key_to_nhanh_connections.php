<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

/**
 * 002_add_secret_key_to_nhanh_connections
 *
 * Persist Nhanh.vn app secret key per scope (encrypted at rest via SecretVault)
 * so the connection can re-exchange/refresh tokens without requiring the user
 * to re-enter the secret on every save.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'nhanh_connections';
        if (!$db->hasTable($name)) {
            return;
        }

        $table = $this->schema($db, $name);
        if (!$table->hasColumn('secret_key')) {
            $table->column('secret_key')->text()->nullable();
            $table->save();
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'nhanh_connections';
        if (!$db->hasTable($name)) {
            return;
        }

        $table = $this->schema($db, $name);
        if ($table->hasColumn('secret_key')) {
            $table->dropColumn('secret_key');
            $table->save();
        }
    }

    /**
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
