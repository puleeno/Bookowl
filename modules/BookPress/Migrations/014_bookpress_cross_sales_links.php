<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

/**
 * Cross-sales links between BookPress subsites.
 *
 * Links a product on one subsite (source) to a product on another subsite
 * (target) so that stock is kept in sync across both bookpress sites.
 *
 * Example: bookowl sells "Nghĩ giàu làm giàu" → stock decreases on bookowl
 * AND on cheephub (the linked target product). Works in both directions
 * depending on sync_direction.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'bookpress_cross_sales_links';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $this->table($db, $prefix, 'bookpress_cross_sales_links');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('source_subsite_id')->string(128);
        $table->column('source_product_external_id')->string(64);
        $table->column('target_subsite_id')->string(128);
        $table->column('target_product_external_id')->string(64);
        $table->column('sync_direction')->string(32)->defaultValue('both');
        $table->column('status')->string(32)->defaultValue('active');
        $table->column('notes')->text()->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'source_subsite_id', 'source_product_external_id']);
        $table->index(['business_id', 'target_subsite_id', 'target_product_external_id']);
        $table->index(['business_id', 'status']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'bookpress_cross_sales_links';
        if ($db->hasTable($name)) {
            $schema = $this->schema($db, $name);
            $schema->declareDropped();
            $schema->save();
        }
    }

    private function table(DatabaseInterface $db, string $prefix, string $name): AbstractTable
    {
        return $this->schema($db, $prefix . $name);
    }

    private function schema(DatabaseInterface $db, string $name): AbstractTable
    {
        $table = $db->table($name);

        if (!$table instanceof \Cycle\Database\Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
