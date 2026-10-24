<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_themes');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('store_id')->string(64)->nullable();
        $table->column('name')->string(100);
        $table->column('label')->string(255);
        $table->column('type')->string(32)->defaultValue('storefront');
        $table->column('slug')->string(100);
        $table->column('config')->text()->nullable();
        $table->column('is_active')->boolean()->defaultValue(false);
        $table->column('set_as_default_at')->bigInteger()->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'store_id']);
        $table->index(['business_id', 'slug']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'bookpress_themes';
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
     * DatabaseInterface only promises TableInterface, but schema editing lives on the
     * concrete Cycle Table — fail loudly if the runtime instance is anything else.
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
