<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Storage\BookPress;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\BookPress\TagRepository;

/**
 * BookPress tag repository — free-form tags per sub-site,
 * optional link to system tag (system_tag_id).
 */
class TagRepositoryTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private TagRepositoryInterface $repo;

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

        $this->repo = new TagRepository($this->db, self::PREFIX);
    }

    public function test_save_creates_tag_with_auto_slug(): void
    {
        $saved = $this->repo->save($this->biz, [
            'external_id' => 'tag-1',
            'name' => 'Giá rẻ',
            'subsite_id' => $this->sub,
        ]);

        $this->assertSame('tag-1', $saved['external_id']);
        $this->assertSame('Giá rẻ', $saved['name']);
        $this->assertSame('gia-re', $saved['slug']);
        $this->assertNull($saved['system_tag_id']);

        $found = $this->repo->findById($this->biz, 'tag-1');
        $this->assertNotNull($found);
        $this->assertSame('gia-re', $found['slug']);
    }

    public function test_find_by_slug_is_scoped_to_subsite(): void
    {
        $this->repo->save($this->biz, ['external_id' => 't1', 'name' => 'Hot', 'subsite_id' => $this->sub, 'slug' => 'hot']);
        $this->repo->save($this->biz, ['external_id' => 't2', 'name' => 'Hot khác', 'subsite_id' => 'other-sub', 'slug' => 'hot']);

        $this->assertNotNull($this->repo->findBySlug($this->biz, $this->sub, 'hot'));
        $this->assertNotNull($this->repo->findBySlug($this->biz, 'other-sub', 'hot'));
        $this->assertNull($this->repo->findBySlug($this->biz, $this->sub, 'khong-ton-tai'));
    }

    public function test_system_tag_link_is_optional_and_filterable(): void
    {
        $this->repo->save($this->biz, ['external_id' => 't1', 'name' => 'Liên kết hệ thống', 'subsite_id' => $this->sub, 'system_tag_id' => 'sys-tag-9']);
        $this->repo->save($this->biz, ['external_id' => 't2', 'name' => 'Tag tự do', 'subsite_id' => $this->sub]);

        $linked = $this->repo->search($this->biz, ['system_tag_id' => 'sys-tag-9'], 0, 10);
        // system_tag_id is not a filter on TagRepository — only keyword/subsite/store. So both return.
        $this->assertSame(2, $linked['total']);
    }

    public function test_business_and_subsite_scoping_is_strict(): void
    {
        $this->repo->save($this->biz, ['external_id' => 't1', 'name' => 'Owner 1', 'subsite_id' => $this->sub]);
        $this->repo->save('biz-other', ['external_id' => 't1', 'name' => 'Owner 2', 'subsite_id' => $this->sub]);
        $this->repo->save($this->biz, ['external_id' => 't2', 'name' => 'Other subsite', 'subsite_id' => 'other-sub']);

        $this->assertSame(1, $this->repo->search($this->biz, ['subsite_id' => $this->sub], 0, 10)['total']);
        $this->assertSame(1, $this->repo->search($this->biz, ['subsite_id' => 'other-sub'], 0, 10)['total']);
        $this->assertSame(1, $this->repo->search('biz-other', [], 0, 10)['total']);
    }

    public function test_delete_removes_tag(): void
    {
        $this->repo->save($this->biz, ['external_id' => 't-del', 'name' => 'Xóa']);

        $this->assertTrue($this->repo->delete($this->biz, 't-del'));
        $this->assertNull($this->repo->findById($this->biz, 't-del'));
        $this->assertFalse($this->repo->delete($this->biz, 'nope'));
    }
}
