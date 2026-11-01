<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\WarehousePricing;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\WarehousePricing\Contracts\CatalogReaderInterface;
use PrestoWorld\Modules\WarehousePricing\Contracts\StockReaderInterface;
use PrestoWorld\Modules\WarehousePricing\Service\PricingResolver;
use PrestoWorld\Modules\WarehousePricing\Storage\AttributeRepository;
use PrestoWorld\Modules\WarehousePricing\Storage\AttributeValueRepository;
use PrestoWorld\Modules\WarehousePricing\Storage\ConditionRuleRepository;
use PrestoWorld\Modules\WarehousePricing\Storage\WarehousePriceRepository;
use PrestoWorld\Modules\WarehousePricing\Storage\WarehouseRegistryRepository;
use PrestoWorld\Modules\WarehousePricing\Support\AttributeKey;

/**
 * Chạy migration thật trên sqlite in-memory, fake CatalogReader/StockReader.
 */
class PricingResolverTest extends TestCase
{
    private const PREFIX = 'bow_';
    private const BUSINESS = 'biz-1';
    private const PRODUCT = 'prod-1';

    private DatabaseInterface $db;
    private AttributeRepository $attributes;
    private AttributeValueRepository $values;
    private WarehousePriceRepository $prices;
    private ConditionRuleRepository $rules;
    private WarehouseRegistryRepository $warehouses;

    /** Giá gốc catalog giả lập theo option. */
    private array $catalogPrices = [];

    /** Tồn giả lập: [optionExternalId => [warehouseCode => available]]. */
    private array $stockMap = [];

    protected function setUp(): void
    {
        $manager = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'default']],
            'connections' => ['default' => new SQLiteDriverConfig(connection: new MemoryConnectionConfig())],
        ]));
        $this->db = $manager->database();

        $migration = require dirname(__DIR__, 4) . '/modules/WarehousePricing/Migrations/001_warehouse_pricing_tables.php';
        $migration->up($this->db, self::PREFIX);

        $this->attributes = new AttributeRepository($this->db, self::PREFIX);
        $this->values = new AttributeValueRepository($this->db, self::PREFIX);
        $this->prices = new WarehousePriceRepository($this->db, self::PREFIX);
        $this->rules = new ConditionRuleRepository($this->db, self::PREFIX);
        $this->warehouses = new WarehouseRegistryRepository($this->db, self::PREFIX);

        // Thuộc tính chuẩn: warehouse_link + condition + các thuộc tính tổ hợp.
        $this->attributes->save(self::BUSINESS, ['code' => 'warehouse', 'name' => 'Kho', 'type' => 'warehouse_link']);
        $this->attributes->save(self::BUSINESS, ['code' => 'condition', 'name' => 'Tình trạng', 'type' => 'condition']);
        $this->attributes->save(self::BUSINESS, ['code' => 'binding_type', 'name' => 'Đóng sách', 'type' => 'select']);

        // Kho ↔ cửa hàng.
        $this->warehouses->save(self::BUSINESS, ['warehouse_code' => 'WH-1', 'store_code' => 'STORE-A']);
        $this->warehouses->save(self::BUSINESS, ['warehouse_code' => 'WH-2', 'store_code' => 'STORE-A']);
    }

    private function resolver(): PricingResolver
    {
        $catalog = new class($this->catalogPrices) implements CatalogReaderInterface {
            public function __construct(private array $prices) {}

            public function locate(string $businessId, string $productExternalId, array $attributes = []): ?array
            {
                $price = $this->prices[$productExternalId] ?? null;
                if ($price === null) {
                    return null;
                }

                return [
                    'variant_external_id' => 'var-' . $productExternalId,
                    'option_external_id' => 'opt-' . $productExternalId,
                    'price' => $price,
                    'currency' => 'VND',
                    'source' => 'option',
                ];
            }
        };

        $stock = new class($this->stockMap) implements StockReaderInterface {
            public function __construct(private array $map) {}

            public function stock(string $businessId, string $variantExternalId = '', string $optionExternalId = '', string $warehouseCode = ''): array
            {
                $available = (int) ($this->map[$optionExternalId][$warehouseCode] ?? 0);

                return ['on_hand' => $available, 'available' => $available, 'locations' => $available > 0 ? 1 : 0];
            }
        };

        return new PricingResolver(
            $this->attributes,
            $this->values,
            $this->prices,
            $this->rules,
            $this->warehouses,
            $catalog,
            $stock,
            'nearest_1000',
            'VND',
        );
    }

    public function testAbsolutePriceByWarehouseAndCombinationKey(): void
    {
        $this->catalogPrices[self::PRODUCT] = 200000;

        // Giá tuyệt đối cho (kho WH-1 × tổ hợp binding=hardcover × tình trạng used).
        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'warehouse_code' => 'WH-1',
            'attribute_key' => AttributeKey::normalize(['binding_type' => 'hardcover']),
            'condition' => 'used',
            'price' => 150000,
        ]);

        $result = $this->resolver()->resolve(self::BUSINESS, self::PRODUCT, [
            'attributes' => ['binding_type' => 'hardcover', 'condition' => 'used'],
            'warehouse' => 'WH-1',
        ]);

        $this->assertSame(150000, $result['price']);
        $this->assertSame('absolute', $result['price_source']);
        $this->assertSame('WH-1', $result['warehouse']);
        $this->assertSame('STORE-A', $result['store'], 'store phải suy ra từ registry theo kho');
        $this->assertSame('used', $result['condition']);
        $this->assertSame('input', $result['warehouse_source']);
    }

    public function testNarrowerScopeWins(): void
    {
        $this->catalogPrices[self::PRODUCT] = 200000;
        $key = AttributeKey::normalize(['binding_type' => 'paperback']);

        // Row toàn cục + row theo cửa hàng + row theo kho → kho thắng.
        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'attribute_key' => $key,
            'condition' => 'new',
            'price' => 100000,
        ]);
        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'store_code' => 'STORE-A',
            'attribute_key' => $key,
            'condition' => 'new',
            'price' => 110000,
        ]);
        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'warehouse_code' => 'WH-2',
            'attribute_key' => $key,
            'condition' => 'new',
            'price' => 120000,
        ]);

        $result = $this->resolver()->resolve(self::BUSINESS, self::PRODUCT, [
            'attributes' => ['binding_type' => 'paperback', 'condition' => 'new'],
            'warehouse' => 'WH-2',
        ]);

        $this->assertSame(120000, $result['price']);
        $this->assertSame('absolute', $result['price_source']);
    }

    public function testFormulaFallbackWithConditionRule(): void
    {
        $this->catalogPrices[self::PRODUCT] = 200000;

        // Quy tắc: used 70-99% giảm 30%, làm tròn nearest_1000.
        $this->rules->save(self::BUSINESS, [
            'condition' => 'used',
            'condition_percent_from' => 70,
            'condition_percent_to' => 99,
            'discount_percent' => 30,
            'rounding' => 'nearest_1000',
        ]);

        $result = $this->resolver()->resolve(self::BUSINESS, self::PRODUCT, [
            'attributes' => ['condition' => 'used', 'condition_percent' => 85],
            'warehouse' => 'WH-1',
        ]);

        // 200000 × 70% = 140000.
        $this->assertSame(140000, $result['price']);
        $this->assertSame('formula', $result['price_source']);
        $this->assertSame(200000, $result['base_price']);
        $this->assertSame(30, $result['adjustment']['discount_percent']);
        $this->assertSame(85, $result['condition_percent']);
    }

    public function testAbsoluteBeatsFormulaAtSameScope(): void
    {
        $this->catalogPrices[self::PRODUCT] = 200000;
        $this->rules->save(self::BUSINESS, [
            'condition' => 'used',
            'condition_percent_from' => 0,
            'condition_percent_to' => 100,
            'discount_percent' => 50,
        ]);

        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'condition' => 'used',
            'price' => 180000,
        ]);

        $result = $this->resolver()->resolve(self::BUSINESS, self::PRODUCT, [
            'attributes' => ['condition' => 'used'],
        ]);

        $this->assertSame(180000, $result['price']);
        $this->assertSame('absolute', $result['price_source']);
    }

    public function testWarehouseLinkViaStoredAttributeValue(): void
    {
        $this->catalogPrices[self::PRODUCT] = 200000;

        // Liên kết sản phẩm ↔ kho qua attribute warehouse_link đã lưu.
        $this->values->save(self::BUSINESS, [
            'attribute_code' => 'warehouse',
            'attribute_type' => 'warehouse_link',
            'product_external_id' => self::PRODUCT,
            'warehouse_code' => 'WH-2',
        ]);
        $this->stockMap['opt-' . self::PRODUCT] = ['WH-2' => 7];

        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'warehouse_code' => 'WH-2',
            'condition' => 'new',
            'price' => 199000,
        ]);

        // Query không truyền warehouse — resolver phải lấy WH-2 từ stored value.
        $result = $this->resolver()->resolve(self::BUSINESS, self::PRODUCT, [
            'attributes' => ['condition' => 'new'],
        ]);

        $this->assertSame('WH-2', $result['warehouse']);
        $this->assertSame('stored_value', $result['warehouse_source']);
        $this->assertSame(199000, $result['price']);
        $this->assertTrue($result['in_stock']);
        $this->assertSame(7, $result['stock']['available']);
    }

    public function testAttributeKeyNormalizationIsOrderIndependent(): void
    {
        $this->assertSame(
            AttributeKey::normalize(['color' => 'red', 'binding' => 'hardcover']),
            AttributeKey::normalize(['Binding' => 'Hardcover', 'COLOR' => ' red ']),
        );
        $this->assertSame('binding=hardcover|color=red', AttributeKey::normalize(['color' => 'red', 'binding' => 'hardcover']));

        // Row lưu theo 1 thứ tự phải match query theo thứ tự khác.
        $this->catalogPrices[self::PRODUCT] = 100000;
        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'attribute_key' => AttributeKey::normalize(['color' => 'red', 'binding' => 'hardcover']),
            'condition' => 'new',
            'price' => 123000,
        ]);

        $result = $this->resolver()->resolve(self::BUSINESS, self::PRODUCT, [
            'attributes' => ['binding' => 'hardcover', 'color' => 'red', 'condition' => 'new'],
        ]);

        $this->assertSame(123000, $result['price']);
    }

    public function testStockAndMismatchedWarehouse(): void
    {
        $this->catalogPrices[self::PRODUCT] = 100000;
        $this->stockMap['opt-' . self::PRODUCT] = ['WH-1' => 0, 'WH-2' => 5];

        // Giá theo WH-1 nhưng query WH-2 → row không match, fallback base price.
        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'warehouse_code' => 'WH-1',
            'condition' => 'new',
            'price' => 90000,
        ]);

        $result = $this->resolver()->resolve(self::BUSINESS, self::PRODUCT, [
            'attributes' => ['condition' => 'new'],
            'warehouse' => 'WH-2',
        ]);

        $this->assertSame('WH-2', $result['warehouse']);
        $this->assertNotSame(90000, $result['price']);
        $this->assertSame(5, $result['stock']['available'], 'tồn phải tính theo kho WH-2');
        $this->assertTrue($result['in_stock']);
    }

    public function testResolveBulkAndResolvePriceRow(): void
    {
        $this->catalogPrices[self::PRODUCT] = 200000;
        $this->prices->save(self::BUSINESS, [
            'product_external_id' => self::PRODUCT,
            'warehouse_code' => 'WH-1',
            'condition' => 'new',
            'price' => 210000,
        ]);

        $resolver = $this->resolver();
        $bulk = $resolver->resolveBulk(self::BUSINESS, [
            ['product' => self::PRODUCT, 'warehouse' => 'WH-1', 'attributes' => ['condition' => 'new']],
            ['product' => '', 'warehouse' => 'WH-1'], // thiếu product → error item
        ]);

        $this->assertCount(2, $bulk);
        $this->assertSame(210000, $bulk[0]['price']);
        $this->assertArrayHasKey('error', $bulk[1]);

        // resolvePriceRow từ row vừa lưu (price tuyệt đối).
        $row = $this->prices->search(self::BUSINESS, ['product_external_id' => self::PRODUCT])['items'][0];
        $resolved = $resolver->resolvePriceRow(self::BUSINESS, $row);
        $this->assertSame(210000, $resolved['price']);
        $this->assertSame('absolute', $resolved['price_source']);

        // Row price NULL → fallback công thức từ base.
        $row['price'] = null;
        $resolved = $resolver->resolvePriceRow(self::BUSINESS, $row);
        $this->assertSame('base', $resolved['price_source'], 'không có rule → dùng base price');
    }

    public function testMigrationCreatesAllTablesWithUuidPk(): void
    {
        foreach (['pricing_attributes', 'pricing_attribute_values', 'pricing_warehouse_stores', 'pricing_warehouse_prices', 'pricing_condition_rules'] as $table) {
            $this->assertTrue($this->tableExists($table), "bảng {$table} phải tồn tại");
        }

        // PK là string (UUID), không phải integer.
        $id = $this->attributes->save(self::BUSINESS, ['code' => 'format', 'name' => 'Định dạng', 'type' => 'select']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', (string) $id['id']);

        // down() không được ném lỗi (DROP IF EXISTS trần, tránh SQLite lock).
        // Không dùng hasTable() trước DROP: Cycle giữ read lock trên SQLite
        // (bài học từ migration 002_social_feed_uuid).
        $migration = require dirname(__DIR__, 4) . '/modules/WarehousePricing/Migrations/001_warehouse_pricing_tables.php';
        $migration->down($this->db, self::PREFIX);
        foreach (['pricing_attributes', 'pricing_warehouse_prices'] as $table) {
            $this->assertFalse($this->tableExists($table), "bảng {$table} phải drop sau down()");
        }
    }

    /** PRAGMA + close — không giữ read lock như Cycle hasTable() trên SQLite. */
    private function tableExists(string $table): bool
    {
        $statement = $this->db->query(
            'SELECT name FROM sqlite_master WHERE type = ? AND name = ?',
            ['table', self::PREFIX . $table],
        );
        $exists = $statement->fetchColumn(0) !== false;
        $statement->close();

        return $exists;
    }
}
