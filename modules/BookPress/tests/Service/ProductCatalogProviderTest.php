<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider;
use PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository;

/**
 * ProductCatalogProvider::productDetail() — found / not-found / inactive /
 * wrong subsite / empty subsiteId paths.
 *
 * Uses real in-memory SQLite (same setup as ProductRepositoryTest) so the
 * subsite_id DB scope added in the review-fixes commit is exercised end-to-end
 * rather than mocked.
 */
class ProductCatalogProviderTest extends TestCase
{
    private const PREFIX = 'pw_';

    private const BIZ    = 'biz-1';

    private const SUB    = 'sub-1';

    private const SUB2   = 'sub-2';

    private DatabaseInterface $db;

    private ProductCatalogProvider $provider;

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
        (require $root . '/modules/BookPress/Migrations/008_unified_products_bow_products.php')->up($this->db, self::PREFIX);
        (require $root . '/database/migrations/2026_11_07_000002_bow_products_audit_flags.php')->up($this->db, self::PREFIX);

        $products   = new ProductRepository($this->db, self::PREFIX);
        $categories = new CategoryRepository($this->db, self::PREFIX);

        $this->provider = new ProductCatalogProvider(
            $products,
            $categories,
            $this->db,
            self::PREFIX,
        );
    }

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    private function repo(): ProductRepository
    {
        return new ProductRepository($this->db, self::PREFIX);
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    public function test_productDetail_returns_product_data_when_found(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id' => 'book-1',
            'name'        => 'Dune',
            'price'       => 150000,
            'sale_price'  => 120000,
            'is_active'   => true,
            'subsite_id'  => self::SUB,
        ]);

        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'book-1');

        $this->assertArrayNotHasKey('not_found', $result);
        $this->assertArrayHasKey('product', $result);
        $this->assertSame('Dune', $result['product']['name']);
        $this->assertArrayHasKey('price', $result['product']);
        $this->assertArrayHasKey('sale_price', $result['product']);
        $this->assertArrayHasKey('image', $result['product']);
    }

    public function test_productDetail_404_when_product_not_found(): void
    {
        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'missing-id');

        $this->assertSame(['not_found' => true], $result);
    }

    public function test_productDetail_404_when_product_inactive(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id' => 'inactive-book',
            'name'        => 'Out of Print',
            'price'       => 80000,
            'is_active'   => false,
            'subsite_id'  => self::SUB,
        ]);

        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'inactive-book');

        $this->assertSame(['not_found' => true], $result);
    }

    public function test_productDetail_404_when_wrong_subsite(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id' => 'subsite2-book',
            'name'        => 'Exclusive Title',
            'price'       => 200000,
            'is_active'   => true,
            'subsite_id'  => self::SUB2,
        ]);

        // Requesting via subsite 1 must not expose a subsite-2 product.
        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'subsite2-book');

        $this->assertSame(['not_found' => true], $result);

        // Requesting via the correct subsite succeeds.
        $result2 = $this->provider->productDetail(self::SUB2, self::BIZ, 'subsite2-book');
        $this->assertArrayHasKey('product', $result2);
    }

    public function test_productDetail_404_when_empty_subsite_id(): void
    {
        // A storefront request without a subsite context must fail-closed;
        // it should never expose any product regardless of the product's scope.
        $result = $this->provider->productDetail('', self::BIZ, 'any-id');

        $this->assertSame(['not_found' => true], $result);
    }

    public function test_productDetail_fetches_by_numeric_internal_id(): void
    {
        // The URL /bookpress/<site>/product/59164 carries the internal `id`
        // column (a numeric autoincrement), not the external_id string.
        $saved = $this->repo()->save(self::BIZ, [
            'external_id' => 'nhanh-99',
            'name'        => 'Numeric ID Book',
            'price'       => 95000,
            'is_active'   => true,
            'subsite_id'  => self::SUB,
        ]);

        $numericId = (string) ($saved['id'] ?? '');
        $this->assertNotSame('', $numericId, 'save must return an id');

        $result = $this->provider->productDetail(self::SUB, self::BIZ, $numericId);

        $this->assertArrayHasKey('product', $result, 'numeric internal id lookup must succeed');
        $this->assertSame('Numeric ID Book', $result['product']['name']);
    }

    public function test_productDetail_escapes_name_and_description(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id' => 'xss-book',
            'name'        => '<script>alert(1)</script>',
            'description' => '<b>Mô tả</b> <script>evil()</script>',
            'price'       => 50000,
            'is_active'   => true,
            'subsite_id'  => self::SUB,
        ]);

        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'xss-book');

        $this->assertArrayHasKey('product', $result);
        $this->assertStringNotContainsString('<script>', $result['product']['name']);
        $this->assertStringNotContainsString('<script>', $result['product']['description']);
    }

    /**
     * Regression: categoryCounts() must not fatal when the soft-delete
     * migration has not run yet on an older install.
     */
    public function test_home_renders_without_soft_delete_column(): void
    {
        $result = $this->provider->home(self::SUB, self::BIZ);

        $this->assertArrayHasKey('home_products', $result);
        $this->assertArrayHasKey('category_filter', $result);
    }

    public function test_home_renders_with_soft_delete_column(): void
    {
        (require dirname(__DIR__, 4) . '/database/migrations/2026_12_12_000001_bow_products_soft_delete.php')
            ->up($this->db, self::PREFIX);

        $provider = new ProductCatalogProvider(
            new ProductRepository($this->db, self::PREFIX),
            new CategoryRepository($this->db, self::PREFIX),
            $this->db,
            self::PREFIX,
        );

        $result = $provider->home(self::SUB, self::BIZ);

        $this->assertArrayHasKey('home_products', $result);
        $this->assertArrayHasKey('category_filter', $result);
    }

    public function test_productDetail_resolves_pretty_html_url_and_payload_fallbacks(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id'     => '40111',
            'name'            => '36 truyện ngắn Hà Nội - Quốc Văn 2010 (Truyện Ngắn) BGB',
            'slug'            => '36-truyen-ngan-ha-noi-quoc-van-2010-truyen-ngan-bgb',
            'price'           => 75000,
            'stock'           => 1,
            'stock_on_hand'   => 0,
            'stock_reserved'  => 0,
            'stock_available' => 0,
            'image'           => '',
            'payload'         => [
                'images' => [
                    'avatar' => 'https://pos.nvncdn.com/fd8fa9-218756/ps/cover.jpeg',
                ],
            ],
            'is_active'       => true,
            'subsite_id'      => self::SUB,
        ]);

        $pretty = '36-truyen-ngan-ha-noi-quoc-van-2010-truyen-ngan-bgb-40111.html';
        $result = $this->provider->productDetail(self::SUB, self::BIZ, $pretty);

        $this->assertArrayHasKey('product', $result);
        $this->assertSame($pretty, $result['canonical_slug']);
        $this->assertSame('/bookpress/sub-1/product/' . $pretty, $result['product']['url']);
        $this->assertSame('1', $result['product']['stock']);
        $this->assertSame('https://pos.nvncdn.com/fd8fa9-218756/ps/cover.jpeg', $result['product']['image']);

        // Home card links must also use the pretty .html format.
        $home = $this->provider->home(self::SUB, self::BIZ);
        $this->assertStringContainsString('/bookpress/sub-1/product/' . $pretty, $home['home_products']);
    }

    public function test_productDetail_resolves_pretty_html_url_with_hyphenated_external_id(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id' => 'book-1',
            'name'        => 'Dune',
            'slug'        => 'dune',
            'price'       => 120000,
            'is_active'   => true,
            'subsite_id'  => self::SUB,
        ]);

        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'dune-book-1.html');
        $this->assertArrayHasKey('product', $result);
        $this->assertSame('Dune', $result['product']['name']);
    }

    public function test_clean_urls_on_custom_domain_host(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id' => 'clean-book',
            'name'        => 'Clean URL Book',
            'slug'        => 'clean-url-book',
            'price'       => 60000,
            'is_active'   => true,
            'subsite_id'  => self::SUB,
        ]);

        $subsite = [
            'subsite_id' => 'cheephub',
            'custom_domain' => 'sachcugiare.vn',
            'ssl_status' => 'active',
        ];

        // On sachcugiare.vn the storefront is clean: /product/…, /catalog.
        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'clean-book', $subsite, 'sachcugiare.vn');
        $this->assertArrayHasKey('product', $result);
        $this->assertSame('/product/clean-url-book-clean-book.html', $result['product']['url']);
        $this->assertStringContainsString('href="/catalog"', $result['product']['breadcrumb']);

        $home = $this->provider->home(self::SUB, self::BIZ, $subsite, 'sachcugiare.vn');
        $this->assertSame('/catalog', $home['catalog_url']);
        $this->assertSame('', $home['base_path']);
        $this->assertStringContainsString('href="/product/clean-url-book-clean-book.html"', $home['home_products']);
        $this->assertStringNotContainsString('/bookpress/', $home['home_products']);
    }

    public function test_prefixed_urls_on_main_host_even_with_custom_domain(): void
    {
        $this->repo()->save(self::BIZ, [
            'external_id' => 'main-book',
            'name'        => 'Main Host Book',
            'slug'        => 'main-host-book',
            'price'       => 60000,
            'is_active'   => true,
            'subsite_id'  => self::SUB,
        ]);

        $subsite = [
            'subsite_id' => 'cheephub',
            'custom_domain' => 'sachcugiare.vn',
            'ssl_status' => 'active',
        ];

        $result = $this->provider->productDetail(self::SUB, self::BIZ, 'main-book', $subsite, 'bookowl.org');
        $this->assertArrayHasKey('product', $result);
        // Relative links must stay prefixed on the main host, otherwise
        // /product/… would hit the main site instead of the sub-site.
        $this->assertSame('/bookpress/cheephub/product/main-host-book-main-book.html', $result['product']['url']);
    }
}
