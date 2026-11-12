<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

interface TransactionRepositoryInterface
{
    public function findById(string $businessId, string $id): ?array;

    public function findByRoyalty(string $businessId, string $royaltyExternalId, int $offset, int $size, array $sort = []): array;

    public function findByCustomer(string $businessId, string $royaltyExternalId, string $customerExternalId, int $offset, int $size, array $sort = []): array;

    public function findByReference(string $businessId, string $royaltyExternalId, string $referenceType, string $referenceId): ?array;

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array;

    public function save(string $businessId, string $royaltyExternalId, array $data): array;

    public function getSummary(string $businessId, string $royaltyExternalId, int $from, int $to): array;
}