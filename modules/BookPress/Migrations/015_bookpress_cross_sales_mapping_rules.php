<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

/**
 * Cross-sales mapping rules.
 *
 * Configurable rules that drive auto-linking between subsites.
 * Example: "cheephub products whose name contains '(BOL)' → link to bookowl
 * product matched by SKU, sync both ways".
 *
 * Rules are scoped by business_id so each account controls its own mapping.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'bookpress_cross_sales_mapping_rules';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $this->table($db, $prefix, 'bookpress_cross_sales_mapping_rules');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('source_subsite_id')->string(128);
        $table->column('target_subsite_id')->string(128);
        $table->column('source_match_field')->string(32)->defaultValue('name');   // name, sku, external_ref
        $table->column('source_match_pattern')->text();                            // '(BOL)', regex, etc.
        $table->column('source_match_operator')->string(32)->defaultValue('contains'); // contains, equals, starts_with
        $table->column('target_match_field')->string(32)->defaultValue('sku');     // sku, external_id, external_ref
        $table->column('sync_direction')->string(32)->defaultValue('both');
        $table->column('status')->string(32)->defaultValue('active');
        $table->column('notes')->text()->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'source_subsite_id', 'target_subsite_id']);
        $table->index(['business_id', 'status']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'bookpress_cross_sales_mapping_rules';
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
