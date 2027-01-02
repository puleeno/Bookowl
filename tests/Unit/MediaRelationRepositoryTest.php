<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\MediaRelation;
use App\Repositories\MediaRelationRepository;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;

/**
 * MediaRelationRepository — quan hệ ảnh ↔ product/master/post/feed.
 *
 * Chạy migration thật trên SQLite in-memory (schema builder là portable)
 * và dựng bảng bow_media tối giản bằng tay (migration media gốc là DDL
 * MySQL thuần, không chạy được trên SQLite).
 */
class MediaRelationRepositoryTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;
    private MediaRelationRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $this->db = (new DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 2);
        $migration = require $root . '/database/migrations/2026_12_13_000001_media_relations.php';
        $migration->up($this->db, self::PREFIX);
        $rename = require $root . '/database/migrations/2027_01_01_000001_rename_blogger_bisac_code_to_thema.php';
        $rename->up($this->db, self::PREFIX);

        $this->db->query(
            'CREATE TABLE ' . self::PREFIX . 'media (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL DEFAULT \'\',
                filename TEXT NOT NULL DEFAULT \'\',
                relative_path TEXT NOT NULL DEFAULT \'\',
                url TEXT NOT NULL DEFAULT \'\',
                mime_type TEXT NOT NULL DEFAULT \'\',
                created_at TEXT NOT NULL DEFAULT \'\',
                updated_at TEXT NOT NULL DEFAULT \'\'
            )'
        );

        $this->repo = new MediaRelationRepository($this->db, self::PREFIX);
    }

    private function insertMedia(string $url, string $relativePath): int
    {
        return (int) $this->db->insert(self::PREFIX . 'media')->values([
            'title' => 'Ảnh mẫu',
            'filename' => basename($relativePath),
            'relative_path' => $relativePath,
            'url' => $url,
            'mime_type' => 'image/jpeg',
            'created_at' => '2026-12-13 00:00:00',
            'updated_at' => '2026-12-13 00:00:00',
        ])->run();
    }

    public function test_attach_upserts_without_duplicate_and_detach(): void
    {
        $mediaId = $this->insertMedia('https://cdn.test/cover.jpg', '2026/12/cover.jpg');

        $first = $this->repo->attach('biz-1', $mediaId, MediaRelation::TARGET_PRODUCT, 'EXT-1', MediaRelation::ROLE_COVER, [
            'is_primary' => true,
            'sort_order' => 0,
            'master_id' => 42,
            'target_subsite_id' => 'sub-1',
        ]);
        $second = $this->repo->attach('biz-1', $mediaId, MediaRelation::TARGET_PRODUCT, 'EXT-1', MediaRelation::ROLE_COVER, [
            'is_primary' => true,
            'sort_order' => 3,
            'master_id' => 42,
        ]);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(3, $second->sortOrder);
        $this->assertCount(1, $this->repo->forMedia($mediaId));
        $this->assertCount(1, $this->repo->forTarget(MediaRelation::TARGET_PRODUCT, 'EXT-1'));

        $this->assertTrue($this->repo->detach('biz-1', $mediaId, MediaRelation::TARGET_PRODUCT, 'EXT-1'));
        $this->assertCount(0, $this->repo->forMedia($mediaId));
        $this->assertFalse($this->repo->detach('biz-1', $mediaId, MediaRelation::TARGET_PRODUCT, 'EXT-1'));
    }

    public function test_resolve_master_from_product_denorm_and_master_target(): void
    {
        $byProduct = $this->insertMedia('https://cdn.test/a.jpg', '2026/12/a.jpg');
        $byMaster = $this->insertMedia('https://cdn.test/b.jpg', '2026/12/b.jpg');
        $orphan = $this->insertMedia('https://cdn.test/c.jpg', '2026/12/c.jpg');

        $this->repo->attach('', $byProduct, MediaRelation::TARGET_PRODUCT, 'EXT-1', MediaRelation::ROLE_COVER, ['master_id' => 42]);
        $this->repo->attach('', $byMaster, MediaRelation::TARGET_MASTER_PRODUCT, '77', MediaRelation::ROLE_GALLERY);
        $this->repo->attach('', $orphan, MediaRelation::TARGET_POST, '5', MediaRelation::ROLE_THUMBNAIL, ['is_primary' => true]);

        $this->assertSame(42, $this->repo->resolveMasterId($byProduct));
        $this->assertSame(77, $this->repo->resolveMasterId($byMaster));
        $this->assertNull($this->repo->resolveMasterId($orphan));

        $this->assertTrue($this->repo->isMapped($byProduct));
        $this->assertFalse($this->repo->isMapped($orphan));

        $mappedIds = $this->repo->mappedMediaIds();
        $this->assertContains($byProduct, $mappedIds);
        $this->assertContains($byMaster, $mappedIds);
        $this->assertNotContains($orphan, $mappedIds);
    }

    public function test_sync_product_images_attaches_cover_and_gallery(): void
    {
        $coverId = $this->insertMedia('https://cdn.test/cover.jpg', '2026/12/cover.jpg');
        $galleryId = $this->insertMedia('https://cdn.test/g1.jpg', '2026/12/g1.jpg');

        $attached = $this->repo->syncProductImages([
            'business_id' => 'biz-1',
            'external_id' => 'EXT-1',
            'subsite_id' => 'sub-1',
            'master_id' => 42,
            'image' => 'https://cdn.test/cover.jpg',
            'images' => json_encode([
                'https://cdn.test/g1.jpg',
                'https://cdn.test/cover.jpg', // trùng cover → bỏ qua
                'https://cdn.test/missing.jpg', // chưa có trong media library → bỏ qua
            ]),
        ]);

        $this->assertSame(2, $attached);

        $relations = $this->repo->forTarget(MediaRelation::TARGET_PRODUCT, 'EXT-1');
        $this->assertCount(2, $relations);

        $cover = $relations[0];
        $this->assertSame(MediaRelation::ROLE_COVER, $cover->relationRole);
        $this->assertTrue($cover->isPrimary);
        $this->assertSame($coverId, $cover->mediaId);
        $this->assertSame(42, $cover->masterId);
        $this->assertSame('sub-1', $cover->targetSubsiteId);

        $this->assertSame($galleryId, $relations[1]->mediaId);
        $this->assertSame(MediaRelation::ROLE_GALLERY, $relations[1]->relationRole);

        $this->assertSame(42, $this->repo->resolveMasterId($coverId));
    }

    public function test_sync_master_images_matches_by_relative_path(): void
    {
        $coverId = $this->insertMedia('https://cdn.test/x.jpg', '2026/12/m-cover.jpg');
        $galleryId = $this->insertMedia('https://cdn.test/y.jpg', '2026/12/m-g1.jpg');

        $attached = $this->repo->syncMasterImages([
            'id' => 9,
            'business_id' => 'biz-1',
            'cover_image' => '2026/12/m-cover.jpg',
            'cover_images' => [['url' => 'https://cdn.test/y.jpg']],
        ]);

        $this->assertSame(2, $attached);
        $this->assertSame(9, $this->repo->resolveMasterId($coverId));
        $this->assertSame(9, $this->repo->resolveMasterId($galleryId));

        $relations = $this->repo->forTarget(MediaRelation::TARGET_MASTER_PRODUCT, '9');
        $this->assertCount(2, $relations);
        $this->assertSame(9, $relations[0]->masterId);
    }

    public function test_sync_post_images_uses_thumbnail_id_and_gallery(): void
    {
        $thumbId = $this->insertMedia('https://cdn.test/thumb.jpg', '2026/12/thumb.jpg');
        $galleryId = $this->insertMedia('https://cdn.test/pg.jpg', '2026/12/pg.jpg');

        $attached = $this->repo->syncPostImages([
            'id' => 5,
            'meta' => json_encode([
                'thumbnail_id' => $thumbId,
                'gallery' => ['https://cdn.test/pg.jpg'],
            ]),
        ]);

        $this->assertSame(2, $attached);

        $relations = $this->repo->forTarget(MediaRelation::TARGET_POST, '5');
        $this->assertCount(2, $relations);
        $this->assertSame(MediaRelation::ROLE_THUMBNAIL, $relations[0]->relationRole);
        $this->assertTrue($relations[0]->isPrimary);
        $this->assertSame($thumbId, $relations[0]->mediaId);
        $this->assertSame(MediaRelation::ROLE_GALLERY, $relations[1]->relationRole);

        // Post không có master — không qua gate upload Blogger.
        $this->assertNull($this->repo->resolveMasterId($thumbId));
    }

    public function test_mark_blogger_uploaded_and_failed(): void
    {
        $mediaId = $this->insertMedia('https://cdn.test/u.jpg', '2026/12/u.jpg');
        $relation = $this->repo->attach('', $mediaId, MediaRelation::TARGET_PRODUCT, 'EXT-9', MediaRelation::ROLE_COVER, ['master_id' => 42]);

        $this->repo->markBloggerUploaded(
            (int) $relation->id,
            'bookowl-fic014000',
            'FB',
            'https://bookowl-fic014000.blogspot.com/img/cover.jpg',
        );

        $fresh = $this->repo->forMedia($mediaId)[0];
        $this->assertSame(MediaRelation::STATUS_UPLOADED, $fresh->bloggerStatus);
        $this->assertSame('bookowl-fic014000', $fresh->bloggerBlogId);
        $this->assertSame('FB', $fresh->bloggerThemaCode);
        $this->assertStringContainsString('blogspot', $fresh->bloggerUrl);
        $this->assertNotNull($fresh->bloggerSyncedAt);

        $this->repo->markBloggerFailed((int) $relation->id);
        $this->assertSame(MediaRelation::STATUS_FAILED, $this->repo->forMedia($mediaId)[0]->bloggerStatus);
    }

    public function test_model_from_array_roundtrip(): void
    {
        $relation = MediaRelation::fromArray([
            'id' => '12',
            'business_id' => 'biz-1',
            'media_id' => '34',
            'target_type' => 'master_product',
            'target_id' => '77',
            'relation_role' => 'cover',
            'is_primary' => 1,
            'master_id' => null,
            'meta' => '{"source":"crawl"}',
        ]);

        $this->assertSame(12, $relation->id);
        $this->assertSame(34, $relation->mediaId);
        $this->assertTrue($relation->isPrimary);
        $this->assertSame(77, $relation->resolvedMasterId());
        $this->assertSame(['source' => 'crawl'], $relation->meta);

        $array = $relation->toArray();
        $this->assertSame('master_product', $array['targetType']);
        $this->assertSame('cover', $array['relationRole']);
        $this->assertSame(MediaRelation::STATUS_PENDING, $array['bloggerStatus']);
    }
}
