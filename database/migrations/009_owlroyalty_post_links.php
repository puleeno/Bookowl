<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'owlroyalty_post_links');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('royalty_external_id')->string(64);
        $table->column('post_id')->bigInteger()->defaultValue(0);
        $table->column('sort_order')->integer()->defaultValue(0);
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        // One link per post per royalty site; the storefront home reads the
        // active set ordered by sort_order.
        $table->index(['royalty_external_id', 'post_id'])->unique();
        $table->index(['royalty_external_id', 'is_active']);
        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $full = $prefix . 'owlroyalty_post_links';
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
