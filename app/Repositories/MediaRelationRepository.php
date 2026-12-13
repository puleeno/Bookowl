<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\MediaRelation;
use Cycle\Database\DatabaseInterface;
use InvalidArgumentException;

/**
 * Repository cho `{prefix}media_relations` — quan hệ ảnh ↔ đối tượng sở hữu.
 *
 * Mục đích: upload ảnh lên Blogger có tổ chức và không thiếu thông tin.
 * Mỗi quan hệ biết ảnh thuộc product/master/post/feed nào, vai trò gì,
 * master nào (để qua gate upload), và site/trạng thái Blogger của chính
 * quan hệ đó. Xem docs/media-relations.md.
 *
 * Không FK cứng (đúng convention bow_*): tính toàn vẹn do các method
 * sync* ở đây và unique key của bảng đảm bảo.
 */
final class MediaRelationRepository
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $prefix,
    ) {}

    public function table(): string
    {
        return $this->prefix . 'media_relations';
    }

    public function mediaTable(): string
    {
        return $this->prefix . 'media';
    }

    /**
     * Gắn ảnh vào target (upsert theo unique key
     * business+media+target+role — gọi lại không tạo trùng).
     *
     * @param array<string, mixed> $opts sort_order, is_primary, master_id,
     *                                   target_subsite_id, blogger_bisac_code,
     *                                   blogger_blog_id, blogger_status, meta
     */
    public function attach(
        string $businessId,
        int $mediaId,
        string $targetType,
        string $targetId,
        string $role = MediaRelation::ROLE_ATTACHMENT,
        array $opts = [],
    ): MediaRelation {
        if ($mediaId <= 0) {
            throw new InvalidArgumentException('media_id phải > 0');
        }
        $targetType = trim($targetType);
        $targetId = trim($targetId);
        $role = trim($role);
        if ($targetType === '' || $targetId === '' || $role === '') {
            throw new InvalidArgumentException('target_type, target_id và role không được rỗng');
        }

        $now = date('Y-m-d H:i:s');
        $mutable = [
            'target_subsite_id' => $opts['target_subsite_id'] ?? null,
            'sort_order' => (int) ($opts['sort_order'] ?? 0),
            'is_primary' => (bool) ($opts['is_primary'] ?? false),
            'master_id' => isset($opts['master_id']) && (int) $opts['master_id'] > 0 ? (int) $opts['master_id'] : null,
            'blogger_bisac_code' => $opts['blogger_bisac_code'] ?? null,
            'blogger_blog_id' => $opts['blogger_blog_id'] ?? null,
            'meta' => isset($opts['meta']) ? json_encode($opts['meta']) : null,
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table())
            ->where('business_id', $businessId)
            ->where('media_id', $mediaId)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('relation_role', $role)
            ->run()
            ->fetch();

        if ($existing === false) {
            $status = (string) ($opts['blogger_status'] ?? MediaRelation::STATUS_PENDING);
            $values = [
                'business_id' => $businessId,
                'media_id' => $mediaId,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'relation_role' => $role,
                'blogger_status' => in_array($status, MediaRelation::STATUSES, true)
                    ? $status
                    : MediaRelation::STATUS_PENDING,
                'blogger_url' => (string) ($opts['blogger_url'] ?? ''),
                'blogger_synced_at' => $opts['blogger_synced_at'] ?? null,
                'created_at' => $now,
            ] + $mutable;
            $id = (int) $this->db->insert($this->table())->values($values)->run();
            $row = $values + ['id' => $id];
        } else {
            $id = (int) $existing['id'];
            $this->db->update($this->table(), $mutable, ['id' => $id])->run();

            $fresh = $this->db->select('*')->from($this->table())->where('id', $id)->run()->fetch();
            $row = is_array($fresh) ? $fresh : $mutable + ['id' => $id];
        }

        return MediaRelation::fromArray($row);
    }

    /** Gỡ một quan hệ. Trả false nếu không có quan hệ nào bị xóa. */
    public function detach(
        string $businessId,
        int $mediaId,
        string $targetType,
        string $targetId,
        ?string $role = null,
    ): bool {
        $query = $this->db->delete($this->table())
            ->where('business_id', $businessId)
            ->where('media_id', $mediaId)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId);

        if ($role !== null && $role !== '') {
            $query->where('relation_role', $role);
        }

        return $query->run() > 0;
    }

    /**
     * Mọi quan hệ của một ảnh, thứ tự sort_order → role → id.
     * $businessId null = mọi business (kể cả quan hệ toàn cục '').
     *
     * @return list<MediaRelation>
     */
    public function forMedia(int $mediaId, ?string $businessId = null): array
    {
        $query = $this->db->select('*')
            ->from($this->table())
            ->where('media_id', $mediaId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('relation_role', 'ASC')
            ->orderBy('id', 'ASC');

        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        return array_map(
            static fn (array $row): MediaRelation => MediaRelation::fromArray($row),
            $query->run()->fetchAll(),
        );
    }

    /**
     * Nhiều ảnh cùng lúc (group theo media_id) — dùng cho danh sách media
     * để tránh N+1. Ảnh không có quan hệ sẽ vắng mặt trong kết quả.
     *
     * @param list<int> $mediaIds
     * @return array<int, list<MediaRelation>>
     */
    public function forMediaMany(array $mediaIds, ?string $businessId = null): array
    {
        $mediaIds = array_values(array_unique(array_map('intval', $mediaIds)));
        if ($mediaIds === []) {
            return [];
        }

        $query = $this->db->select('*')
            ->from($this->table())
            ->where('media_id', 'IN', $mediaIds)
            ->orderBy('media_id', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('relation_role', 'ASC');

        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        $grouped = [];
        foreach ($query->run()->fetchAll() as $row) {
            $relation = MediaRelation::fromArray($row);
            $grouped[$relation->mediaId][] = $relation;
        }

        return $grouped;
    }

    /**
     * Mọi ảnh của một target (vd mọi ảnh cover/gallery của một product).
     *
     * @return list<MediaRelation>
     */
    public function forTarget(string $targetType, string $targetId, ?string $businessId = null): array
    {
        $query = $this->db->select('*')
            ->from($this->table())
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('relation_role', 'ASC')
            ->orderBy('id', 'ASC');

        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        return array_map(
            static fn (array $row): MediaRelation => MediaRelation::fromArray($row),
            $query->run()->fetchAll(),
        );
    }

    /**
     * Master của ảnh theo quan hệ đã gắn — đây là điều kiện của gate
     * upload Blogger (chỉ upload khi hàm này trả về int > 0).
     * Ưu tiên quan hệ master_product trực tiếp, sau đó master_id denorm
     * từ quan hệ product.
     */
    public function resolveMasterId(int $mediaId, ?string $businessId = null): ?int
    {
        $relations = $this->forMedia($mediaId, $businessId);

        foreach ($relations as $relation) {
            if ($relation->targetType === MediaRelation::TARGET_MASTER_PRODUCT
                && is_numeric($relation->targetId)) {
                return (int) $relation->targetId;
            }
        }
        foreach ($relations as $relation) {
            $masterId = $relation->resolvedMasterId();
            if ($masterId !== null) {
                return $masterId;
            }
        }

        return null;
    }

    public function isMapped(int $mediaId, ?string $businessId = null): bool
    {
        return $this->resolveMasterId($mediaId, $businessId) !== null;
    }

    /**
     * Toàn bộ media_id đã map được master (qua bất kỳ quan hệ nào).
     * Dùng cho thống kê "ảnh chưa map" ở Media Library.
     *
     * @return list<int>
     */
    public function mappedMediaIds(): array
    {
        $rows = $this->db->select('media_id', 'master_id', 'target_type', 'target_id')
            ->from($this->table())
            ->run()
            ->fetchAll();

        $ids = [];
        foreach ($rows as $row) {
            $relation = MediaRelation::fromArray($row);
            if ($relation->resolvedMasterId() !== null) {
                $ids[$relation->mediaId] = true;
            }
        }

        $ids = array_map('intval', array_keys($ids));
        sort($ids);

        return $ids;
    }

    /**
     * Tìm media theo URL tuyệt đối hoặc relative_path (chấp nhận cả URL có
     * tiền tố `/uploads/`). Không tìm thấy media thật → null (caller tự
     * quyết định ghi log/skip — không gắn quan hệ ma).
     */
    public function findMediaIdByUrlOrPath(string $urlOrPath): ?int
    {
        $input = trim($urlOrPath);
        if ($input === '') {
            return null;
        }

        $path = $input;
        $uploadsPos = strpos($path, '/uploads/');
        if ($uploadsPos !== false) {
            $path = substr($path, $uploadsPos + strlen('/uploads/'));
        }
        $path = ltrim($path, '/');

        $attempts = [
            ['url', '=', $input],
            ['relative_path', '=', $input],
            ['relative_path', '=', $path],
            ['url', 'LIKE', '%/' . $path],
        ];

        foreach ($attempts as [$column, $operator, $value]) {
            $row = $this->db->select('id')
                ->from($this->mediaTable())
                ->where($column, $operator, $value)
                ->orderBy('id', 'ASC')
                ->limit(1)
                ->run()
                ->fetch();

            if (is_array($row) && isset($row['id'])) {
                return (int) $row['id'];
            }
        }

        return null;
    }

    /**
     * Gắn media tìm theo URL/path vào target; media chưa có trong thư
     * viện → null.
     */
    public function attachByUrl(
        string $urlOrPath,
        string $businessId,
        string $targetType,
        string $targetId,
        string $role = MediaRelation::ROLE_ATTACHMENT,
        array $opts = [],
    ): ?MediaRelation {
        $mediaId = $this->findMediaIdByUrlOrPath($urlOrPath);
        if ($mediaId === null) {
            return null;
        }

        return $this->attach($businessId, $mediaId, $targetType, $targetId, $role, $opts);
    }

    /**
     * Đồng bộ quan hệ ảnh của một sản phẩm BookPress (bow_products):
     * `image` → cover (chính), `images` → gallery. master_id denorm từ
     * sản phẩm để gate upload dùng ngay. Trả số quan hệ đã gắn được;
     * ảnh chưa có trong media library thì bị bỏ qua (không gắn ma).
     *
     * @param array<string, mixed> $product Row bow_products (images: JSON text|array)
     */
    public function syncProductImages(array $product): int
    {
        $externalId = trim((string) ($product['external_id'] ?? ''));
        if ($externalId === '') {
            return 0;
        }

        $businessId = (string) ($product['business_id'] ?? '');
        $masterId = isset($product['master_id']) && (int) $product['master_id'] > 0
            ? (int) $product['master_id']
            : null;
        $subsiteId = $product['subsite_id'] ?? null;
        $opts = [
            'master_id' => $masterId,
            'target_subsite_id' => $subsiteId !== null ? (string) $subsiteId : null,
        ];

        $attached = 0;
        $cover = trim((string) ($product['image'] ?? ''));
        $sort = 0;

        if ($cover !== '') {
            $relation = $this->attachByUrl(
                $cover,
                $businessId,
                MediaRelation::TARGET_PRODUCT,
                $externalId,
                MediaRelation::ROLE_COVER,
                $opts + ['is_primary' => true, 'sort_order' => 0],
            );
            if ($relation !== null) {
                $attached++;
            }
            $sort = 1;
        }

        foreach ($this->decodeImageList($product['images'] ?? null) as $url) {
            if ($url === $cover) {
                continue;
            }
            $relation = $this->attachByUrl(
                $url,
                $businessId,
                MediaRelation::TARGET_PRODUCT,
                $externalId,
                MediaRelation::ROLE_GALLERY,
                $opts + ['sort_order' => $sort++],
            );
            if ($relation !== null) {
                $attached++;
            }
        }

        return $attached;
    }

    /**
     * Đồng bộ quan hệ ảnh của một master (bow_product_masters):
     * `cover_image` → cover, `cover_images` → gallery.
     *
     * @param array<string, mixed> $master Row bow_product_masters (cover_images: JSON text|array)
     */
    public function syncMasterImages(array $master): int
    {
        $masterId = (int) ($master['id'] ?? 0);
        if ($masterId <= 0) {
            return 0;
        }

        $businessId = (string) ($master['business_id'] ?? '');
        $opts = ['master_id' => $masterId];

        $attached = 0;
        $cover = trim((string) ($master['cover_image'] ?? ''));
        $sort = 0;

        if ($cover !== '') {
            $relation = $this->attachByUrl(
                $cover,
                $businessId,
                MediaRelation::TARGET_MASTER_PRODUCT,
                (string) $masterId,
                MediaRelation::ROLE_COVER,
                $opts + ['is_primary' => true, 'sort_order' => 0],
            );
            if ($relation !== null) {
                $attached++;
            }
            $sort = 1;
        }

        foreach ($this->decodeImageList($master['cover_images'] ?? null) as $url) {
            if ($url === $cover) {
                continue;
            }
            $relation = $this->attachByUrl(
                $url,
                $businessId,
                MediaRelation::TARGET_MASTER_PRODUCT,
                (string) $masterId,
                MediaRelation::ROLE_GALLERY,
                $opts + ['sort_order' => $sort++],
            );
            if ($relation !== null) {
                $attached++;
            }
        }

        return $attached;
    }

    /**
     * Đồng bộ ảnh của một bài post (bow_posts): `meta.thumbnail_id`
     * (media id trực tiếp) → thumbnail chính; các URL trong meta
     * (thumbnail_url/featured_image/image) và gallery → thumbnail/gallery.
     *
     * @param array<string, mixed> $post Row bow_posts (meta: JSON text|array)
     */
    public function syncPostImages(array $post): int
    {
        $postId = (int) ($post['id'] ?? 0);
        if ($postId <= 0) {
            return 0;
        }

        $businessId = (string) ($post['business_id'] ?? '');
        $meta = $post['meta'] ?? null;
        if (is_string($meta) && $meta !== '') {
            $decoded = json_decode($meta, true);
            $meta = is_array($decoded) ? $decoded : [];
        }
        $meta = is_array($meta) ? $meta : [];

        $attached = 0;
        $sort = 0;
        $primaryTaken = false;

        $thumbnailId = (int) ($meta['thumbnail_id'] ?? 0);
        if ($thumbnailId > 0) {
            $this->attach(
                $businessId,
                $thumbnailId,
                MediaRelation::TARGET_POST,
                (string) $postId,
                MediaRelation::ROLE_THUMBNAIL,
                ['is_primary' => true, 'sort_order' => 0],
            );
            $attached++;
            $primaryTaken = true;
            $sort = 1;
        }

        $candidates = [];
        foreach (['thumbnail_url', 'featured_image', 'image', 'image_url'] as $key) {
            foreach ([$meta[$key] ?? null, $post[$key] ?? null] as $value) {
                if (is_string($value) && trim($value) !== '') {
                    $candidates[] = trim($value);
                }
            }
        }
        foreach ($this->decodeImageList($meta['gallery'] ?? null) as $url) {
            $candidates[] = $url;
        }

        foreach (array_unique($candidates) as $url) {
            $role = $primaryTaken ? MediaRelation::ROLE_GALLERY : MediaRelation::ROLE_THUMBNAIL;
            $relation = $this->attachByUrl(
                $url,
                $businessId,
                MediaRelation::TARGET_POST,
                (string) $postId,
                $role,
                ['is_primary' => !$primaryTaken, 'sort_order' => $sort++],
            );
            if ($relation !== null) {
                $attached++;
                $primaryTaken = true;
            }
        }

        return $attached;
    }

    /** Đánh dấu quan hệ đã upload Blogger thành công (kèm site + URL thật). */
    public function markBloggerUploaded(int $relationId, ?string $blogId, ?string $bisacCode, string $bloggerUrl): void
    {
        $this->db->update($this->table(), [
            'blogger_status' => MediaRelation::STATUS_UPLOADED,
            'blogger_blog_id' => $blogId,
            'blogger_bisac_code' => $bisacCode,
            'blogger_url' => $bloggerUrl,
            'blogger_synced_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['id' => $relationId])->run();
    }

    /** Đánh dấu quan hệ upload Blogger thất bại (giữ file/URL cũ để retry). */
    public function markBloggerFailed(int $relationId): void
    {
        $this->db->update($this->table(), [
            'blogger_status' => MediaRelation::STATUS_FAILED,
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['id' => $relationId])->run();
    }

    /**
     * @return list<string> URL/path ảnh từ JSON text, mảng chuỗi, hoặc mảng
     *                     object có key url/src/image/file.
     */
    private function decodeImageList(mixed $value): array
    {
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [$value];
        }
        if (!is_array($value)) {
            return [];
        }

        $urls = [];
        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $urls[] = trim($item);
            } elseif (is_array($item)) {
                foreach (['url', 'src', 'image', 'file'] as $key) {
                    if (isset($item[$key]) && is_string($item[$key]) && trim($item[$key]) !== '') {
                        $urls[] = trim($item[$key]);
                        break;
                    }
                }
            }
        }

        return $urls;
    }
}
