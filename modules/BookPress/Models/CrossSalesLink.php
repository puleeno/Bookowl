<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Models;

use JsonSerializable;

/**
 * Cross-sales link between two BookPress subsites.
 *
 * Links a product on a source subsite to a product on a target subsite so
 * that stock is kept in sync when a sale happens on either side.
 *
 * sync_direction:
 *   - 'both'        → stock syncs both ways
 *   - 'source_to_target' → only source→target
 *   - 'target_to_source' → only target→source
 */
final class CrossSalesLink implements JsonSerializable
{
    private const STATUS_ACTIVE = 'active';
    private const STATUS_INACTIVE = 'inactive';

    public const DIRECTION_BOTH = 'both';
    public const DIRECTION_SOURCE_TO_TARGET = 'source_to_target';
    public const DIRECTION_TARGET_TO_SOURCE = 'target_to_source';

    public function __construct(
        public readonly string $externalId,
        public readonly string $businessId,
        public readonly string $sourceSubsiteId,
        public readonly string $sourceProductExternalId,
        public readonly string $targetSubsiteId,
        public readonly string $targetProductExternalId,
        public readonly string $syncDirection,
        public readonly string $status,
        public readonly ?string $notes,
        public readonly array $payload,
        public readonly int $createdAt,
        public readonly int $updatedAt,
        public readonly ?int $id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            externalId: (string) ($data['external_id'] ?? $data['externalId'] ?? ''),
            businessId: (string) ($data['business_id'] ?? $data['businessId'] ?? ''),
            sourceSubsiteId: (string) ($data['source_subsite_id'] ?? $data['sourceSubsiteId'] ?? ''),
            sourceProductExternalId: (string) ($data['source_product_external_id'] ?? $data['sourceProductExternalId'] ?? ''),
            targetSubsiteId: (string) ($data['target_subsite_id'] ?? $data['targetSubsiteId'] ?? ''),
            targetProductExternalId: (string) ($data['target_product_external_id'] ?? $data['targetProductExternalId'] ?? ''),
            syncDirection: (string) ($data['sync_direction'] ?? self::DIRECTION_BOTH),
            status: (string) ($data['status'] ?? self::STATUS_ACTIVE),
            notes: $data['notes'] ?? null,
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            createdAt: (int) ($data['created_at'] ?? $data['createdAt'] ?? 0),
            updatedAt: (int) ($data['updated_at'] ?? $data['updatedAt'] ?? 0),
            id: $data['id'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->businessId,
            'external_id' => $this->externalId,
            'source_subsite_id' => $this->sourceSubsiteId,
            'source_product_external_id' => $this->sourceProductExternalId,
            'target_subsite_id' => $this->targetSubsiteId,
            'target_product_external_id' => $this->targetProductExternalId,
            'sync_direction' => $this->syncDirection,
            'status' => $this->status,
            'notes' => $this->notes,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isBothDirections(): bool
    {
        return $this->syncDirection === self::DIRECTION_BOTH;
    }

    public function isSourceToTarget(): bool
    {
        return $this->syncDirection === self::DIRECTION_SOURCE_TO_TARGET || $this->isBothDirections();
    }

    public function isTargetToSource(): bool
    {
        return $this->syncDirection === self::DIRECTION_TARGET_TO_SOURCE || $this->isBothDirections();
    }
}
