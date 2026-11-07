<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Contracts;

interface ProductAuthorRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    public function find(string $businessId, string $externalId): ?array;

    public function findById(string $businessId, int $id): ?array;

    public function findBySlug(string $businessId, string $slug): ?array;

    public function findByMaster(string $businessId, string $masterExternalId): array;

    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $externalId): bool;
}