<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_11_07_000001_align_bow_products_schema
 *
 * bow_products đang giữ schema cũ của 001_ecommerce_tables (id, business_id,
 * external_id, sku, name, price, stock, payload, timestamps) trong khi migration
 * 008_unified_products_bow_products khai báo schema đầy đủ hơn. Bảng đã được
 * đánh dấu "đã migrate" nên 008 không chạy lại → cần migration vá idempotent
 * để ProductRepository::save()/findByExternalRef() không SQL error.
 *
 * Chỉ thêm cột còn thiếu (hasColumn guard); không đụng dữ liệu hiện có.
 * Không tạo bow_product_categories/bow_product_tags ở đây: BookPress pivot
 * dùng external_id (string) trên bow_bookpress_product_categories — tạo pivot
 * product_id (bigint) sẽ làm syncCategories ghi sai kiểu.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $products = $prefix . 'products';

        if (!$db->hasTable($products)) {
            return;
        }

        $table = $db->table($products);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();

        // Widen existing columns to the 008 declaration.
        if ($schema->hasColumn('name')) {
            $schema->column('name')->string(500);
        }
        if ($schema->hasColumn('sku')) {
            $schema->column('sku')->string(100)->nullable();
        }

        // Columns declared by 008 but missing from the live table.
        $add = [
            'master_id' => fn ($c) => $c->bigInteger()->nullable(),
            'store_id' => fn ($c) => $c->string(64)->nullable(),
            'subsite_id' => fn ($c) => $c->string(128)->nullable(),
            'source' => fn ($c) => $c->string(32)->defaultValue('manual'),
            'external_ref' => fn ($c) => $c->string(128)->nullable(),
            'slug' => fn ($c) => $c->string(255)->defaultValue(''),
            'description' => fn ($c) => $c->text()->nullable(),
            'description_short' => fn ($c) => $c->text()->nullable(),
            'sale_price' => fn ($c) => $c->bigInteger()->nullable(),
            'cost_price' => fn ($c) => $c->bigInteger()->nullable(),
            'currency' => fn ($c) => $c->string(8)->defaultValue('VND'),
            'stock_on_hand' => fn ($c) => $c->bigInteger()->defaultValue(0),
            'stock_reserved' => fn ($c) => $c->bigInteger()->defaultValue(0),
            'stock_available' => fn ($c) => $c->bigInteger()->defaultValue(0),
            'image' => fn ($c) => $c->string(500)->nullable(),
            'images' => fn ($c) => $c->text()->nullable(),
            'brand_id' => fn ($c) => $c->bigInteger()->nullable(),
            'is_active' => fn ($c) => $c->boolean()->defaultValue(true),
            'status' => fn ($c) => $c->string(32)->defaultValue('active'),
        ];

        foreach ($add as $name => $declare) {
            if (!$schema->hasColumn($name)) {
                $declare($schema->column($name));
            }
        }

        // Supporting indexes for the subsite catalog queries.
        $indexes = [
            ['business_id', 'subsite_id'],
            ['business_id', 'slug'],
            ['business_id', 'is_active'],
        ];
        $existing = [];
        foreach ($schema->getIndexes() as $index) {
            $existing[implode(',', $index->getColumns())] = true;
        }
        foreach ($indexes as $columns) {
            if (!isset($existing[implode(',', $columns)])) {
                $schema->index($columns);
            }
        }

        $schema->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $products = $prefix . 'products';

        if (!$db->hasTable($products)) {
            return;
        }

        $table = $db->table($products);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();

        foreach (array_keys($this->added()) as $name) {
            if ($schema->hasColumn($name)) {
                $schema->dropColumn($name);
            }
        }

        $schema->save();
    }

    /**
     * @return array<string, callable>
     */
    private function added(): array
    {
        return [
            'master_id' => fn () => null,
            'store_id' => fn () => null,
            'subsite_id' => fn () => null,
            'source' => fn () => null,
            'external_ref' => fn () => null,
            'slug' => fn () => null,
            'description' => fn () => null,
            'description_short' => fn () => null,
            'sale_price' => fn () => null,
            'cost_price' => fn () => null,
            'currency' => fn () => null,
            'stock_on_hand' => fn () => null,
            'stock_reserved' => fn () => null,
            'stock_available' => fn () => null,
            'image' => fn () => null,
            'images' => fn () => null,
            'brand_id' => fn () => null,
            'is_active' => fn () => null,
            'status' => fn () => null,
        ];
    }
};
