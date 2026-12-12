<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\BookPress\Contracts\NhanhProductSourceInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\CatalogImportService;
use Witals\Framework\Application;

/**
 * CatalogImportService — pulls Nhanh.vn products and upserts into the
 * BookPress catalog. NhanhClient is mocked so no network is involved.
 */
class CatalogImportServiceTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private ProductRepositoryInterface $products;

    private CatalogImportService $importer;

    private Application $app;

    private object $nahSettings;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $this->db = (new DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 4);
        $migration = require $root . '/modules/BookPress/Migrations/006_bookpress_catalog.php';
        $migration->up($this->db, self::PREFIX);
        // Products live in bow_products (unified) — 006 no longer creates
        // bookpress_products, so run the unified table + audit columns too.
        (require $root . '/modules/BookPress/Migrations/008_unified_products_bow_products.php')->up($this->db, self::PREFIX);
        (require $root . '/database/migrations/2026_11_07_000002_bow_products_audit_flags.php')->up($this->db, self::PREFIX);
        (require $root . '/database/migrations/2026_12_12_000001_bow_products_soft_delete.php')->up($this->db, self::PREFIX);

        $this->products = new \PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository($this->db, self::PREFIX);

        $source = $this->createMock(NhanhProductSourceInterface::class);
        $source->method('fetchProducts')->willReturnCallback(function (array $query) {
            $page = $query['page'] ?? 1;

            if ($page === 1) {
                return [
                    'code' => 1,
                    'data' => [
                        'items' => [
                            [
                                'id' => 'nh-p1',
                                'code' => 'SKU-1',
                                'name' => 'Sản phẩm Nhanh 1',
                                'description' => 'Mô tả 1',
                                'prices' => ['retail' => 100000, 'sale' => 90000],
                                'inventory' => ['remain' => 5],
                                'image' => 'https://example.com/img1.jpg',
                                'active' => true,
                            ],
                            [
                                'id' => 'nh-p2',
                                'code' => 'SKU-2',
                                'name' => 'Sản phẩm Nhanh 2',
                                'description' => 'Mô tả 2',
                                'prices' => ['retail' => 200000],
                                'inventory' => ['remain' => 0],
                                'active' => false,
                            ],
                        ],
                    ],
                    'paginator' => ['next' => ''], // no more pages
                ];
            }

            return ['code' => 1, 'data' => [], 'paginator' => ['next' => '']];
        });

        // Fake NhanhSettings so forScope() never hits the real connection repo.
        $this->nahSettings = new class {
            private bool $throw = false;
            public function setShouldThrow(bool $v): void { $this->throw = $v; }
            public function forScope(\PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope $scope): self {
                if ($this->throw) {
                    throw new \RuntimeException('Chưa kết nối Nhanh.vn cho tài khoản này.');
                }
                return $this;
            }
            public function credentials(): array { return ['appId' => 'APP', 'businessId' => 'BIZ', 'accessToken' => 'TOK']; }
            public function pageSize(): int { return 100; }
        };
        $this->app = new class(base_path()) extends \Witals\Framework\Application {
            public function __construct(string $basePath)
            {
                parent::__construct($basePath);
            }

            public function config(string $key, mixed $default = null): mixed
            {
                return $default;
            }
        };
        $this->app->instance(\PrestoWorld\Modules\NhanhSync\Nhanh\NhanhSettings::class, $this->nahSettings);

        $this->importer = new CatalogImportService($source, $this->products, $this->app);
    }

    public function test_import_creates_products_from_nhanh(): void
    {
        $summary = $this->importer->importProducts(
            SyncScope::account('user-1'),
            'biz-1',
            'store-1',
            'subsite-1',
            ['page_size' => 10],
        );

        $this->assertSame(2, $summary['created']);
        $this->assertSame(0, $summary['updated']);
        $this->assertSame(2, $summary['total']);

        $p1 = $this->products->findByExternalRef('biz-1', 'subsite-1', 'nh-p1');
        $this->assertNotNull($p1);
        $this->assertSame('Sản phẩm Nhanh 1', $p1['name']);
        $this->assertSame(100000, $p1['price']);
        $this->assertSame(90000, $p1['sale_price']);
        $this->assertSame('SKU-1', $p1['sku']);
        $this->assertSame(5, $p1['stock']);
        $this->assertSame('nhanh', $p1['source']);
        $this->assertSame('nh-p1', $p1['external_ref']);
    }

    public function test_reimport_upserts_instead_of_duplicate(): void
    {
        $this->importer->importProducts(
            SyncScope::account('user-1'), 'biz-1', 'store-1', 'subsite-1', ['page_size' => 10],
        );

        $summary = $this->importer->importProducts(
            SyncScope::account('user-1'), 'biz-1', 'store-1', 'subsite-1', ['page_size' => 10],
        );

        $this->assertSame(0, $summary['created']);
        $this->assertSame(2, $summary['updated']);
        $this->assertSame(2, (int) $this->countProducts());
    }

    public function test_import_records_reference_and_payload_versions(): void
    {
        // Sync reference tables (001 + scope 002) + versioned payloads (003).
        $root = dirname(__DIR__, 4);
        (require $root . '/framework/presto/SyncCore/migrations/001_sync_tables.php')->up($this->db, self::PREFIX);
        (require $root . '/framework/presto/SyncCore/migrations/002_sync_scope.php')->up($this->db, self::PREFIX);
        (require $root . '/framework/presto/SyncCore/migrations/003_sync_payload_versions.php')->up($this->db, self::PREFIX);

        $mappings = new \PrestoWorld\Core\SyncCore\Storage\SyncMappingRepository($this->db, self::PREFIX);
        $payloads = new \PrestoWorld\Core\SyncCore\Storage\SyncPayloadVersionRepository($this->db, self::PREFIX);
        $this->app->instance(\PrestoWorld\Core\SyncCore\Storage\SyncMappingRepository::class, $mappings);
        $this->app->instance(\PrestoWorld\Core\SyncCore\Storage\SyncPayloadVersionRepository::class, $payloads);

        $scope = SyncScope::account('user-1');
        $summary = $this->importer->importProducts(
            $scope, 'biz-1', 'store-1', 'subsite-1', ['page_size' => 10],
        );

        $this->assertSame(2, $summary['versions']);

        $p1 = $this->products->findByExternalRef('biz-1', 'subsite-1', 'nh-p1');
        $mapping = $mappings->find('nhanh', 'product', 'nh-p1', $scope);
        $this->assertNotNull($mapping);
        $this->assertSame((string) $p1['id'], (string) $mapping['local_id'], 'mapping points at the local product row');

        // Re-import appends a second version per reference (one per sync).
        $this->importer->importProducts($scope, 'biz-1', 'store-1', 'subsite-1', ['page_size' => 10]);

        $rows = $payloads->findBetween(0, time() + 1, 'nhanh', 50, 0);
        $this->assertCount(4, $rows);

        $versions = [];
        foreach ($rows as $row) {
            $versions[(string) $row['external_id']][] = (int) $row['version'];
            $this->assertSame('active', $row['status']);
            $this->assertSame(
                (int) $row['synced_at'] + 90 * 86400,
                (int) $row['expires_at'],
                'payload retention is 90 days from synced_at',
            );
        }

        foreach (['nh-p1', 'nh-p2'] as $externalRef) {
            sort($versions[$externalRef]);
            $this->assertSame([1, 2], $versions[$externalRef]);
        }

        $this->assertStringContainsString('Sản phẩm Nhanh 1', (string) $rows[0]['payload'] . (string) $rows[1]['payload'] . (string) $rows[2]['payload'] . (string) $rows[3]['payload']);
    }

    public function test_import_throws_when_no_nhanh_connection(): void
    {
        $this->nahSettings->setShouldThrow(true);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Chưa kết nối Nhanh.vn cho tài khoản này.');

        $this->importer->importProducts(
            SyncScope::account('user-no-conn'), 'biz-1', 'store-1', 'subsite-1',
        );
    }

    public function test_nhanh_api_error_is_propagated(): void
    {
        $source = $this->createMock(NhanhProductSourceInterface::class);
        $source->method('fetchProducts')->willReturn([
            'code' => 0, 'message' => 'Sai access token', 'data' => [],
        ]);
        $importer = new CatalogImportService($source, $this->products, $this->app);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Nhanh.vn: Sai access token');

        $importer->importProducts(
            SyncScope::account('user-1'), 'biz-1', 'store-1', 'subsite-1',
        );
    }

    public function test_invalid_product_is_inserted_but_locked_until_audit(): void
    {
        $payload = ['id' => 'nh-bad', 'code' => 'SKU-BAD', 'name' => '', 'prices' => []];
        $source = $this->createMock(NhanhProductSourceInterface::class);
        $source->method('fetchProducts')->willReturnCallback(static function () use (&$payload): array {
            return [
                'code' => 1,
                'data' => ['items' => [$payload]],
                'paginator' => ['next' => ''],
            ];
        });
        $importer = new CatalogImportService($source, $this->products, $this->app);

        $scope = SyncScope::account('user-1');
        $summary = $importer->importProducts($scope, 'biz-1', 'store-1', 'subsite-1', ['page_size' => 10]);

        $this->assertSame(1, $summary['created']);
        $this->assertSame(1, $summary['locked'], 'failing validation locks, never drops, the row');

        $row = $this->products->findByExternalRef('biz-1', 'subsite-1', 'nh-bad');
        $this->assertNotNull($row, 'invalid products are still inserted');
        $this->assertSame(0, (int) $row['is_active'], 'locked rows cannot be published/sold');
        $this->assertSame('locked', $row['status']);
        $this->assertSame(0, (int) $row['ai_audit'], 'pending audit');
        $this->assertSame(0, (int) $row['manual_audit']);

        $errors = json_decode((string) $row['validation_errors'], true);
        $this->assertIsArray($errors);
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('price', $errors);

        // A re-import that now validates unlocks the row (ai_audit path).
        $payload = ['id' => 'nh-bad', 'code' => 'SKU-BAD', 'name' => 'Đã sửa', 'prices' => ['retail' => 50000]];
        $summary2 = $importer->importProducts($scope, 'biz-1', 'store-1', 'subsite-1', ['page_size' => 10]);

        $this->assertSame(0, $summary2['locked']);
        $this->assertSame(1, $summary2['updated']);

        $row = $this->products->findByExternalRef('biz-1', 'subsite-1', 'nh-bad');
        $this->assertSame(1, (int) $row['is_active']);
        $this->assertSame('active', $row['status']);
        $this->assertSame(1, (int) $row['ai_audit']);
        $this->assertNull($row['validation_errors']);
    }

    public function test_category_import_resolves_parents_and_links_products(): void
    {
        // Sync reference layer (mappings + payload versions).
        $root = dirname(__DIR__, 4);
        (require $root . '/framework/presto/SyncCore/migrations/001_sync_tables.php')->up($this->db, self::PREFIX);
        (require $root . '/framework/presto/SyncCore/migrations/002_sync_scope.php')->up($this->db, self::PREFIX);
        (require $root . '/framework/presto/SyncCore/migrations/003_sync_payload_versions.php')->up($this->db, self::PREFIX);
        $this->app->instance(
            \PrestoWorld\Core\SyncCore\Storage\SyncMappingRepository::class,
            new \PrestoWorld\Core\SyncCore\Storage\SyncMappingRepository($this->db, self::PREFIX),
        );
        $this->app->instance(
            \PrestoWorld\Core\SyncCore\Storage\SyncPayloadVersionRepository::class,
            new \PrestoWorld\Core\SyncCore\Storage\SyncPayloadVersionRepository($this->db, self::PREFIX),
        );

        $categories = new \PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository($this->db, self::PREFIX);
        $this->app->instance(\PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface::class, $categories);

        $source = $this->createMock(NhanhProductSourceInterface::class);
        $source->method('fetchProducts')->willReturn([
            'code' => 1,
            'data' => ['items' => [[
                'id' => 'nh-p1',
                'code' => 'SKU-1',
                'name' => 'Sách Hay',
                'prices' => ['retail' => 100000],
                'categoryId' => 2,
            ]]],
            'paginator' => ['next' => ''],
        ]);
        // Child BEFORE parent in the feed — pass 2 must still link it.
        $source->method('fetchProductCategories')->willReturn([
            'code' => 1,
            'data' => ['items' => [
                ['id' => 2, 'parentId' => 1, 'name' => 'Tiểu thuyết', 'status' => 1],
                ['id' => 1, 'parentId' => 0, 'name' => 'Sách', 'status' => 1],
            ]],
            'paginator' => ['next' => ''],
        ]);
        $source->method('fetchInternalCategories')->willReturn([]);

        $importer = new CatalogImportService($source, $this->products, $this->app);
        $summary = $importer->importProducts(
            SyncScope::account('user-1'), 'biz-1', 'store-1', 'subsite-1', ['page_size' => 10],
        );

        $this->assertSame(2, $summary['categories']['created']);
        $this->assertSame(1, $summary['categories']['linked']);
        $this->assertSame(2, $summary['categories']['versions']);

        $child = $categories->findById('biz-1', 'nhanh:2');
        $this->assertNotNull($child);
        $this->assertSame('nhanh:1', $child['parent_id'], 'child linked to parent despite feed order');
        $this->assertSame('Tiểu thuyết', $child['name']);

        $root2 = $categories->findById('biz-1', 'nhanh:1');
        $this->assertNotNull($root2);
        $this->assertNull($root2['parent_id']);

        // The product's category link resolves against the imported set
        // (ProductRepository::syncCategories writes the unified pivot when
        // bow_product_categories exists — the prod layout).
        $links = $this->db->select('*')
            ->from(self::PREFIX . 'product_categories')
            ->where('business_id', 'biz-1')
            ->run()->fetchAll();
        $this->assertCount(1, $links);
        $this->assertSame('nhanh:2', (string) ((array) $links[0])['category_id']);
    }

    public function test_import_soft_deletes_products_from_disabled_categories(): void
    {
        $categories = new \PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository($this->db, self::PREFIX);
        $categories->save('biz-1', [
            'external_id' => 'nhanh:1', 'name' => 'Sách', 'is_active' => true,
            'store_id' => 'store-1', 'subsite_id' => 'subsite-1',
        ]);
        $categories->save('biz-1', [
            'external_id' => 'nhanh:2', 'name' => 'Tạp chí', 'is_active' => false,
            'store_id' => 'store-1', 'subsite_id' => 'subsite-1',
        ]);

        // BookPress registers its product-import extension into Nhanh's
        // generic registry; mode=enabled_categories comes from the caller
        // options here (in prod: the sub-site's import settings).
        $registry = new \PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry();
        $registry->register(new \PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension($categories));
        $this->app->instance(\PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry::class, $registry);

        $capturedFilters = null;
        $source = $this->createMock(NhanhProductSourceInterface::class);
        $source->method('fetchProducts')->willReturnCallback(function (array $query) use (&$capturedFilters) {
            $capturedFilters = $query['filters'] ?? [];

            return [
                'code' => 1,
                'data' => ['items' => [
                    ['id' => 'nh-p1', 'code' => 'SKU-1', 'name' => 'Sách Hay', 'prices' => ['retail' => 100000], 'categoryId' => 1],
                    ['id' => 'nh-p2', 'code' => 'SKU-2', 'name' => 'Tạp chí Cũ', 'prices' => ['retail' => 50000], 'categoryId' => 2],
                ]],
                'paginator' => ['next' => ''],
            ];
        });

        $importer = new CatalogImportService($source, $this->products, $this->app);
        $summary = $importer->importProducts(
            SyncScope::account('user-1'), 'biz-1', 'store-1', 'subsite-1',
            [
                'page_size' => 10,
                'categories' => false,
                'bookpress_product_import' => ['mode' => 'enabled_categories'],
            ],
        );

        // Server-side: only the enabled category id goes to the API
        // (parent filters include children server-side too).
        $this->assertSame([1], $capturedFilters['categoryIds'] ?? null);

        // Both products are stored; the disabled-category one is
        // soft-deleted so order history keeps resolving it.
        $this->assertSame(2, $summary['created']);
        $this->assertSame(1, $summary['soft_deleted']);
        $this->assertArrayNotHasKey('skipped', $summary);

        $p1 = $this->products->findByExternalRef('biz-1', 'subsite-1', 'nh-p1');
        $p2 = $this->products->findByExternalRef('biz-1', 'subsite-1', 'nh-p2');
        $this->assertNotNull($p1);
        $this->assertNotNull($p2, 'excluded product is still imported (soft-deleted)');
        $this->assertEmpty($p1['is_deleted'] ?? 0);
        $this->assertNotEmpty($p2['is_deleted'] ?? 0);

        // Default search hides soft-deleted rows; explicit filter shows them.
        $visible = $this->products->search('biz-1', ['subsite_id' => 'subsite-1'], 0, 10);
        $this->assertSame(1, $visible['total']);
        $all = $this->products->search('biz-1', ['subsite_id' => 'subsite-1', 'is_deleted' => 'all'], 0, 10);
        $this->assertSame(2, $all['total']);
    }

    public function test_import_resolves_categories_before_filtering_first_import(): void
    {
        // No categories stored yet: the category pull runs first, so the
        // enabled-categories filter sees them and does not soft-delete
        // everything.
        $categoryRepo = new \PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository($this->db, self::PREFIX);
        $this->app->instance(\PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface::class, $categoryRepo);
        $this->app->instance(\Cycle\Database\DatabaseInterface::class, $this->db);
        $registry = new \PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry();
        $registry->register(new \PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension($categoryRepo));
        $this->app->instance(\PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry::class, $registry);

        $source = $this->createMock(NhanhProductSourceInterface::class);
        $source->method('fetchProductCategories')->willReturn([
            'code' => 1,
            'data' => ['items' => [
                ['id' => 1, 'name' => 'Sách', 'parentId' => 0, 'status' => 1],
            ]],
            'paginator' => ['next' => ''],
        ]);
        $source->method('fetchProducts')->willReturn([
            'code' => 1,
            'data' => ['items' => [
                ['id' => 'nh-p1', 'code' => 'SKU-1', 'name' => 'Sách Hay', 'prices' => ['retail' => 100000], 'categoryId' => 1],
            ]],
            'paginator' => ['next' => ''],
        ]);

        $importer = new CatalogImportService($source, $this->products, $this->app);
        $summary = $importer->importProducts(
            SyncScope::account('user-1'), 'biz-1', 'store-1', 'subsite-1',
            [
                'page_size' => 10,
                'bookpress_product_import' => ['mode' => 'enabled_categories'],
            ],
        );

        $this->assertSame(1, $summary['created']);
        $this->assertSame(0, $summary['soft_deleted']);
        $p1 = $this->products->findByExternalRef('biz-1', 'subsite-1', 'nh-p1');
        $this->assertNotNull($p1);
        $this->assertEmpty($p1['is_deleted'] ?? 0);
    }

    public function test_import_sweeps_products_whose_category_was_disabled(): void
    {
        $categories = new \PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository($this->db, self::PREFIX);
        $categories->save('biz-1', [
            'external_id' => 'nhanh:2', 'name' => 'Tạp chí', 'is_active' => false,
            'store_id' => 'store-1', 'subsite_id' => 'subsite-1',
        ]);

        // Product imported earlier while its category was still active.
        $this->products->save('biz-1', [
            'external_id' => 'bp_existing', 'external_ref' => 'nh-old',
            'name' => 'Tạp chí Cũ', 'source' => 'nhanh',
            'store_id' => 'store-1', 'subsite_id' => 'subsite-1', 'is_deleted' => false,
        ]);
        $this->products->syncCategories('biz-1', 'bp_existing', ['nhanh:2']);

        $this->app->instance(\Cycle\Database\DatabaseInterface::class, $this->db);
        $registry = new \PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry();
        $registry->register(new \PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension($categories));
        $this->app->instance(\PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry::class, $registry);

        // The server-side categoryIds filter means the API returns
        // nothing for the disabled category this run.
        $source = $this->createMock(NhanhProductSourceInterface::class);
        $source->method('fetchProducts')->willReturn([
            'code' => 1, 'data' => ['items' => []], 'paginator' => ['next' => ''],
        ]);

        $importer = new CatalogImportService($source, $this->products, $this->app);
        $summary = $importer->importProducts(
            SyncScope::account('user-1'), 'biz-1', 'store-1', 'subsite-1',
            [
                'page_size' => 10,
                'categories' => false,
                'bookpress_product_import' => ['mode' => 'enabled_categories'],
            ],
        );

        $this->assertSame(1, $summary['soft_deleted'], 'stored product swept to soft-delete');

        $row = $this->products->findById('biz-1', 'bp_existing', 'subsite-1');
        $this->assertNotNull($row, 'findById still resolves for order history');
        $this->assertNotEmpty($row['is_deleted'] ?? 0);
    }

    private function app(): \Witals\Framework\Application
    {
        return new class(base_path()) extends \Witals\Framework\Application {
            public function __construct(string $basePath)
            {
                parent::__construct($basePath);
            }

            public function config(string $key, mixed $default = null): mixed
            {
                if ($key === 'nhanh-sync.sync.page_size') {
                    return 100;
                }
                return $default;
            }
        };
    }

    private function countProducts(): int
    {
        $row = $this->db->select('COUNT(*)')->from(self::PREFIX . 'products')->run()->fetch();
        $row = is_array($row) ? $row : [];

        foreach ($row as $v) {
            return (int) $v;
        }

        return 0;
    }
}
