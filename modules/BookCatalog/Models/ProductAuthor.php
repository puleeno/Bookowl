<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Models;

use JsonSerializable;

/**
 * Product Author - Author entity with SEO metadata (like a post).
 * Reusable across multiple books via product_master_authors.
 */
final class ProductAuthor implements JsonSerializable
{
    public function __construct(
        public readonly string $externalId,
        public readonly string $name,
        public readonly ?string $slug,
        public readonly ?string $bio,
        public readonly ?string $avatar,
        public readonly ?string $birthDate,
        public readonly ?string $nationality,
        public readonly ?string $gender,
        public readonly ?string $language,
        public readonly array $socialLinks,
        public readonly array $awards,
        public readonly array $representativeWorks,
        public readonly ?string $metaTitle,
        public readonly ?string $metaDescription,
        public readonly ?string $metaKeywords,
        public readonly string $status,
        public readonly array $payload,
        public readonly int $createdAt,
        public readonly int $updatedAt,
        public readonly bool $aiAudit,
        public readonly bool $manualAudit,
        public readonly ?int $id = null,
        public readonly ?string $businessId = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            externalId: (string) ($data['external_id'] ?? $data['externalId'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            slug: $data['slug'] ?? null,
            bio: $data['bio'] ?? null,
            avatar: $data['avatar'] ?? null,
            birthDate: $data['birth_date'] ?? $data['birthDate'] ?? null,
            nationality: $data['nationality'] ?? null,
            gender: $data['gender'] ?? null,
            language: $data['language'] ?? null,
            socialLinks: is_array($data['social_links'] ?? null) ? $data['social_links'] : [],
            awards: is_array($data['awards'] ?? null) ? $data['awards'] : [],
            representativeWorks: is_array($data['representative_works'] ?? null) ? $data['representative_works'] : [],
            metaTitle: $data['meta_title'] ?? $data['metaTitle'] ?? null,
            metaDescription: $data['meta_description'] ?? $data['metaDescription'] ?? null,
            metaKeywords: $data['meta_keywords'] ?? $data['metaKeywords'] ?? null,
            status: (string) ($data['status'] ?? 'active'),
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            createdAt: (int) ($data['created_at'] ?? $data['createdAt'] ?? 0),
            updatedAt: (int) ($data['updated_at'] ?? $data['updatedAt'] ?? 0),
            aiAudit: (bool) ($data['ai_audit'] ?? $data['aiAudit'] ?? false),
            manualAudit: (bool) ($data['manual_audit'] ?? $data['manualAudit'] ?? false),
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
            'bio' => $this->bio,
            'avatar' => $this->avatar,
            'birth_date' => $this->birthDate,
            'nationality' => $this->nationality,
            'gender' => $this->gender,
            'language' => $this->language,
            'social_links' => $this->socialLinks,
            'awards' => $this->awards,
            'representative_works' => $this->representativeWorks,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'meta_keywords' => $this->metaKeywords,
            'status' => $this->status,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'ai_audit' => $this->aiAudit,
            'manual_audit' => $this->manualAudit,
        ];
    }

    public function jsonSerialize(): array { return $this->toArray(); }

    public function getUrl(): string { return '/tac-gia/' . ($this->slug ?? $this->externalId); }
    public function isActive(): bool { return $this->status === 'active'; }
}
