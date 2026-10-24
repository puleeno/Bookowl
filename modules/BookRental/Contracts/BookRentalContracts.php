<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental\Contracts;

interface BookRentalPriceTierRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function save(string $businessId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
    public function findActiveByDays(string $businessId, int $days): ?array;
}

interface BookRentalRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function findByCode(string $businessId, string $code): ?array;
    public function save(string $businessId, array $data): array;
    public function updateStatus(string $businessId, string $externalId, string $status): array;
    public function returnBooks(string $businessId, string $externalId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
}

interface BookRentalItemRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function save(string $businessId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
}

interface BookRentalServiceInterface
{
    /**
     * Tính tiền cọc và tiền thuê dựa trên giá bán và ngạch giá ngày.
     * @return ['deposit_amount' => int, 'rental_fee' => int, 'refund_amount' => int, 'total_days' => int, 'price_tier' => array|null]
     */
    public function calculate(string $businessId, int $salePriceTotal, int $rentalDays): array;

    /**
     * Tạo phiếu thuê sách (nhận cọc, giao sách).
     */
    public function rent(string $businessId, array $data): array;

    /**
     * Thu sách về, hoàn cọc trừ phí thuê (và phí hư hỏng nếu có).
     */
    public function returnRental(string $businessId, string $rentalExternalId, array $data): array;
}
