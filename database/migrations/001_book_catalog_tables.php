<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->productMasters($db, $prefix);
        $this->productVariants($db, $prefix);
        $this->productVariantOptions($db, $prefix);
        $this->channelProducts($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = [
            'channel_products',
            'product_variant_options',
            'product_variants',
            'product_masters',
        ];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function productMasters(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'product_masters');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('sku')->string(64)->defaultValue('');
        
        // Core book information (immutable/common - ISBN, legal info)
        $table->column('title')->string(500)->defaultValue('');
        $table->column('subtitle')->string(500)->nullable();
        $table->column('authors')->text()->nullable(); // JSON array
        $table->column('translators')->text()->nullable(); // JSON array
        $table->column('publisher')->string(255)->nullable();
        $table->column('original_publisher')->string(255)->nullable();
        $table->column('publication_year')->integer()->nullable();
        $table->column('isbn_13')->string(20)->nullable();
        $table->column('isbn_10')->string(20)->nullable();
        $table->column('issn')->string(20)->nullable();
        $table->column('qd_xb')->string(100)->nullable(); // Quyết định xuất bản
        $table->column('xn_dk_xb')->string(100)->nullable(); // Xin đăng ký xuất bản
        $table->column('language')->string(50)->defaultValue('vi');
        $table->column('page_count')->integer()->nullable();
        $table->column('dimensions')->string(100)->nullable();
        $table->column('weight')->integer()->nullable();
        $table->column('binding_type')->string(50)->nullable();
        $table->column('cover_image')->string(500)->nullable();
        $table->column('cover_images')->text()->nullable(); // JSON array
        $table->column('table_of_contents')->longText()->nullable();
        $table->column('description')->longText()->nullable();
        $table->column('description_short')->text()->nullable();
        $table->column('tags')->text()->nullable(); // JSON array
        $table->column('categories')->text()->nullable(); // JSON array
        $table->column('subject_codes')->text()->nullable(); // JSON array (BISAC)
        
        // SEO
        $table->column('slug')->string(600)->nullable();
        $table->column('meta_title')->string(255)->nullable();
        $table->column('meta_description')->text()->nullable();
        $table->column('meta_keywords')->text()->nullable();
        
        // Status
        $table->column('status')->string(32)->defaultValue('draft');
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);
        $table->column('published_at')->bigInteger()->nullable();
        
        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'sku']);
        $table->index(['business_id', 'status']);
        $table->index(['isbn_13']);
        $table->save();
    }

    private function productVariants(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'product_variants');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('master_id')->bigInteger();
        $table->column('sku')->string(64)->defaultValue('');
        $table->column('barcode')->string(64)->nullable();
        
        // Edition/print run info
        $table->column('edition')->integer()->defaultValue(1);
        $table->column('edition_name')->string(100)->nullable();
        $table->column('publication_year')->integer()->nullable();
        $table->column('publisher')->string(255)->nullable();
        $table->column('print_run')->integer()->nullable();
        $table->column('print_date')->bigInteger()->nullable();
        
        // Pricing - warehouse level
        $table->column('cover_price')->bigInteger()->defaultValue(0);
        $table->column('wholesale_price')->bigInteger()->defaultValue(0);
        $table->column('cost_price')->bigInteger()->defaultValue(0);
        $table->column('currency')->string(8)->defaultValue('VND');
        
        // Inventory
        $table->column('stock_on_hand')->bigInteger()->defaultValue(0);
        $table->column('stock_reserved')->bigInteger()->defaultValue(0);
        $table->column('stock_available')->bigInteger()->defaultValue(0);
        $table->column('reorder_point')->integer()->defaultValue(0);
        $table->column('reorder_qty')->integer()->defaultValue(0);
        $table->column('location')->string(100)->nullable();
        $table->column('supplier_id')->string(64)->nullable();
        $table->column('supplier_sku')->string(64)->nullable();
        
        // Physical (override master)
        $table->column('weight')->integer()->nullable();
        $table->column('dimensions')->string(100)->nullable();
        $table->column('cover_image')->string(500)->nullable();
        
        // Status
        $table->column('status')->string(32)->defaultValue('active');
        $table->column('is_default')->boolean()->defaultValue(false);
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);
        
        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'master_id']);
        $table->index(['business_id', 'sku']);
        $table->index(['business_id', 'barcode']);
        $table->index(['business_id', 'status']);
        $table->index(['master_id', 'is_default']);
        $table->save();
    }

    private function productVariantOptions(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'product_variant_options');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('variant_id')->bigInteger();
        $table->column('master_id')->bigInteger();
        $table->column('sku')->string(64)->defaultValue('');
        $table->column('barcode')->string(64)->nullable();
        
        // Physical attributes
        $table->column('binding_type')->string(50)->nullable();
        $table->column('condition')->string(32)->defaultValue('new');
        $table->column('format')->string(32)->defaultValue('physical');
        $table->column('color')->string(50)->nullable();
        $table->column('size')->string(50)->nullable();
        $table->column('attributes')->text()->nullable();
        
        // Pricing (override variant)
        $table->column('cover_price')->bigInteger()->nullable();
        $table->column('wholesale_price')->bigInteger()->nullable();
        $table->column('cost_price')->bigInteger()->nullable();
        $table->column('currency')->string(8)->defaultValue('VND');
        
        // Inventory
        $table->column('stock_on_hand')->bigInteger()->defaultValue(0);
        $table->column('stock_reserved')->bigInteger()->defaultValue(0);
        $table->column('stock_available')->bigInteger()->defaultValue(0);
        $table->column('reorder_point')->integer()->defaultValue(0);
        $table->column('reorder_qty')->integer()->defaultValue(0);
        $table->column('location')->string(100)->nullable();
        $table->column('supplier_id')->string(64)->nullable();
        $table->column('supplier_sku')->string(64)->nullable();
        
        // Physical (override variant/master)
        $table->column('weight')->integer()->nullable();
        $table->column('dimensions')->string(100)->nullable();
        $table->column('cover_image')->string(500)->nullable();
        $table->column('images')->text()->nullable();
        
        // Status
        $table->column('status')->string(32)->defaultValue('active');
        $table->column('is_default')->boolean()->defaultValue(false);
        $table->column('sort_order')->integer()->defaultValue(0);
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);
        
        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'variant_id']);
        $table->index(['business_id', 'master_id']);
        $table->index(['business_id', 'sku']);
        $table->index(['business_id', 'barcode']);
        $table->index(['business_id', 'status']);
        $table->index(['business_id', 'binding_type']);
        $table->index(['business_id', 'condition']);
        $table->index(['business_id', 'format']);
        $table->index(['variant_id', 'is_default']);
        $table->save();
    }

    private function channelProducts(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'channel_products');
        $table->primary('id');
        $table->column('business_id')->string(64);
        $table->column('external_id')->string(64);
        $table->column('variant_option_id')->bigInteger()->nullable();
        $table->column('variant_id')->bigInteger();
        $table->column('master_id')->bigInteger();
        $table->column('sku')->string(64)->defaultValue('');
        $table->column('channel')->string(64);
        $table->column('channel_account_id')->string(64)->nullable();
        
        // Channel overrides
        $table->column('title')->string(500)->nullable();
        $table->column('subtitle')->string(500)->nullable();
        $table->column('description')->longText()->nullable();
        $table->column('description_short')->text()->nullable();
        $table->column('cover_image')->string(500)->nullable();
        $table->column('images')->text()->nullable();
        $table->column('tags')->text()->nullable();
        $table->column('attributes')->text()->nullable();
        
        // Channel pricing
        $table->column('sale_price')->bigInteger()->defaultValue(0);
        $table->column('compare_at_price')->bigInteger()->defaultValue(0);
        $table->column('promotion_price')->bigInteger()->nullable();
        $table->column('promotion_start')->bigInteger()->nullable();
        $table->column('promotion_end')->bigInteger()->nullable();
        $table->column('currency')->string(8)->defaultValue('VND');
        
        // Channel inventory
        $table->column('channel_stock')->bigInteger()->defaultValue(0);
        $table->column('stock_sync_enabled')->boolean()->defaultValue(true);
        $table->column('last_synced_at')->bigInteger()->nullable();
        
        // Channel IDs
        $table->column('channel_product_id')->string(128)->nullable();
        $table->column('channel_variant_id')->string(128)->nullable();
        $table->column('channel_category_id')->string(128)->nullable();
        $table->column('channel_url')->string(500)->nullable();
        
        // SEO
        $table->column('slug')->string(600)->nullable();
        $table->column('meta_title')->string(255)->nullable();
        $table->column('meta_description')->text()->nullable();
        
        // Status
        $table->column('status')->string(32)->defaultValue('draft');
        $table->column('publish_status')->string(32)->defaultValue('unpublished');
        $table->column('payload')->text()->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);
        $table->column('updated_at')->bigInteger()->defaultValue(0);
        $table->column('published_at')->bigInteger()->nullable();
        
        $table->index(['business_id', 'external_id'])->unique();
        $table->index(['business_id', 'variant_id']);
        $table->index(['business_id', 'master_id']);
        $table->index(['business_id', 'variant_option_id']);
        $table->index(['business_id', 'channel']);
        $table->index(['business_id', 'channel', 'status']);
        $table->index(['business_id', 'channel_account_id']);
        $table->index(['channel', 'channel_product_id'])->unique();
        $table->index(['variant_id', 'channel']);
        $table->index(['variant_option_id', 'channel']);
        $table->save();
    }

    private function table(DatabaseInterface $db, string $prefix, string $name): \Cycle\Database\Schema\AbstractTable
    {
        return $this->schema($db, $prefix . $name);
    }

    private function schema(DatabaseInterface $db, string $name): \Cycle\Database\Schema\AbstractTable
    {
        $table = $db->table($name);
        if (!$table instanceof \Cycle\Database\Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }
        return $table->getSchema();
    }
};