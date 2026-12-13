<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_12_13_000001_media_relations
 *
 * Bảng quan hệ ảnh ↔ đối tượng sở hữu: `{prefix}media_relations`.
 *
 * `bow_media` chỉ biết file tồn tại (và blogger_status toàn cục của chính
 * nó) chứ không biết ảnh thuộc sản phẩm/post/feed nào. Hệ quả từng gặp:
 * agents không xác định được ảnh đã map master chưa (gate upload Blogger
 * phải dò mờ theo `cover_image`), và không biết phải upload ảnh lên site
 * BISAC nào. Bảng này là nguồn sự thật cho quan hệ đó:
 *
 * - media_id: `{prefix}media.id`;
 * - target_type + target_id: đối tượng sở hữu —
 *   `product` (bow_products, target_id = external_id),
 *   `master_product` (bow_product_masters, target_id = id dạng chuỗi),
 *   `post` (bow_posts, target_id = id),
 *   `feed` (bow_social_posts, target_id = uuid),
 *   `facebook_post` (bow_facebook_posts, target_id = id).
 *   Không FK cứng (đúng convention các bảng bow_* hiện có); target_type
 *   mở rộng được bằng chuỗi mới mà không cần sửa schema.
 * - relation_role: `cover` | `gallery` | `thumbnail` | `content_image` |
 *   `avatar` | `attachment`; is_primary đánh dấu ảnh chính của target.
 * - master_id: master đã resolve tại thời điểm gắn (denormalize từ
 *   bow_products.master_id / chính target master) để gate upload kiểm tra
 *   nhanh bằng 1 cột/index thay vì JOIN dò cover.
 * - blogger_bisac_code / blogger_blog_id: site đích cấp 1+2 đã xác định;
 *   blogger_status / blogger_url / blogger_synced_at: trạng thái upload
 *   theo từng quan hệ (cùng 1 ảnh dùng cho nhiều target/site thì mỗi
 *   quan hệ theo dõi riêng), song song với blogger_* trên bow_media.
 *
 * Unique (business_id, media_id, target_type, target_id, relation_role)
 * chống gắn trùng. business_id rỗng = quan hệ toàn cục (media dùng chung).
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $tableName = $prefix . 'media_relations';

        if ($db->hasTable($tableName)) {
            return;
        }

        $table = $db->table($tableName);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('business_id')->string(64)->nullable(false)->defaultValue('');
        $schema->column('media_id')->bigInteger()->nullable(false);
        $schema->column('target_type')->string(32)->nullable(false);
        $schema->column('target_id')->string(64)->nullable(false);
        $schema->column('target_subsite_id')->string(128)->nullable();
        $schema->column('relation_role')->string(32)->nullable(false)->defaultValue('attachment');
        $schema->column('sort_order')->integer()->nullable(false)->defaultValue(0);
        $schema->column('is_primary')->boolean()->nullable(false)->defaultValue(false);
        $schema->column('master_id')->bigInteger()->nullable();
        $schema->column('blogger_bisac_code')->string(9)->nullable();
        $schema->column('blogger_blog_id')->string(64)->nullable();
        $schema->column('blogger_status')->string(20)->nullable(false)->defaultValue('pending');
        $schema->column('blogger_url')->string(1000)->nullable(false)->defaultValue('');
        $schema->column('blogger_synced_at')->datetime()->nullable();
        $schema->column('meta')->type('json')->nullable();
        $schema->column('created_at')->datetime()->nullable(false)->defaultValue(new \DateTimeImmutable('now'));
        $schema->column('updated_at')->datetime()->nullable(false)->defaultValue(new \DateTimeImmutable('now'));

        $schema->index(['business_id', 'media_id', 'target_type', 'target_id', 'relation_role'])->unique();
        $schema->index(['business_id', 'target_type', 'target_id']);
        $schema->index(['media_id']);
        $schema->index(['master_id']);
        $schema->index(['blogger_status']);
        $schema->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tableName = $prefix . 'media_relations';

        if (!$db->hasTable($tableName)) {
            return;
        }

        $table = $db->table($tableName);
        if ($table instanceof Table) {
            $schema = $table->getSchema();
            $schema->declareDropped();
            $schema->save();
        }
    }
};
