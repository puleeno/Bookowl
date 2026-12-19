<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Models;

use JsonSerializable;

final class Subsite implements JsonSerializable
{
    private const STATUS_DRAFT = 'draft';
    private const STATUS_ACTIVE = 'active';
    private const STATUS_SUSPENDED = 'suspended';

    public function __construct(
        public readonly string $externalId,
        public readonly string $businessId,
        public readonly string $storeId,
        public readonly string $subsiteId,
        public readonly string $slug,
        public readonly string $title,
        public readonly string $description,
        public readonly string $theme,
        public readonly string $layout,
        public readonly bool $isActive,
        public readonly ?string $customDomain,
        public readonly string $sslStatus,
        public readonly array $config,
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
            subsiteId: (string) ($data['subsite_id'] ?? ''),
            slug: (string) ($data['slug'] ?? ''),
            title: (string) ($data['title'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            theme: (string) ($data['theme'] ?? 'amber'),
            layout: (string) ($data['layout'] ?? 'default'),
            isActive: (bool) ($data['is_active'] ?? false),
            customDomain: $data['custom_domain'] ?? null,
            sslStatus: (string) ($data['ssl_status'] ?? 'none'),
            config: is_array($data['config'] ?? null) ? $data['config'] : [],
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
            'subsite_id' => $this->subsiteId,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'theme' => $this->theme,
            'layout' => $this->layout,
            'is_active' => $this->isActive,
            'custom_domain' => $this->customDomain,
            'ssl_status' => $this->sslStatus,
            'config' => $this->config,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function isPublished(): bool
    {
        return $this->isActive && $this->status() === self::STATUS_ACTIVE;
    }

    public function status(): string
    {
        return $this->isActive ? self::STATUS_ACTIVE : self::STATUS_DRAFT;
    }

    public function hasCustomDomain(): bool
    {
        return $this->customDomain !== null && $this->customDomain !== '';
    }

    public function hasSsl(): bool
    {
        return $this->sslStatus === 'active';
    }

    public function getSubsiteUrl(string $baseUrl, string $path = ''): string
    {
        // Custom domain may be stored with a scheme/port from an older
        // import ("https://sachcugiare.vn/") — normalize to a bare host so
        // the clean URL never doubles the scheme or keeps a trailing path.
        // Without a custom domain the canonical origin is the sub-site's
        // default tenant subdomain ({siteId}.bookowl.org); the prefixed
        // /bookpress/{siteId}/… shape is internal system routing only and
        // never a frontend URL. $baseUrl is kept for signature compat.
        $customDomain = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::normalizeDomain($this->customDomain);
        $full = $customDomain !== null
            ? 'https://' . $customDomain
            : \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::defaultOrigin(['subsite_id' => $this->subsiteId]);

        $full ??= rtrim($baseUrl, '/') . '/bookpress/' . $this->subsiteId;

        return $full . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }
}
