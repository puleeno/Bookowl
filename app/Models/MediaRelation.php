<?php

declare(strict_types=1);

namespace App\Models;

use JsonSerializable;

/**
 * MediaRelation — một quan hệ "ảnh này thuộc đối tượng kia" trong
 * `{prefix}media_relations` (xem migration 2026_12_13_000001).
 *
 * target_type: product (bow_products) | master_product (bow_product_masters)
 * | post (bow_posts) | feed (bow_social_posts) | facebook_post (bow_facebook_posts).
 * relation_role: cover | gallery | thumbnail | content_image | avatar | attachment.
 */
final class MediaRelation implements JsonSerializable
{
    public const TARGET_PRODUCT = 'product';
    public const TARGET_MASTER_PRODUCT = 'master_product';
    public const TARGET_POST = 'post';
    public const TARGET_FEED = 'feed';
    public const TARGET_FACEBOOK_POST = 'facebook_post';

    /** @var list<string> */
    public const TARGET_TYPES = [
        self::TARGET_PRODUCT,
        self::TARGET_MASTER_PRODUCT,
        self::TARGET_POST,
        self::TARGET_FEED,
        self::TARGET_FACEBOOK_POST,
    ];

    public const ROLE_COVER = 'cover';
    public const ROLE_GALLERY = 'gallery';
    public const ROLE_THUMBNAIL = 'thumbnail';
    public const ROLE_CONTENT_IMAGE = 'content_image';
    public const ROLE_AVATAR = 'avatar';
    public const ROLE_ATTACHMENT = 'attachment';

    /** @var list<string> */
    public const ROLES = [
        self::ROLE_COVER,
        self::ROLE_GALLERY,
        self::ROLE_THUMBNAIL,
        self::ROLE_CONTENT_IMAGE,
        self::ROLE_AVATAR,
        self::ROLE_ATTACHMENT,
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_UPLOADED,
        self::STATUS_FAILED,
        self::STATUS_SKIPPED,
    ];

    public function __construct(
        public readonly ?int $id,
        public readonly string $businessId,
        public readonly int $mediaId,
        public readonly string $targetType,
        public readonly string $targetId,
        public readonly ?string $targetSubsiteId,
        public readonly string $relationRole,
        public readonly int $sortOrder,
        public readonly bool $isPrimary,
        public readonly ?int $masterId,
        public readonly ?string $bloggerBisacCode,
        public readonly ?string $bloggerBlogId,
        public readonly string $bloggerStatus,
        public readonly string $bloggerUrl,
        public readonly ?string $bloggerSyncedAt,
        public readonly ?array $meta,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    /**
     * @param array<string, mixed> $data Row DB (snake_case) — chấp nhận cả camelCase.
     */
    public static function fromArray(array $data): self
    {
        $get = static fn (string $snake, string $camel): mixed => $data[$snake] ?? $data[$camel] ?? null;

        $meta = $get('meta', 'meta');
        if (is_string($meta) && $meta !== '') {
            $decoded = json_decode($meta, true);
            $meta = is_array($decoded) ? $decoded : null;
        }

        return new self(
            id: isset($data['id']) ? (int) $data['id'] : null,
            businessId: (string) ($get('business_id', 'businessId') ?? ''),
            mediaId: (int) ($get('media_id', 'mediaId') ?? 0),
            targetType: (string) ($get('target_type', 'targetType') ?? ''),
            targetId: (string) ($get('target_id', 'targetId') ?? ''),
            targetSubsiteId: $get('target_subsite_id', 'targetSubsiteId'),
            relationRole: (string) ($get('relation_role', 'relationRole') ?? self::ROLE_ATTACHMENT),
            sortOrder: (int) ($get('sort_order', 'sortOrder') ?? 0),
            isPrimary: (bool) ($get('is_primary', 'isPrimary') ?? false),
            masterId: ($get('master_id', 'masterId') !== null && $get('master_id', 'masterId') !== '')
                ? (int) $get('master_id', 'masterId')
                : null,
            bloggerBisacCode: $get('blogger_bisac_code', 'bloggerBisacCode'),
            bloggerBlogId: $get('blogger_blog_id', 'bloggerBlogId'),
            bloggerStatus: (string) ($get('blogger_status', 'bloggerStatus') ?? self::STATUS_PENDING),
            bloggerUrl: (string) ($get('blogger_url', 'bloggerUrl') ?? ''),
            bloggerSyncedAt: $get('blogger_synced_at', 'bloggerSyncedAt'),
            meta: is_array($meta) ? $meta : null,
            createdAt: $get('created_at', 'createdAt'),
            updatedAt: $get('updated_at', 'updatedAt'),
        );
    }

    /**
     * Shape camelCase cho API (MediaLibraryController serialize).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'businessId' => $this->businessId,
            'mediaId' => $this->mediaId,
            'targetType' => $this->targetType,
            'targetId' => $this->targetId,
            'targetSubsiteId' => $this->targetSubsiteId,
            'relationRole' => $this->relationRole,
            'sortOrder' => $this->sortOrder,
            'isPrimary' => $this->isPrimary,
            'masterId' => $this->masterId,
            'bloggerBisacCode' => $this->bloggerBisacCode,
            'bloggerBlogId' => $this->bloggerBlogId,
            'bloggerStatus' => $this->bloggerStatus,
            'bloggerUrl' => $this->bloggerUrl,
            'bloggerSyncedAt' => $this->bloggerSyncedAt,
            'meta' => $this->meta,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** Master đã map của quan hệ này (điều kiện upload Blogger): master trực tiếp hoặc denorm master_id. */
    public function resolvedMasterId(): ?int
    {
        if ($this->targetType === self::TARGET_MASTER_PRODUCT && is_numeric($this->targetId)) {
            return (int) $this->targetId;
        }

        return ($this->masterId !== null && $this->masterId > 0) ? $this->masterId : null;
    }
}
