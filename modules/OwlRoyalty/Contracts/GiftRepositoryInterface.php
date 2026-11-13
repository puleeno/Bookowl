<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

interface GiftRepositoryInterface
{
    public function findById(string $businessId, string $royaltyExternalId, string $externalId): ?array;

    public function findByRoyalty(string $businessId, string $royaltyExternalId, bool $activeOnly = false): array;

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array;

    public function save(string $businessId, string $royaltyExternalId, array $data): array;

    public function delete(string $businessId, string $royaltyExternalId, string $externalId): bool;

    public function updateStock(string $businessId, string $royaltyExternalId, string $externalId, int $quantity): bool;

    public function updateStatus(string $businessId, string $royaltyExternalId, string $externalId, bool $isActive): bool;

    public function getAvailableGifts(string $businessId, string $royaltyExternalId, int $customerPoints): array;

    public function table(string $name): string;
}