<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

interface RoyaltyRepositoryInterface
{
    public function findById(string $businessId, string $externalId): ?array;

    public function findBySubsiteId(string $businessId, string $subsiteId): ?array;

    public function findBySlug(string $businessId, string $slug): ?array;

    public function findByOwnerId(string $businessId, string $ownerId): ?array;

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $externalId): bool;

    public function updateStatus(string $businessId, string $externalId, bool $isActive): bool;
}