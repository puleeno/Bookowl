<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Models;

use JsonSerializable;

/**
 * Cross-sales mapping rule.
 *
 * Defines how products on a source subsite are auto-linked to products on a
 * target subsite. Rules are scoped by business_id.
 *
 * Example rule:
 *   source_subsite_id = 'cheephub', target_subsite_id = 'bookowl'
 *   source_match_field = 'name', source_match_pattern = '(BOL)', source_match_operator = 'contains'
 *   target_match_field = 'sku'
 *   sync_direction = 'both'
 *
 * The auto-link service finds source products matching the pattern, then
 * looks up target products where target_match_field equals the source
 * product's value in that field (e.g. source SKU = target SKU).
 */
final class CrossSalesMappingRule implements JsonSerializable
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const OPERATOR_CONTAINS = 'contains';
    public const OPERATOR_EQUALS = 'equals';
    public const OPERATOR_STARTS_WITH = 'starts_with';

    public const DIRECTION_BOTH = 'both';
    public const DIRECTION_SOURCE_TO_TARGET = 'source_to_target';
    public const DIRECTION_TARGET_TO_SOURCE = 'target_to_source';

    public function __construct(
        public readonly ?int $id = null,
        public readonly string $businessId = '',
        public readonly string $sourceSubsiteId = '',
        public readonly string $targetSubsiteId = '',
        public readonly string $sourceMatchField = 'name',
        public readonly string $sourceMatchPattern = '',
        public readonly string $sourceMatchOperator = self::OPERATOR_CONTAINS,
        public readonly string $targetMatchField = 'sku',
        public readonly string $syncDirection = self::DIRECTION_BOTH,
        public readonly string $status = self::STATUS_ACTIVE,
        public readonly ?string $notes = null,
        public readonly array $payload = [],
        public readonly int $createdAt = 0,
        public readonly int $updatedAt = 0,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            businessId: (string) ($data['business_id'] ?? $data['businessId'] ?? ''),
            sourceSubsiteId: (string) ($data['source_subsite_id'] ?? $data['sourceSubsiteId'] ?? ''),
            targetSubsiteId: (string) ($data['target_subsite_id'] ?? $data['targetSubsiteId'] ?? ''),
            sourceMatchField: (string) ($data['source_match_field'] ?? self::DEFAULT_SOURCE_MATCH_FIELD),
            sourceMatchPattern: (string) ($data['source_match_pattern'] ?? ''),
            sourceMatchOperator: (string) ($data['source_match_operator'] ?? self::OPERATOR_CONTAINS),
            targetMatchField: (string) ($data['target_match_field'] ?? self::DEFAULT_TARGET_MATCH_FIELD),
            syncDirection: (string) ($data['sync_direction'] ?? self::DIRECTION_BOTH),
            status: (string) ($data['status'] ?? self::STATUS_ACTIVE),
            notes: $data['notes'] ?? null,
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            createdAt: (int) ($data['created_at'] ?? $data['createdAt'] ?? 0),
            updatedAt: (int) ($data['updated_at'] ?? $data['updatedAt'] ?? 0),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->businessId,
            'source_subsite_id' => $this->sourceSubsiteId,
            'target_subsite_id' => $this->targetSubsiteId,
            'source_match_field' => $this->sourceMatchField,
            'source_match_pattern' => $this->sourceMatchPattern,
            'source_match_operator' => $this->sourceMatchOperator,
            'target_match_field' => $this->targetMatchField,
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

    public function matchesSourceValue(string $value): bool
    {
        $pattern = $this->sourceMatchPattern;
        if ($pattern === '') {
            return false;
        }

        return match ($this->sourceMatchOperator) {
            self::OPERATOR_CONTAINS => str_contains($value, $pattern),
            self::OPERATOR_EQUALS => $value === $pattern,
            self::OPERATOR_STARTS_WITH => str_starts_with($value, $pattern),
            default => str_contains($value, $pattern),
        };
    }

    private const DEFAULT_SOURCE_MATCH_FIELD = 'name';
    private const DEFAULT_TARGET_MATCH_FIELD = 'sku';
}
