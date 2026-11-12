<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'owlroyalty_gifts');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('royalty_external_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('title')->string(500);
        $table->column('description')->longText()->nullable();
        $table->column('image')->string(500)->nullable();
        $table->column('points_cost')->bigInteger()->defaultValue(0);
        $table->column('stock')->integer()->defaultValue(-1);
        $table->column('max_per_customer')->integer()->defaultValue(1);
        $table->column('type')->string(32)->defaultValue('physical');
        $table->column('meta')->text()->nullable();
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('sort_order')->integer()->defaultValue(0);
        $table->column('available_from')->bigInteger()->nullable();
        $table->column('available_until')->bigInteger()->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'royalty_external_id']);
        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['royalty_external_id', 'is_active']);
        $table->index(['sort_order']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'owlroyalty_gifts';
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