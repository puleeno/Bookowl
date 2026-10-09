<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Models;

use JsonSerializable;

final class Domain implements JsonSerializable
{
    private const STATUS_PENDING = 'pending';
    private const STATUS_ACTIVE = 'active';
    private const STATUS_FAILED = 'failed';
    private const STATUS_INACTIVE = 'inactive';

    public function __construct(
        public readonly string $externalId,
        public readonly string $businessId,
        public readonly string $subsiteId,
        public readonly string $domain,
        public readonly string $sslStatus,
        public readonly bool $isPrimary,
        public readonly string $status,
        public readonly ?int $activatedAt,
        public readonly ?int $expiresAt,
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
            subsiteId: (string) ($data['subsite_id'] ?? ''),
            domain: (string) ($data['domain'] ?? ''),
            sslStatus: (string) ($data['ssl_status'] ?? 'none'),
            isPrimary: (bool) ($data['is_primary'] ?? false),
            status: (string) ($data['status'] ?? self::STATUS_PENDING),
            activatedAt: $data['activated_at'] ?? null,
            expiresAt: $data['expires_at'] ?? null,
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
            'subsite_id' => $this->subsiteId,
            'domain' => $this->domain,
            'ssl_status' => $this->sslStatus,
            'is_primary' => $this->isPrimary,
            'status' => $this->status,
            'activated_at' => $this->activatedAt,
            'expires_at' => $this->expiresAt,
            'payload' => $this->payload,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasSsl(): bool
    {
        return $this->sslStatus === 'active';
    }

    public function getUrl(string $path = ''): string
    {
        $url = 'https://' . $this->domain;

        return $url . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }
}
