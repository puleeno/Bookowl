<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookAuction\Contracts;

interface AuctionRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function save(string $businessId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
    public function placeBid(string $businessId, string $auctionExternalId, string $userId, string $userName, int $amount): array;
    public function active(string $businessId, int $limit): array;
}

interface BidRepositoryInterface
{
    public function listByAuction(string $auctionExternalId, int $offset, int $size): array;
    public function save(string $businessId, array $data): array;
    public function highestBid(string $auctionExternalId): ?array;
}
