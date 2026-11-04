<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Models;

use JsonSerializable;

final class Store implements JsonSerializable
{
    private const STATUS_DRAFT = 'draft';
    private const STATUS_ACTIVE = 'active';
    private const STATUS_SUSPENDED = 'suspended';
    private const STATUS_ARCHIVED = 'archived';

    public function __construct(
        public readonly string $externalId,
        public readonly string $businessId,
        public readonly string $ownerId,
        public readonly string $storeName,
        public readonly string $slug,
        public readonly string $slogan,
        public readonly string $description,
        public readonly string $logo,
        public readonly string $banner,
        public readonly string $theme,
        public readonly int $rating,
        public readonly int $reviewsCount,
        public readonly int $followersCount,
        public readonly int $salesCount,
        public readonly ?string $location,
        public readonly ?string $phone,
        public readonly ?string $email,
        public readonly string $status,
        public readonly ?int $verifiedAt,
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
            ownerId: (string) ($data['owner_id'] ?? ''),
            storeName: (string) ($data['store_name'] ?? ''),
            slug: (string) ($data['slug'] ?? ''),
            slogan: (string) ($data['slogan'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            logo: (string) ($data['logo'] ?? ''),
            banner: (string) ($data['banner'] ?? ''),
            theme: (string) ($data['theme'] ?? 'amber'),
            rating: (int) ($data['rating'] ?? 0),
            reviewsCount: (int) ($data['reviews_count'] ?? 0),
            followersCount: (int) ($data['followers_count'] ?? 0),
            salesCount: (int) ($data['sales_count'] ?? 0),
            location: $data['location'] ?? null,
            phone: $data['phone'] ?? null,
            email: $data['email'] ?? null,
            status: (string) ($data['status'] ?? self::STATUS_DRAFT),
            verifiedAt: $data['verified_at'] ?? null,
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            createdAt: (int) ($data['created_at'] ?? 0),
            updatedAt: (int) ($data['updated_at'] ?? 0),
            id: isset($data['id']) && $data['id'] !== null && $data['id'] !== '' ? (int) $data['id'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->businessId,
            'external_id' => $this->externalId,
            'owner_id' => $this->ownerId,
            'store_name' => $this->storeName,
            'slug' => $this->slug,
            'slogan' => $this->slogan,
            'description' => $this->description,
            'logo' => $this->logo,
            'banner' => $this->banner,
            'theme' => $this->theme,
            'rating' => $this->rating,
            'reviews_count' => $this->reviewsCount,
            'followers_count' => $this->followersCount,
            'sales_count' => $this->salesCount,
            'location' => $this->location,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $this->status,
            'verified_at' => $this->verifiedAt,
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

    public function isVerified(): bool
    {
        return $this->verifiedAt !== null && $this->verifiedAt > 0;
    }

    public function getRatingFormatted(): string
    {
        return number_format($this->rating, 2);
    }

    public function getFollowersCountFormatted(): string
    {
        return $this->formatCount($this->followersCount);
    }

    public function getSalesCountFormatted(): string
    {
        return $this->formatCount($this->salesCount);
    }

    private function formatCount(int $count): string
    {
        if ($count >= 1000000) {
            return round($count / 1000000, 1) . 'M';
        }
        if ($count >= 1000) {
            return round($count / 1000, 1) . 'K';
        }
        return (string) $count;
    }
}
