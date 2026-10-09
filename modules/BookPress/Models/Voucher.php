<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Models;

use JsonSerializable;

final class Voucher implements JsonSerializable
{
    private const TYPE_PERCENTAGE = 'percentage';
    private const TYPE_FIXED = 'fixed';
    private const TYPE_FREE_SHIPPING = 'free_shipping';

    private const STATUS_DRAFT = 'draft';
    private const STATUS_ACTIVE = 'active';
    private const STATUS_EXPIRED = 'expired';
    private const STATUS_DISABLED = 'disabled';

    public function __construct(
        public readonly string $externalId,
        public readonly string $businessId,
        public readonly string $storeId,
        public readonly string $code,
        public readonly string $type,
        public readonly int $value,
        public readonly int $minOrderValue,
        public readonly int $maxDiscountValue,
        public readonly ?int $usageLimit,
        public readonly int $usedCount,
        public readonly ?int $validFrom,
        public readonly ?int $validTo,
        public readonly bool $isActive,
        public readonly array $applicableProductTypes,
        public readonly array $payload,
        public readonly int $createdAt,
        public readonly int $updatedAt,
        public readonly ?int $id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            externalId: (string) ($data['external_id'] ?? ''),
            businessId: (string) ($data['business_id'] ?? ''),
            storeId: (string) ($data['store_id'] ?? ''),
            code: (string) ($data['code'] ?? ''),
            type: (string) ($data['type'] ?? self::TYPE_FIXED),
            value: (int) ($data['value'] ?? 0),
            minOrderValue: (int) ($data['min_order_value'] ?? 0),
            maxDiscountValue: (int) ($data['max_discount_value'] ?? 0),
            usageLimit: $data['usage_limit'] ?? null,
            usedCount: (int) ($data['used_count'] ?? 0),
            validFrom: $data['valid_from'] ?? null,
            validTo: $data['valid_to'] ?? null,
            isActive: (bool) ($data['is_active'] ?? false),
            applicableProductTypes: is_array($data['applicable_product_types'] ?? null) ? $data['applicable_product_types'] : [],
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            createdAt: (int) ($data['created_at'] ?? 0),
            updatedAt: (int) ($data['updated_at'] ?? 0),
            id: $data['id'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->businessId,
            'external_id' => $this->externalId,
            'store_id' => $this->storeId,
            'code' => $this->code,
            'type' => $this->type,
            'value' => $this->value,
            'min_order_value' => $this->minOrderValue,
            'max_discount_value' => $this->maxDiscountValue,
            'usage_limit' => $this->usageLimit,
            'used_count' => $this->usedCount,
            'valid_from' => $this->validFrom,
            'valid_to' => $this->validTo,
            'is_active' => $this->isActive,
            'applicable_product_types' => $this->applicableProductTypes,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function status(): string
    {
        if (!$this->isActive) {
            return self::STATUS_DISABLED;
        }

        $now = time();
        if ($this->validFrom !== null && $now < $this->validFrom) {
            return self::STATUS_DRAFT;
        }
        if ($this->validTo !== null && $now > $this->validTo) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_ACTIVE;
    }

    public function isValid(): bool
    {
        return $this->status() === self::STATUS_ACTIVE &&
            ($this->usageLimit === null || $this->usedCount < $this->usageLimit);
    }

    public function calculateDiscount(int $orderValue): int
    {
        if (!$this->isValid() || $orderValue < $this->minOrderValue) {
            return 0;
        }

        $discount = 0;

        switch ($this->type) {
            case self::TYPE_PERCENTAGE:
                $discount = (int) round($orderValue * $this->value / 100);
                break;
            case self::TYPE_FIXED:
                $discount = $this->value;
                break;
            case self::TYPE_FREE_SHIPPING:
                $discount = 0;
                break;
        }

        if ($this->maxDiscountValue > 0 && $discount > $this->maxDiscountValue) {
            $discount = $this->maxDiscountValue;
        }

        if ($discount > $orderValue) {
            $discount = $orderValue;
        }

        return $discount;
    }

    public function formatDiscount(): string
    {
        if ($this->type === self::TYPE_PERCENTAGE) {
            return $this->value . '%';
        }
        if ($this->type === self::TYPE_FREE_SHIPPING) {
            return 'Freeship';
        }

        return number_format($this->value, 0, '.', ',');
    }
}
