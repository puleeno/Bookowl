<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

interface LinkedSiteRepositoryInterface
{
    public function findById(string $businessId, string $id): ?array;

    public function findByRoyaltyAndSubsite(string $businessId, string $royaltyExternalId, string $subsiteId): ?array;

    public function findByRoyalty(string $businessId, string $royaltyExternalId): array;

    public function findBySubsite(string $businessId, string $subsiteId): ?array;

    public function findByStore(string $businessId, string $storeId): array;

    public function getActiveLinkedSites(string $businessId, string $royaltyExternalId): array;

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $id): bool;

    public function updateStatus(string $businessId, string $id, string $status): bool;
}