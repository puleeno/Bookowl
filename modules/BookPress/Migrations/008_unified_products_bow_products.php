<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        // Create bow_products (slave products for BookPress and Ecommerce)
        $this->products($db, $prefix);
        // Taxonomy for bow_products
        $this->productCategories($db, $prefix);
        $this->productTags($db, $prefix);
        $this->productBrands($db, $prefix);
        $this->productAttributes($db, $prefix);
        // Variants of bow_products
        $this->productVariants($db, $prefix);
        // Migrate from bookpress_products if exists
        $this->migrateFromBookPress($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach ([
            'product_variants', // variants of bow_products
            'product_attributes',
            'product_brands',
            'product_tags',
            'product_categories',
            'products'
        ] as $name) {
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
        $table = $this->table($db, $prefix, 'products');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('master_id')->bigInteger()->nullable(); // link to bow_product_masters
        $table->column('external_id')->string(64);
        $table->column('store_id')->string(64)->nullable();
        $table->column('subsite_id')->string(128)->nullable();
        $table->column('source')->string(32)->defaultValue('manual');
        $table->column('external_ref')->string(128)->nullable();
        $table->column('name')->string(500);
        $table->column('slug')->string(255);
        $table->column('sku')->string(100)->nullable();
        $table->column('description')->text()->nullable();
        $table->column('description_short')->text()->nullable();
        $table->column('price')->bigInteger()->defaultValue(0);
        $table->column('sale_price')->bigInteger()->nullable();
        $table->column('cost_price')->bigInteger()->nullable();
        $table->column('currency')->string(8)->defaultValue('VND');
        $table->column('stock')->integer()->defaultValue(0);
        $table->column('stock_on_hand')->bigInteger()->defaultValue(0);
        $table->column('stock_reserved')->bigInteger()->defaultValue(0);
        $table->column('stock_available')->bigInteger()->defaultValue(0);
        $table->column('image')->string(500)->nullable();
        $table->column('images')->text()->nullable();
        $table->column('brand_id')->bigInteger()->nullable();
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('status')->string(32)->defaultValue('active');
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'master_id']);
        $table->index(['business_id', 'store_id']);
        $table->index(['business_id', 'subsite_id']);
        $table->index(['business_id', 'slug']);
        $table->index(['business_id', 'is_active']);
        $table->index(['business_id', 'sku']);
        $table->index(['brand_id']);
        $table->save();
    }

    private function productCategories(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'product_categories');
        $table->primary('id');
        $table->column('business_id')->string(64);
        // Joins bow_products.external_id (string), not the integer PK.
        $table->column('product_id')->string(64);
        $table->column('category_id')->string(64);
        $table->column('created_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'product_id', 'category_id'])->unique();
        $table->index(['business_id', 'category_id']);
        $table->index(['product_id']);
        $table->save();
    }

    private function productTags(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'product_tags');
        $table->primary('id');
        $table->column('business_id')->string(64);
        // Joins bow_products.external_id (string), not the integer PK.
        $table->column('product_id')->string(64);
        $table->column('tag_id')->string(64);
        $table->column('created_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'product_id', 'tag_id'])->unique();
        $table->index(['business_id', 'tag_id']);
        $table->index(['product_id']);
        $table->save();
    }

    private function productBrands(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'product_brands');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('name')->string(255);
        $table->column('slug')->string(255);
        $table->column('description')->text()->nullable();
        $table->column('logo')->string(500)->nullable();
        $table->column('is_active')->boolean()->defaultValue(true);
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'slug']);
        $table->save();
    }

    private function productAttributes(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_attributes';

        // Ecommerce Domain/Attribute owns product_attributes (UUID primary key,
        // see 001_attribute_tables). The legacy BookPress definition below uses
        // an auto-increment integer PK and would rewrite that schema; skip it
        // when the canonical table already exists.
        if ($db->hasTable($name)) {
            return;
        }

        $table = $this->table($db, $prefix, 'product_attributes');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('product_id')->bigInteger();
        $table->column('attribute_id')->string(64);
        $table->column('attribute_value_id')->string(64)->nullable();
        $table->column('value')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'product_id', 'attribute_id']);
        $table->index(['product_id']);
        $table->save();
    }

    private function productVariants(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'product_variants');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('product_id')->bigInteger(); // variants of bow_products
        $table->column('external_id')->string(64);
        $table->column('sku')->string(100)->nullable();
        $table->column('barcode')->string(64)->nullable();
        $table->column('name')->string(255)->nullable();
        $table->column('price')->bigInteger()->defaultValue(0);
        $table->column('sale_price')->bigInteger()->nullable();
        $table->column('cost_price')->bigInteger()->nullable();
        $table->column('currency')->string(8)->defaultValue('VND');
        $table->column('stock')->integer()->defaultValue(0);
        $table->column('stock_on_hand')->bigInteger()->defaultValue(0);
        $table->column('stock_reserved')->bigInteger()->defaultValue(0);
        $table->column('stock_available')->bigInteger()->defaultValue(0);
        $table->column('image')->string(500)->nullable();
        $table->column('attributes')->text()->nullable();
        $table->column('is_default')->boolean()->defaultValue(false);
        $table->column('status')->string(32)->defaultValue('active');
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);

        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'product_id']);
        $table->index(['business_id', 'sku']);
        $table->index(['product_id', 'is_default']);
        $table->save();
    }

    private function migrateFromBookPress(DatabaseInterface $db, string $prefix): void
    {
        if (!$db->hasTable($prefix . 'bookpress_products')) {
            return;
        }
        if (!$db->hasTable($prefix . 'products')) {
            return;
        }

        // Migrate bookpress products to bow_products
        $db->execute('INSERT IGNORE INTO ' . $prefix . 'products 
            (business_id, external_id, store_id, subsite_id, source, external_ref, name, slug, sku, 
            description, price, sale_price, stock, image, images, is_active, status, payload, created_at, updated_at)
            SELECT business_id, external_id, store_id, subsite_id, source, external_ref, name, slug, sku,
            description, price, sale_price, stock, image, images, is_active, 
            CASE WHEN is_active = 1 THEN \'active\' ELSE \'inactive\' END, payload, created_at, updated_at 
            FROM ' . $prefix . 'bookpress_products');

        // Migrate categories/tags mappings if possible (by matching)
        // Note: bookpress uses string IDs, bow_products uses bigints - will need manual mapping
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
