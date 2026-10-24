<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_vouchers');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('store_id')->string(64);
        $table->column('code')->string(100);
        $table->column('description')->string(500)->nullable();
        $table->column('type')->string(32)->defaultValue('fixed');
        $table->column('value')->bigInteger()->defaultValue(0);
        $table->column('min_order_value')->bigInteger()->defaultValue(0);
        $table->column('max_discount_value')->bigInteger()->defaultValue(0);
        $table->column('usage_limit')->integer()->nullable();
        $table->column('used_count')->bigInteger()->defaultValue(0);
        $table->column('valid_from')->bigInteger()->nullable();
        $table->column('valid_to')->bigInteger()->nullable();
        $table->column('is_active')->boolean()->defaultValue(false);
        $table->column('applicable_product_types')->text()->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'store_id']);
        $table->index(['business_id', 'code']);
        $table->index(['business_id', 'type']);
        $table->index(['business_id', 'is_active']);
        $table->index(['code'])->unique();
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'bookpress_vouchers';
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
