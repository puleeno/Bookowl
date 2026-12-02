<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'channel_products';
        if (!$db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        // Add product_id to link to bow_products (slave products)
        $schema->column('product_id')->bigInteger()->nullable();
        // Add index
        $schema->index(['business_id', 'product_id']);
        $schema->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        // Cycle doesn't easily drop columns in all drivers, skip for safety
    }
};
