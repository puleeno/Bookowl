<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Storage\BookPress;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository;

/**
 * BookPress category repository — free-form categories per sub-site,
 * optional link to system category (system_category_id).
 */
class CategoryRepositoryTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private CategoryRepositoryInterface $repo;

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

        $this->repo = new CategoryRepository($this->db, self::PREFIX);
    }

    public function test_save_creates_category_with_auto_slug(): void
    {
        $saved = $this->repo->save($this->biz, [
            'external_id' => 'cat-1',
            'name' => 'Văn học',
            'subsite_id' => $this->sub,
            'sort_order' => 2,
        ]);

        $this->assertSame('cat-1', $saved['external_id']);
        $this->assertSame('Văn học', $saved['name']);
        $this->assertSame('van-hoc', $saved['slug']);
        $this->assertSame(2, $saved['sort_order']);
        $this->assertTrue($saved['is_active']);
        $this->assertNull($saved['system_category_id']);

        $found = $this->repo->findById($this->biz, 'cat-1');
        $this->assertNotNull($found);
        $this->assertSame('van-hoc', $found['slug']);
    }

    public function test_find_by_slug_is_scoped_to_subsite(): void
    {
        $this->repo->save($this->biz, ['external_id' => 'c1', 'name' => 'Kinh doanh', 'subsite_id' => $this->sub, 'slug' => 'kinh-doanh']);
        $this->repo->save($this->biz, ['external_id' => 'c2', 'name' => 'Kinh doanh khác', 'subsite_id' => 'other-sub', 'slug' => 'kinh-doanh']);

        $this->assertNotNull($this->repo->findBySlug($this->biz, $this->sub, 'kinh-doanh'));
        $this->assertNotNull($this->repo->findBySlug($this->biz, 'other-sub', 'kinh-doanh'));
        $this->assertNull($this->repo->findBySlug($this->biz, $this->sub, 'khong-ton-tai'));
    }

    public function test_tree_returns_nested_children(): void
    {
        $parent = $this->repo->save($this->biz, [
            'external_id' => 'cat-parent', 'name' => 'Cha', 'subsite_id' => $this->sub, 'sort_order' => 1,
        ]);
        $child1 = $this->repo->save($this->biz, [
            'external_id' => 'cat-child-1', 'name' => 'Con 1', 'subsite_id' => $this->sub, 'parent_id' => 'cat-parent', 'sort_order' => 1,
        ]);
        $child2 = $this->repo->save($this->biz, [
            'external_id' => 'cat-child-2', 'name' => 'Con 2', 'subsite_id' => $this->sub, 'parent_id' => 'cat-parent', 'sort_order' => 2,
        ]);
        // Different subsite must not appear in the tree.
        $this->repo->save($this->biz, [
            'external_id' => 'cat-other', 'name' => 'Khác', 'subsite_id' => 'other-sub', 'parent_id' => 'cat-parent',
        ]);

        $tree = $this->repo->tree($this->biz, $this->sub);

        $this->assertSame(1, count($tree));
        $this->assertSame('cat-parent', $tree[0]['external_id']);
        $this->assertSame(2, count($tree[0]['children']));
        $childIds = array_column($tree[0]['children'], 'external_id');
        $this->assertSame(['cat-child-1', 'cat-child-2'], $childIds);
    }

    public function test_system_category_link_is_optional_and_filterable(): void
    {
        $this->repo->save($this->biz, ['external_id' => 'c1', 'name' => 'Có liên kết', 'subsite_id' => $this->sub, 'system_category_id' => 'sys-cat-5']);
        $this->repo->save($this->biz, ['external_id' => 'c2', 'name' => 'Không liên kết', 'subsite_id' => $this->sub]);

        $linked = $this->repo->search($this->biz, ['system_category_id' => 'sys-cat-5'], 0, 10);
        $this->assertSame(1, $linked['total']);
        $this->assertSame('c1', $linked['items'][0]['external_id']);
    }

    public function test_business_scoping_and_delete_reparents_children(): void
    {
        $this->repo->save($this->biz, ['external_id' => 'c1', 'name' => 'Owner 1', 'subsite_id' => $this->sub]);
        $this->repo->save('biz-other', ['external_id' => 'c1', 'name' => 'Owner 2', 'subsite_id' => $this->sub]);

        $this->assertSame(1, $this->repo->search($this->biz, [], 0, 10)['total']);
        $this->assertSame(1, $this->repo->search('biz-other', [], 0, 10)['total']);

        $parent = $this->repo->save($this->biz, ['external_id' => 'p', 'name' => 'Parent', 'subsite_id' => $this->sub]);
        $child = $this->repo->save($this->biz, ['external_id' => 'ch', 'name' => 'Child', 'subsite_id' => $this->sub, 'parent_id' => 'p']);

        $this->assertTrue($this->repo->delete($this->biz, 'p'));
        $reparented = $this->repo->findById($this->biz, 'ch');
        $this->assertNull($reparented['parent_id']);
    }
}
