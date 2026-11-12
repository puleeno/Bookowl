<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

interface ProductCreditsRepositoryInterface
{
    public function findById(string $businessId, string $royaltyExternalId, string $productExternalId): ?array;

    public function findByRoyalty(string $businessId, string $royaltyExternalId): array;

    public function findBySubsite(string $businessId, string $royaltyExternalId, string $subsiteId): array;

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array;

    public function save(string $businessId, string $royaltyExternalId, array $data): array;

    public function delete(string $businessId, string $royaltyExternalId, string $productExternalId): bool;

    public function updateStatus(string $businessId, string $royaltyExternalId, string $productExternalId, bool $isActive): bool;

    public function getCreditsForProduct(string $businessId, string $royaltyExternalId, string $productExternalId): ?array;

    public function bulkSave(string $businessId, string $royaltyExternalId, array $items): array;
}