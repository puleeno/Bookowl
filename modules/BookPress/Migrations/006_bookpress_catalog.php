<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

/**
 * BookPress catalog — the sub-site's OWN product / category / tag system.
 *
 * 100% independent from modules/Ecommerce (pw_products) and BookCatalog
 * (pw_product_masters). A store owner creates free-form categories/tags for
 * their sub-site; each may optionally link to a system category/tag later
 * (system_category_id / system_tag_id nullable columns).
 *
 * Products can be added manually (source='manual') or imported from Nhanh.vn
 * (source='nhanh', external_ref = Nhanh product id) through the owner's
 * scoped Nhanh connection.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->products($db, $prefix);
        $this->categories($db, $prefix);
        $this->tags($db, $prefix);
        $this->productCategories($db, $prefix);
        $this->productTags($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['bookpress_product_tags', 'bookpress_product_categories', 'bookpress_tags', 'bookpress_categories', 'bookpress_products'] as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function products(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_products');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('store_id')->string(64);
        $table->column('subsite_id')->string(128);
        $table->column('source')->string(32)->defaultValue('manual');
        $table->column('external_ref')->string(128)->nullable();
        $table->column('name')->string(500);
        $table->column('slug')->string(255);
        $table->column('sku')->string(100)->nullable();
        $table->column('description')->text()->nullable();
        $table->column('price')->bigInteger()->defaultValue(0);
        $table->column('sale_price')->bigInteger()->nullable();
        $table->column('stock')->integer()->defaultValue(0);
        $table->column('image')->string(500)->nullable();
        $table->column('images')->text()->nullable();
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'source', 'external_ref'])->unique();
        $table->index(['business_id', 'store_id']);
        $table->index(['business_id', 'subsite_id']);
        $table->index(['business_id', 'slug']);
        $table->index(['business_id', 'is_active']);
        $table->save();
    }

    private function categories(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_categories');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('store_id')->string(64);
        $table->column('subsite_id')->string(128);
        $table->column('parent_id')->string(64)->nullable();
        $table->column('name')->string(255);
        $table->column('slug')->string(255);
        $table->column('description')->text()->nullable();
        $table->column('image')->string(500)->nullable();
        $table->column('system_category_id')->string(64)->nullable();
        $table->column('sort_order')->integer()->defaultValue(0);
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'store_id']);
        $table->index(['business_id', 'subsite_id']);
        $table->index(['business_id', 'slug']);
        $table->index(['business_id', 'parent_id']);
        $table->index(['business_id', 'system_category_id']);
        $table->save();
    }

    private function tags(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_tags');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('store_id')->string(64);
        $table->column('subsite_id')->string(128);
        $table->column('name')->string(100);
        $table->column('slug')->string(100);
        $table->column('system_tag_id')->string(64)->nullable();
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'store_id']);
        $table->index(['business_id', 'subsite_id']);
        $table->index(['business_id', 'slug']);
        $table->save();
    }

    private function productCategories(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_product_categories');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('product_id')->string(64);
        $table->column('category_id')->string(64);

        $table->index(['business_id', 'product_id', 'category_id'])->unique();
        $table->index(['business_id', 'category_id']);
        $table->save();
    }

    private function productTags(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'bookpress_product_tags');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('product_id')->string(64);
        $table->column('tag_id')->string(64);

        $table->index(['business_id', 'product_id', 'tag_id'])->unique();
        $table->index(['business_id', 'tag_id']);
        $table->save();
    }

    /**
     * @param non-empty-string $name
     */
    private function table(DatabaseInterface $db, string $prefix, string $name): AbstractTable
    {
        return $this->schema($db, $prefix . $name);
    }

    /**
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
