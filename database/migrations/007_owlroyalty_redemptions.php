<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'owlroyalty_redemptions');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('royalty_external_id')->string(64);
        $table->column('customer_external_id')->string(64);
        $table->column('gift_external_id')->string(64);
        $table->column('gift_title')->string(500)->defaultValue('');
        $table->column('points_spent')->bigInteger()->defaultValue(0);
        $table->column('quantity')->integer()->defaultValue(1);
        $table->column('status')->string(32)->defaultValue('pending');
        $table->column('shipping_name')->string(255)->nullable();
        $table->column('shipping_mobile')->string(32)->nullable();
        $table->column('shipping_address')->longText()->nullable();
        $table->column('shipping_note')->text()->nullable();
        $table->column('processed_at')->bigInteger()->nullable();
        $table->column('processed_by')->string(64)->nullable();
        $table->column('tracking_code')->string(128)->nullable();
        $table->column('meta')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'royalty_external_id']);
        $table->index(['business_id', 'customer_external_id']);
        $table->index(['royalty_external_id', 'customer_external_id']);
        $table->index(['royalty_external_id', 'gift_external_id']);
        $table->index(['royalty_external_id', 'status']);
        $table->index(['created_at']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'owlroyalty_redemptions';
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