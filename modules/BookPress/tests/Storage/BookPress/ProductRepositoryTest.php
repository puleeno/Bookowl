<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Storage\BookPress;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\TagRepository;

/**
 * BookPress product catalog repository on in-memory sqlite.
 *
 * Covers: CRUD, external_id/external_ref identity, business_id scoping,
 * upsert semantics, category/tag pivot links.
 */
class ProductRepositoryTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private ProductRepositoryInterface $repo;

    private string $biz = 'biz-owner-1';

    private string $sub = 'subsite-1';

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $this->db = (new DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 5);
        $migration = require $root . '/modules/BookPress/Migrations/006_bookpress_catalog.php';
        $migration->up($this->db, self::PREFIX);
        // Products live in bow_products (unified) — 006 no longer creates
        // bookpress_products, so run the unified table + audit columns too.
        (require $root . '/modules/BookPress/Migrations/008_unified_products_bow_products.php')->up($this->db, self::PREFIX);
        (require $root . '/database/migrations/2026_11_07_000002_bow_products_audit_flags.php')->up($this->db, self::PREFIX);

        $this->repo = new ProductRepository($this->db, self::PREFIX);
    }

    public function test_save_creates_product_and_can_find_by_id(): void
    {
        $saved = $this->repo->save($this->biz, [
            'external_id' => 'prod-1',
            'name' => 'Cuốn sách đầu',
            'sku' => 'SKU-001',
            'price' => 120000,
            'stock' => 10,
            'is_active' => true,
            'source' => 'manual',
        ]);

        $this->assertSame('prod-1', $saved['external_id']);
        $this->assertSame('Cuốn sách đầu', $saved['name']);
        $this->assertSame(120000, $saved['price']);
        $this->assertSame(10, $saved['stock']);
        $this->assertTrue($saved['is_active']);
        $this->assertSame('manual', $saved['source']);
        $this->assertSame('cuon-sach-dau', $saved['slug']);

        $found = $this->repo->findById($this->biz, 'prod-1');
        $this->assertNotNull($found);
        $this->assertSame('prod-1', $found['external_id']);
        $this->assertSame('Cuốn sách đầu', $found['name']);
    }

    public function test_find_by_external_ref_for_nhanh_import(): void
    {
        $this->repo->save($this->biz, [
            'external_id' => 'prod-ext-1',
            'name' => 'Sản phẩm Nhanh',
            'subsite_id' => 'subsite-1',
            'source' => 'nhanh',
            'external_ref' => 'nhanh-prod-99',
            'price' => 50000,
        ]);

        $found = $this->repo->findByExternalRef($this->biz, 'subsite-1', 'nhanh-prod-99');
        $this->assertNotNull($found);
        $this->assertSame('nhanh-prod-99', $found['external_ref']);
        $this->assertSame('nhanh', $found['source']);

        // Wrong subsite should still find it (external_ref is global per biz + subsite filter only when passed).
        $this->assertNull($this->repo->findByExternalRef($this->biz, 'other-subsite', 'nhanh-prod-99'));
        $this->assertNull($this->repo->findByExternalRef($this->biz, 'subsite-1', 'nope'));
    }

    public function test_find_by_id_with_subsite_scope_is_fail_closed(): void
    {
        $this->repo->save($this->biz, [
            'external_id' => 'scoped-prod',
            'name' => 'Sách của Sub A',
            'price' => 60000,
            'subsite_id' => 'sub-a',
        ]);

        // With the correct subsite_id the lookup succeeds.
        $found = $this->repo->findById($this->biz, 'scoped-prod', 'sub-a');
        $this->assertNotNull($found);
        $this->assertSame('scoped-prod', $found['external_id']);

        // With a wrong subsite_id — even from the same business — returns null.
        $this->assertNull($this->repo->findById($this->biz, 'scoped-prod', 'sub-b'));

        // Without a subsiteId (admin/legacy path) still finds by business_id only.
        $noScope = $this->repo->findById($this->biz, 'scoped-prod');
        $this->assertNotNull($noScope);
    }

    public function test_find_by_id_numeric_slug(): void
    {
        $saved = $this->repo->save($this->biz, [
            'external_id' => 'ext-numeric',
            'name' => 'Numeric slug book',
            'price' => 75000,
            'subsite_id' => 'sub-1',
        ]);
        $numericId = (string) ($saved['id'] ?? '');
        $this->assertNotSame('', $numericId);

        // Numeric internal id should resolve with subsite scope.
        $found = $this->repo->findById($this->biz, $numericId, 'sub-1');
        $this->assertNotNull($found);
        $this->assertSame('Numeric slug book', $found['name']);

        // Wrong subsite returns null even for numeric id.
        $this->assertNull($this->repo->findById($this->biz, $numericId, 'sub-wrong'));
    }

    public function test_upsert_by_external_id_does_not_duplicate(): void
    {
        $first = $this->repo->save($this->biz, ['external_id' => 'prod-u', 'name' => 'A', 'price' => 1000]);
        $second = $this->repo->save($this->biz, ['external_id' => 'prod-u', 'name' => 'B', 'price' => 2000]);

        $this->assertSame($first['external_id'], $second['external_id']);
        $this->assertSame('B', $second['name']);
        $this->assertSame(2000, $second['price']);
        $this->assertSame(1, (int) $this->countProducts());
    }

    public function test_business_id_scoping_is_strict(): void
    {
        $this->repo->save($this->biz, ['external_id' => 'p1', 'name' => 'Owner 1']);
        $this->repo->save('biz-other', ['external_id' => 'p1', 'name' => 'Owner 2']);

        $this->assertSame(1, count($this->repo->search($this->biz, [], 0, 10)['items']));
        $this->assertSame(1, count($this->repo->search('biz-other', [], 0, 10)['items']));
        $this->assertNull($this->repo->findById($this->biz, 'missing'));
    }

    public function test_search_filters_keyword_and_is_active(): void
    {
        $this->repo->save($this->biz, ['external_id' => 'a', 'name' => 'Apple book', 'is_active' => true]);
        $this->repo->save($this->biz, ['external_id' => 'b', 'name' => 'Banana book', 'is_active' => false]);
        $this->repo->save($this->biz, ['external_id' => 'c', 'name' => 'Orange book', 'is_active' => true]);

        $active = $this->repo->search($this->biz, ['is_active' => true], 0, 10);
        $this->assertSame(2, $active['total']);

        $kw = $this->repo->search($this->biz, ['keyword' => 'apple'], 0, 10);
        $this->assertSame(1, $kw['total']);
        $this->assertSame('Apple book', $kw['items'][0]['name']);
    }

    public function test_category_and_tag_pivot_links(): void
    {
        $this->repo->save($this->biz, ['external_id' => 'p-cat', 'name' => 'Product C', 'subsite_id' => $this->sub]);
        $catRepo = new CategoryRepository($this->db, self::PREFIX);
        $catRepo->save($this->biz, ['external_id' => 'cat-1', 'name' => 'Cat 1', 'subsite_id' => $this->sub]);
        $catRepo->save($this->biz, ['external_id' => 'cat-2', 'name' => 'Cat 2', 'subsite_id' => $this->sub]);
        $tagRepo = new TagRepository($this->db, self::PREFIX);
        $tagRepo->save($this->biz, ['external_id' => 'tag-1', 'name' => 'Tag 1', 'subsite_id' => $this->sub]);

        $this->repo->syncCategories($this->biz, 'p-cat', ['cat-1', 'cat-2']);
        $this->repo->syncTags($this->biz, 'p-cat', ['tag-1']);

        $cats = $this->repo->categoriesOf($this->biz, 'p-cat');
        $this->assertSame(2, count($cats));
        $this->assertSame(['cat-1', 'cat-2'], array_column($cats, 'external_id'));

        $tags = $this->repo->tagsOf($this->biz, 'p-cat');
        $this->assertSame(1, count($tags));
        $this->assertSame('tag-1', $tags[0]['external_id']);

        // Re-sync replaces.
        $this->repo->syncCategories($this->biz, 'p-cat', ['cat-1']);
        $catsAgain = $this->repo->categoriesOf($this->biz, 'p-cat');
        $this->assertSame(['cat-1'], array_column($catsAgain, 'external_id'));
    }

    public function test_delete_removes_product_and_its_links(): void
    {
        $this->repo->save($this->biz, ['external_id' => 'p-del', 'name' => 'To delete']);
        $concrete = new ProductRepository($this->db, self::PREFIX);
        $concrete->syncCategories($this->biz, 'p-del', ['cat-1']);
        $concrete->syncTags($this->biz, 'p-del', ['tag-1']);

        $this->assertTrue($this->repo->delete($this->biz, 'p-del'));
        $this->assertNull($this->repo->findById($this->biz, 'p-del'));
        $this->assertSame([], $concrete->categoriesOf($this->biz, 'p-del'));
        $this->assertSame([], $concrete->tagsOf($this->biz, 'p-del'));

        // Deleting a non-existent product returns false.
        $this->assertFalse($this->repo->delete($this->biz, 'nope'));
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
