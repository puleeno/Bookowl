<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

interface StoreRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $storeId): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $businessId, string $slug): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByOwnerId(string $businessId, string $ownerId): ?array;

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

    public function delete(string $businessId, string $storeId): bool;

    public function updateStatus(string $businessId, string $storeId, string $status): bool;
}
