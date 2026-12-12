<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_templates');
        $table->primary('id');
        $table->column('business_id')->string(64)->nullable(false);
        $table->column('store_id')->string(64)->nullable(false);
        $table->column('subsite_id')->string(64)->nullable(false);
        $table->column('theme')->string(128)->nullable(false);
        $table->column('template_type')->string(32)->defaultValue('wp_template');
        $table->column('slug')->string(128)->nullable(false);
        $table->column('content')->longText()->nullable(true);
        $table->column('meta')->longText()->nullable(true);
        $table->column('status')->string(32)->defaultValue('published');
        $table->column('created_at')->integer()->defaultValue(0);
        $table->column('updated_at')->integer()->defaultValue(0);

        $table->index(
            ['subsite_id', 'theme', 'template_type', 'slug'],
            ['name' => 'idx_bp_templates_lookup'],
        );
        $table->index(
            ['business_id', 'subsite_id', 'theme'],
            ['name' => 'idx_bp_templates_biz_sub_theme'],
        );

        $table->save();

        if (method_exists($table, 'declareCreated')) {
            $table->declareCreated();
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $schema = $db->table($prefix . 'bookpress_templates')->getSchema();
        if (method_exists($schema, 'declareDropped')) {
            $schema->declareDropped();
            $schema->save();
        } else {
            $schema->dropIfExists();
        }
    }

    private function table(DatabaseInterface $db, string $prefix, string $name): AbstractTable
    {
        $schema = $db->table($prefix . $name)->getSchema();
        if (method_exists($schema, 'setPrimaryKeys')) {
            $schema->setPrimaryKeys(['id']);
        }
        return $schema;
    }
};
