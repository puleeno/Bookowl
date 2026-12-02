<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_facebook_connections');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('scope_type')->string(32)->defaultValue('account');
        $table->column('scope_id')->string(128);
        $table->column('app_id')->string(64)->nullable();
        $table->column('page_id')->string(64)->nullable();
        $table->column('page_name')->string(255)->nullable();
        $table->column('access_token')->text();
        $table->column('expires_at')->bigInteger()->nullable();
        $table->column('scopes')->text()->nullable();
        $table->column('status')->string(32)->defaultValue('active');
        $table->column('last_test_at')->bigInteger()->defaultValue(0);
        $table->column('last_test_ok')->boolean()->defaultValue(false);
        $table->column('last_test_message')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'scope_type', 'scope_id'])->unique();
        $table->index(['business_id', 'page_id']);
        $table->index(['business_id', 'status']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'bookpress_facebook_connections';
        if ($db->hasTable($full)) {
            $schema = $this->schema($db, $full);
            $schema->declareDropped();
            $schema->save();
        }
    }

    /**
     * @param non-empty-string $name
     */
    private function table(DatabaseInterface $db, string $prefix, string $name): AbstractTable
    {
        return $this->schema($db, $prefix . $name);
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
