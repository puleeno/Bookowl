<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_warehouse_pricing_tables
 *
 * Bảng của module WarehousePricing:
 *
 *  - pricing_attributes        định nghĩa thuộc tính sản phẩm.
 *                              type=warehouse_link: thuộc tính đặc biệt — giá trị trỏ sản phẩm tới kho.
 *                              type=condition: tình trạng (mới/cũ, % mới); type=select/number/boolean/text.
 *  - pricing_attribute_values  gán giá trị thuộc tính cho sản phẩm/variant/option.
 *                              Với attribute warehouse_link, warehouse_code liên kết sản phẩm ↔ kho.
 *  - pricing_warehouse_stores  đăng ký kho ↔ cửa hàng (1 cửa hàng có nhiều kho).
 *  - pricing_warehouse_prices  giá tuyệt đối theo (kho/cửa hàng × tổ hợp thuộc tính × tình trạng × kênh).
 *                              price NULL = dùng fallback công thức.
 *  - pricing_condition_rules   quy tắc % giảm theo dải % tình trạng (fallback công thức).
 *
 * PK là UUID string (VARCHAR 36) — chuẩn mới, không lộ số tự tăng (xem 002_social_feed_uuid).
 * Warehouse/store là chuỗi tham chiếu (bow_locations.code / bow_bookpress_subsites.external_id),
 * không FK để không phụ thuộc schema bảng khác module (locations có 2 schema xung đột).
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->attributes($db, $prefix);
        $this->attributeValues($db, $prefix);
        $this->warehouseStores($db, $prefix);
        $this->warehousePrices($db, $prefix);
        $this->conditionRules($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        // DROP IF EXISTS trần — không gọi hasTable()/getSchema() trước vì các
        // call đó giữ read lock trên SQLite và làm DROP TABLE fail
        // (bài học từ migration 002_social_feed_uuid).
        $tables = [
            'pricing_attributes',
            'pricing_attribute_values',
            'pricing_warehouse_stores',
            'pricing_warehouse_prices',
            'pricing_condition_rules',
        ];

        foreach ($tables as $name) {
            $db->execute('DROP TABLE IF EXISTS ' . $prefix . $name);
        }
    }

    /**
     * Định nghĩa thuộc tính sản phẩm.
     */
    private function attributes(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'pricing_attributes';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false); // PK — Cycle default nullable, MySQL lỗi 1171
        $schema->column('business_id')->string(64);
        $schema->column('code')->string(64); // vd: warehouse, condition, binding_type, color
        $schema->column('name')->string(255);
        $schema->column('type')->string(32)->defaultValue('text'); // warehouse_link | condition | select | number | boolean | text
        $schema->column('options')->text()->nullable(); // JSON danh sách giá trị cho type=select
        $schema->column('value_source')->string(32)->nullable(); // warehouse | store (type=warehouse_link)
        $schema->column('applies_to')->string(32)->defaultValue('product'); // product | variant | option
        $schema->column('is_combinable')->boolean()->defaultValue(true); // tham gia tổ hợp tính giá
        $schema->column('is_required')->boolean()->defaultValue(false);
        $schema->column('description')->string(500)->nullable();
        $schema->column('sort_order')->integer()->defaultValue(0);
        $schema->column('status')->string(16)->defaultValue('active');
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'code'])->unique();
        $schema->index(['business_id', 'type']);
        $schema->index(['business_id', 'status']);
        $schema->save();
    }

    /**
     * Gán giá trị thuộc tính cho sản phẩm — nơi thuộc tính warehouse_link
     * liên kết sản phẩm với kho.
     */
    private function attributeValues(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'pricing_attribute_values';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false); // PK — Cycle default nullable, MySQL lỗi 1171
        $schema->column('business_id')->string(64);
        $schema->column('attribute_code')->string(64);
        $schema->column('product_external_id')->string(64); // bow_product_masters.external_id
        $schema->column('variant_external_id')->string(64)->defaultValue(''); // '' = mọi variant
        $schema->column('option_external_id')->string(64)->defaultValue(''); // '' = mọi option
        // warehouse_code/store_code: '' = không gắn (attribute thường),
        // có giá trị khi attribute type=warehouse_link (liên kết sản phẩm ↔ kho/cửa hàng).
        $schema->column('warehouse_code')->string(64)->defaultValue('');
        $schema->column('store_code')->string(64)->defaultValue('');
        $schema->column('value')->text()->nullable(); // giá trị hiển thị/so sánh (JSON nếu object)
        $schema->column('value_percent')->integer()->nullable(); // % (vd % mới của tình trạng)
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'product_external_id']);
        $schema->index(['business_id', 'attribute_code', 'product_external_id']);
        $schema->index(['business_id', 'warehouse_code']);
        $schema->index(['business_id', 'store_code']);
        $schema->index(['business_id', 'option_external_id']);
        $schema->save();
    }

    /**
     * Đăng ký kho ↔ cửa hàng (1 cửa hàng nhiều kho).
     */
    private function warehouseStores(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'pricing_warehouse_stores';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false); // PK — Cycle default nullable, MySQL lỗi 1171
        $schema->column('business_id')->string(64);
        $schema->column('warehouse_code')->string(64); // tham chiếu bow_locations.code / bow_depots.code
        $schema->column('warehouse_name')->string(255)->nullable();
        $schema->column('warehouse_type')->string(32)->defaultValue('warehouse'); // warehouse | store | dropship | virtual
        $schema->column('store_code')->string(64); // tham chiếu cửa hàng (vd bow_bookpress_subsites.external_id)
        $schema->column('store_name')->string(255)->nullable();
        $schema->column('is_default')->boolean()->defaultValue(false); // kho mặc định của cửa hàng
        $schema->column('status')->string(16)->defaultValue('active');
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'warehouse_code'])->unique();
        $schema->index(['business_id', 'store_code']);
        $schema->index(['business_id', 'status']);
        $schema->save();
    }

    /**
     * Giá tuyệt đối theo (kho/cửa hàng × tổ hợp thuộc tính × tình trạng × kênh).
     *
     * Quy ước scope ('' = áp dụng mọi mức tương ứng):
     *  - warehouse_code '' → toàn cục (hoặc theo store nếu store_code có giá trị)
     *  - store_code ''     → mọi cửa hàng của kho
     *  - channel ''        → mọi kênh (nhanh, shopee, lazada, ...)
     *  - condition ''      → mọi tình trạng
     *  - condition_percent -1 → mọi % tình trạng
     *  - price NULL        → fallback công thức (condition_rules)
     */
    private function warehousePrices(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'pricing_warehouse_prices';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false); // PK — Cycle default nullable, MySQL lỗi 1171
        $schema->column('business_id')->string(64);
        $schema->column('warehouse_code')->string(64)->defaultValue('');
        $schema->column('store_code')->string(64)->defaultValue('');
        $schema->column('product_external_id')->string(64);
        $schema->column('variant_external_id')->string(64)->defaultValue(''); // '' = mọi variant
        $schema->column('option_external_id')->string(64)->defaultValue(''); // '' = mọi option
        $schema->column('attribute_key')->string(255)->defaultValue(''); // tổ hợp chuẩn hóa: binding=hardcover|color=red
        $schema->column('condition')->string(32)->defaultValue(''); // new | like_new | used | ...
        $schema->column('condition_percent')->integer()->defaultValue(-1); // -1 = mọi %, 0..100 = % mới
        $schema->column('price')->bigInteger()->nullable(); // VND; NULL = fallback công thức
        $schema->column('currency')->string(8)->defaultValue('VND');
        $schema->column('channel')->string(32)->defaultValue(''); // '' = mọi kênh
        $schema->column('note')->string(500)->nullable();
        $schema->column('status')->string(16)->defaultValue('active');
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'product_external_id']);
        $schema->index(['business_id', 'product_external_id', 'warehouse_code', 'attribute_key']);
        $schema->index(['business_id', 'warehouse_code']);
        $schema->index(['business_id', 'store_code']);
        $schema->index(['business_id', 'channel']);
        $schema->index(['business_id', 'status']);
        $schema->save();
    }

    /**
     * Quy tắc % điều chỉnh theo tình trạng — fallback khi không có giá tuyệt đối.
     * price = base_price × (100 - discount_percent) / 100, rồi làm tròn theo rounding.
     */
    private function conditionRules(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'pricing_condition_rules';
        if ($db->hasTable($table)) {
            return;
        }

        $schema = $this->schema($db, $table);
        $schema->column('id')->string(36)->nullable(false); // PK — Cycle default nullable, MySQL lỗi 1171
        $schema->column('business_id')->string(64);
        $schema->column('warehouse_code')->string(64)->defaultValue(''); // '' = mọi kho
        $schema->column('store_code')->string(64)->defaultValue(''); // '' = mọi cửa hàng
        $schema->column('condition')->string(32)->defaultValue('new'); // new | like_new | used | ...
        $schema->column('condition_percent_from')->integer()->defaultValue(0);
        $schema->column('condition_percent_to')->integer()->defaultValue(100);
        $schema->column('discount_percent')->integer()->defaultValue(0); // % giảm so với giá gốc
        $schema->column('rounding')->string(16)->defaultValue(''); // '' = config mặc định
        $schema->column('priority')->integer()->defaultValue(0);
        $schema->column('status')->string(16)->defaultValue('active');
        $schema->column('created_at')->bigInteger()->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->defaultValue(0);
        $schema->setPrimaryKeys(['id']);

        $schema->index(['business_id', 'condition']);
        $schema->index(['business_id', 'warehouse_code']);
        $schema->index(['business_id', 'store_code']);
        $schema->index(['business_id', 'status']);
        $schema->save();
    }

    private function schema(DatabaseInterface $db, string $name): AbstractTable
    {
        $table = $db->table($name);

        if (!$table instanceof Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
