<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

interface SubsiteRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $subsiteId): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findBySiteId(string $businessId, string $siteId): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByDomain(string $businessId, string $domain): ?array;

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    /**
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $subsiteId): bool;

    public function updateStatus(string $businessId, string $subsiteId, string $status): bool;

    public function incrementSalesCount(string $businessId, string $subsiteId): bool;

    public function incrementFollowers(string $businessId, string $subsiteId): bool;

    public function toggleFollow(string $businessId, string $subsiteId, bool $following): bool;
}
