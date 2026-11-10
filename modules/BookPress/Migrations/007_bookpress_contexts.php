<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_contexts');
        $table->primary('id');
        $table->column('business_id')->string(64)->nullable(false);
        $table->column('store_id')->string(64)->nullable(false);
        $table->column('subsite_id')->string(64)->nullable(false);
        $table->column('context_type')->string(128)->nullable(false);
        $table->column('page_type')->string(64)->nullable(false);
        $table->column('layout')->longText()->nullable(true);
        $table->column('data')->longText()->nullable(true);
        $table->column('settings')->longText()->nullable(true);
        $table->column('status')->string(32)->defaultValue('published');
        $table->column('created_at')->integer()->defaultValue(0);
        $table->column('updated_at')->integer()->defaultValue(0);
        $table->index(['business_id', 'subsite_id', 'page_type'], ['name' => 'idx_bookpress_contexts_biz_sub_page']);
        $table->index(['business_id', 'store_id'], ['name' => 'idx_bookpress_contexts_biz_store']);
        $table->index(['context_type'], ['name' => 'idx_bookpress_contexts_type']);
        // save() = CREATE cho bảng mới — Cycle không còn Table::create();
        // gọi create() rơi vào __call('create') và lỗi "Undefined array key 0".
        $table->save();

        if (method_exists($table, 'declareCreated')) {
            $table->declareCreated();
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $schema = $db->table($prefix . 'bookpress_contexts')->getSchema();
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
