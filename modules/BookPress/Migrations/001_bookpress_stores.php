<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_stores');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('owner_id')->string(64);
        $table->column('store_name')->string(500);
        $table->column('slug')->string(200);
        $table->column('slogan')->string(500)->defaultValue('');
        $table->column('description')->longText()->nullable();
        $table->column('logo')->string(500)->nullable();
        $table->column('banner')->string(500)->nullable();
        $table->column('theme')->string(50)->defaultValue('amber');
        $table->column('rating')->integer()->defaultValue(0);
        $table->column('reviews_count')->bigInteger()->defaultValue(0);
        $table->column('followers_count')->bigInteger()->defaultValue(0);
        $table->column('sales_count')->bigInteger()->defaultValue(0);
        $table->column('location')->string(255)->nullable();
        $table->column('phone')->string(50)->nullable();
        $table->column('email')->string(255)->nullable();
        $table->column('status')->string(32)->defaultValue('draft');
        $table->column('verified_at')->bigInteger()->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'slug']);
        $table->index(['business_id', 'owner_id']);
        $table->index(['business_id', 'status']);
        $table->index(['business_id', 'theme']);
        $table->index(['business_id', 'sales_count']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'bookpress_stores';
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
