<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Models;

use JsonSerializable;

/**
 * Product Publisher - Nhà xuất bản entity với metadata SEO.
 */
final class ProductPublisher implements JsonSerializable
{
    public function __construct(
        public readonly string $externalId,
        public readonly string $name,
        public readonly ?string $slug,
        public readonly ?string $address,
        public readonly ?string $phone,
        public readonly ?string $email,
        public readonly ?string $website,
        public readonly ?string $taxCode,
        public readonly ?string $description,
        public readonly ?string $logo,
        public readonly ?string $metaTitle,
        public readonly ?string $metaDescription,
        public readonly ?string $metaKeywords,
        public readonly string $status,
        public readonly array $payload,
        public readonly int $createdAt,
        public readonly int $updatedAt,
        public readonly ?int $id = null,
        public readonly ?string $businessId = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            externalId: (string) ($data['external_id'] ?? $data['externalId'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            slug: $data['slug'] ?? null,
            address: $data['address'] ?? null,
            phone: $data['phone'] ?? null,
            email: $data['email'] ?? null,
            website: $data['website'] ?? null,
            taxCode: $data['tax_code'] ?? $data['taxCode'] ?? null,
            description: $data['description'] ?? null,
            logo: $data['logo'] ?? null,
            metaTitle: $data['meta_title'] ?? $data['metaTitle'] ?? null,
            metaDescription: $data['meta_description'] ?? $data['metaDescription'] ?? null,
            metaKeywords: $data['meta_keywords'] ?? $data['metaKeywords'] ?? null,
            status: (string) ($data['status'] ?? 'active'),
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            createdAt: (int) ($data['created_at'] ?? $data['createdAt'] ?? 0),
            updatedAt: (int) ($data['updated_at'] ?? $data['updatedAt'] ?? 0),
            id: $data['id'] ?? null,
            businessId: $data['business_id'] ?? $data['businessId'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->businessId,
            'external_id' => $this->externalId,
            'name' => $this->name,
            'slug' => $this->slug,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'tax_code' => $this->taxCode,
            'description' => $this->description,
            'logo' => $this->logo,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'meta_keywords' => $this->metaKeywords,
            'status' => $this->status,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array { return $this->toArray(); }

    public function getUrl(): string { return '/nha-xuat-ban/' . ($this->slug ?? $this->externalId); }
    public function isActive(): bool { return $this->status === 'active'; }
}
