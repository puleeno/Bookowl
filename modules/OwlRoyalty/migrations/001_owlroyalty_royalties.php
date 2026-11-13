<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'owlroyalty_royalties');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('owner_id')->string(64);
        $table->column('subsite_id')->string(128);
        $table->column('slug')->string(200);
        $table->column('title')->string(500);
        $table->column('description')->longText()->nullable();
        $table->column('currency_label')->string(50)->defaultValue('xu');
        $table->column('currency_symbol')->string(10)->defaultValue('xu');
        $table->column('points_per_currency')->integer()->defaultValue(1000);
        $table->column('min_redemption_points')->integer()->defaultValue(1000);
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('config')->text()->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'owner_id']);
        $table->index(['business_id', 'subsite_id']);
        $table->index(['business_id', 'slug']);
        $table->index(['business_id', 'is_active']);
        $table->index(['subsite_id']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'owlroyalty_royalties';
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