<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'owlroyalty_product_credits');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('royalty_external_id')->string(64);
        $table->column('product_external_id')->string(64);
        $table->column('bookpress_subsite_id')->string(128);
        $table->column('ceiling_price')->bigInteger()->defaultValue(0);
        $table->column('points_rate')->decimal(10, 4)->defaultValue('0.0100');
        $table->column('fixed_points')->integer()->defaultValue(0);
        $table->column('calculation_mode')->string(32)->defaultValue('rate');
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'royalty_external_id']);
        $table->index(['business_id', 'product_external_id']);
        $table->index(['royalty_external_id', 'product_external_id'])->unique();
        $table->index(['royalty_external_id', 'bookpress_subsite_id']);
        $table->index(['is_active']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'owlroyalty_product_credits';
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