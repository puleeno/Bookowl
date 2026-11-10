<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Storage;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\TagRepository;

/**
 * BookPress catalog repositories on in-memory sqlite.
 * Each product/category/tag belongs to one sub-site (business_id + subsite_id),
 * owned by a store — completely independent from Ecommerce/BookCatalog.
 */
class CatalogRepositoryTest extends TestCase
{
    private const PREFIX = 'bp_test_';

    private DatabaseInterface $db;

    private ProductRepositoryInterface $products;

    private CategoryRepositoryInterface $categories;

    private TagRepositoryInterface $tags;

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

        $this->products = new ProductRepository($this->db, self::PREFIX);
        $this->categories = new CategoryRepository($this->db, self::PREFIX);
        $this->tags = new TagRepository($this->db, self::PREFIX);
    }

    protected function tearDown(): void
    {
        foreach (['bp_test_product_variants', 'bp_test_product_attributes', 'bp_test_product_brands', 'bp_test_product_tags', 'bp_test_product_categories', 'bp_test_products', 'bp_test_bookpress_product_tags', 'bp_test_bookpress_product_categories', 'bp_test_bookpress_tags', 'bp_test_bookpress_categories'] as $name) {
            if ($this->db->hasTable($name)) {
                $schema = $this->db->table($name)->getSchema();
                $schema->declareDropped();
                $schema->save();
            }
        }

        parent::tearDown();
    }

    public function test_products_are_scoped_by_business_and_subsite(): void
    {
        $p1 = $this->products->save('biz-1', [
            'store_id' => 'store-1',
            'subsite_id' => 'site-a',
            'name' => 'Sách A',
            'source' => 'manual',
            'price' => 100000,
        ]);
        $p2 = $this->products->save('biz-2', [
            'store_id' => 'store-2',
            'subsite_id' => 'site-b',
            'name' => 'Sách B',
            'source' => 'manual',
            'price' => 200000,
        ]);

        $a = $this->products->search('biz-1', ['subsite_id' => 'site-a'], 0, 10);
        $this->assertSame(1, $a['total']);
        $this->assertSame('Sách A', $a['items'][0]['name']);

        $b = $this->products->search('biz-2', ['subsite_id' => 'site-b'], 0, 10);
        $this->assertSame(1, $b['total']);
        $this->assertSame('Sách B', $b['items'][0]['name']);

        // biz-2 queries see nothing of site-a.
        $this->assertSame(0, $this->products->search('biz-2', ['subsite_id' => 'site-a'], 0, 10)['total']);
    }

    public function test_external_ref_unique_and_reimport_upserts(): void
    {
        $first = $this->products->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a',
            'name' => 'Sách X', 'source' => 'nhanh', 'external_ref' => 'nhanh-123', 'price' => 50000,
        ]);
        $this->assertSame('Sách X', $first['name']);

        // Raw duplicate insert for the same (business_id, external_id) violates
        // the unified table's unique index.
        $this->expectException(\Throwable::class);
        $this->db->insert(self::PREFIX . 'products')->values([
            'business_id' => 'biz-1',
            'external_id' => $first['external_id'],
            'source' => 'nhanh',
            'external_ref' => 'nhanh-123',
            'name' => 'Dup',
            'price' => 0,
            'created_at' => time(),
            'updated_at' => time(),
        ])->run();

        // Re-import upserts via save() (same external_id).
        $second = $this->products->save('biz-1', array_merge($first, ['price' => 60000, 'external_id' => $first['external_id']]));
        $this->assertSame($first['id'], $second['id']);
        $this->assertSame(60000, (int) $second['price']);
        $this->assertSame(1, (int) $this->db->table(self::PREFIX . 'products')->where('external_ref', 'nhanh-123')->run()->fetchSingle());
    }

    public function test_find_by_external_ref_for_import(): void
    {
        $saved = $this->products->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a',
            'name' => 'Nhập từ Nhanh', 'source' => 'nhanh', 'external_ref' => 'nh-456', 'price' => 120000,
        ]);

        $found = $this->products->findByExternalRef('biz-1', 'site-a', 'nh-456');
        $this->assertNotNull($found);
        $this->assertSame('Nhập từ Nhanh', $found['name']);

        $this->assertNull($this->products->findByExternalRef('biz-1', 'site-a', 'nope'));
        $this->assertNull($this->products->findByExternalRef('biz-2', 'site-a', 'nh-456'));
    }

    public function test_categories_free_form_and_tree(): void
    {
        $parent = $this->categories->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a',
            'name' => 'Văn học', 'slug' => 'van-hoc',
        ]);
        $child = $this->categories->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a',
            'name' => 'Tiểu thuyết', 'parent_id' => $parent['external_id'],
        ]);

        $tree = $this->categories->tree('biz-1', 'site-a');
        $this->assertCount(1, $tree);
        $this->assertSame('Văn học', $tree[0]['name']);
        $this->assertCount(1, $tree[0]['children']);
        $this->assertSame('Tiểu thuyết', $tree[0]['children'][0]['name']);

        // Other sub-site does not see these categories.
        $this->assertSame([], $this->categories->tree('biz-1', 'site-b'));
    }

    public function test_system_category_id_optional_link(): void
    {
        $c = $this->categories->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a',
            'name' => 'Tự do', 'system_category_id' => null,
        ]);
        $this->assertNull($c['system_category_id']);

        $linked = $this->categories->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a',
            'name' => 'Liên hệ', 'system_category_id' => 'sys-cat-1',
        ]);
        $this->assertSame('sys-cat-1', $linked['system_category_id']);

        $found = $this->categories->search('biz-1', ['system_category_id' => 'sys-cat-1'], 0, 10);
        $this->assertSame(1, $found['total']);
    }

    public function test_tags(): void
    {
        $t = $this->tags->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a',
            'name' => 'Bán chạy', 'slug' => 'ban-chay',
        ]);
        $this->assertNotEmpty($t['external_id']);

        $bySlug = $this->tags->findBySlug('biz-1', 'site-a', 'ban-chay');
        $this->assertNotNull($bySlug);
        $this->assertSame('Bán chạy', $bySlug['name']);

        $all = $this->tags->search('biz-1', ['subsite_id' => 'site-a'], 0, 10);
        $this->assertSame(1, $all['total']);
    }

    public function test_product_tags_pivot(): void
    {
        $product = $this->products->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a', 'name' => 'Sách', 'price' => 100000,
        ]);
        $cat = $this->categories->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a', 'name' => 'Danh mục',
        ]);
        $tag = $this->tags->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a', 'name' => 'Tag',
        ]);

        $this->products->syncCategories('biz-1', $product['external_id'], [$cat['external_id']]);
        $this->products->syncTags('biz-1', $product['external_id'], [$tag['external_id']]);

        $withRelations = $product;
        $withRelations['categories'] = $this->products->categoriesOf('biz-1', $product['external_id']);
        $withRelations['tags'] = $this->products->tagsOf('biz-1', $product['external_id']);

        $this->assertCount(1, $withRelations['categories']);
        $this->assertCount(1, $withRelations['tags']);
        $this->assertSame($cat['external_id'], $withRelations['categories'][0]['external_id']);
        $this->assertSame($tag['external_id'], $withRelations['tags'][0]['external_id']);

        // Re-sync replaces links.
        $this->products->syncCategories('biz-1', $product['external_id'], []);
        $this->assertSame(0, count($this->products->categoriesOf('biz-1', $product['external_id'])));
    }

    public function test_delete_product_removes_pivots(): void
    {
        $product = $this->products->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a', 'name' => 'Sách',
        ]);
        $cat = $this->categories->save('biz-1', [
            'store_id' => 's1', 'subsite_id' => 'site-a', 'name' => 'Danh mục',
        ]);
        $this->products->syncCategories('biz-1', $product['external_id'], [$cat['external_id']]);

        $this->assertTrue($this->products->delete('biz-1', $product['external_id']));
        $this->assertNull($this->products->findById('biz-1', $product['external_id']));
        $this->assertSame(0, count($this->products->categoriesOf('biz-1', $product['external_id'])));
    }
}
