<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Models;

use JsonSerializable;

final class Theme implements JsonSerializable
{
    public function __construct(
        public readonly string $externalId,
        public readonly string $businessId,
        public readonly ?string $storeId,
        public readonly string $name,
        public readonly string $label,
        public readonly string $type,
        public readonly string $slug,
        public readonly array $config,
        public readonly bool $isActive,
        public readonly ?int $setAsDefaultAt,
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
            storeId: $data['store_id'] ?? null,
            name: (string) ($data['name'] ?? ''),
            label: (string) ($data['label'] ?? ''),
            type: (string) ($data['type'] ?? 'storefront'),
            slug: (string) ($data['slug'] ?? ''),
            config: is_array($data['config'] ?? null) ? $data['config'] : [],
            isActive: (bool) ($data['is_active'] ?? false),
            setAsDefaultAt: $data['set_as_default_at'] ?? null,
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
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->type,
            'slug' => $this->slug,
            'config' => $this->config,
            'is_active' => $this->isActive,
            'set_as_default_at' => $this->setAsDefaultAt,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function isStoreFront(): bool
    {
        return $this->type === 'storefront';
    }

    public function getThemePath(): string
    {
        return $this->slug;
    }
}
