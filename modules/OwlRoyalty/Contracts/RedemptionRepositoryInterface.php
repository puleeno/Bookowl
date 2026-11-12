<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

interface RedemptionRepositoryInterface
{
    public function findById(string $businessId, string $id): ?array;

    public function findByRoyalty(string $businessId, string $royaltyExternalId, int $offset, int $size, array $sort = []): array;

    public function findByCustomer(string $businessId, string $royaltyExternalId, string $customerExternalId, int $offset, int $size, array $sort = []): array;

    public function findByGift(string $businessId, string $royaltyExternalId, string $giftExternalId, int $offset, int $size, array $sort = []): array;

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array;

    public function save(string $businessId, string $royaltyExternalId, array $data): array;

    public function updateStatus(string $businessId, string $id, string $status, string $processedBy = '', array $meta = []): bool;

    public function getCustomerRedemptions(string $businessId, string $royaltyExternalId, string $customerExternalId): array;

    public function getPendingCount(string $businessId, string $royaltyExternalId): int;
}