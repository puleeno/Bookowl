<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Contracts;

interface CustomerPointsRepositoryInterface
{
    public function findById(string $businessId, string $royaltyExternalId, string $customerExternalId): ?array;

    public function findByRoyalty(string $businessId, string $royaltyExternalId, int $offset, int $size, array $sort = []): array;

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array;

    public function save(string $businessId, string $royaltyExternalId, array $data): array;

    public function delete(string $businessId, string $royaltyExternalId, string $customerExternalId): bool;

    public function addPoints(string $businessId, string $royaltyExternalId, string $customerExternalId, int $points, string $customerName = '', string $customerMobile = '', string $customerEmail = ''): array;

    public function deductPoints(string $businessId, string $royaltyExternalId, string $customerExternalId, int $points): array;

    public function getCustomerBalance(string $businessId, string $royaltyExternalId, string $customerExternalId): ?array;

    /**
     * Balance for display contexts: a logged-in customer whose points record
     * does not exist yet gets a zero-balance row (bronze, 0 xu) instead of
     * null — otherwise the storefront mistakes "no record yet" for "guest"
     * and shows the login CTA to an authenticated user.
     *
     * @return array<string, mixed>
     */
    public function getCustomerBalanceOrZero(string $businessId, string $royaltyExternalId, string $customerExternalId, string $customerName = ''): array;

    public function getLeaderboard(string $businessId, string $royaltyExternalId, int $limit): array;

    /**
     * Re-derive every customer's stored tier from the royalty's current
     * config thresholds (called after thresholds are saved).
     *
     * @return int number of rows whose tier changed
     */
    public function recalculateTiers(string $businessId, string $royaltyExternalId): int;
}