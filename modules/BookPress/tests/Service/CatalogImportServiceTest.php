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
        $row = $this->db->select('COUNT(*)')->from(self::PREFIX . 'bookpress_products')->run()->fetch();
        $row = is_array($row) ? $row : [];

        foreach ($row as $v) {
            return (int) $v;
        }

        return 0;
    }
}
