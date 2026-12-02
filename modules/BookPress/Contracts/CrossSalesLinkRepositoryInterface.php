<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

/**
 * Cross-sales link repository.
 *
 * Links products between two BookPress subsites so stock is kept in sync
 * when a sale happens on either side. All methods are scoped by businessId.
 */
interface CrossSalesLinkRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $linkId): ?array;

    /**
     * Find an existing link by source + target product pair.
     *
     * @return array<string, mixed>|null
     */
    public function findByProducts(
        string $businessId,
        string $sourceSubsiteId,
        string $sourceProductExternalId,
        string $targetSubsiteId,
        string $targetProductExternalId,
    ): ?array;

    /**
     * @param array<string, mixed> $filters status, source_subsite_id, target_subsite_id
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $linkId): bool;

    /**
     * Set status to active/inactive for a link.
     */
    public function updateStatus(string $businessId, string $linkId, string $status): bool;

    /**
     * Find all active links for a source subsite + product (used when stock
     * changes on source to know which targets to sync).
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveBySource(string $businessId, string $sourceSubsiteId, string $sourceProductExternalId): array;

    /**
     * Find all active links for a target subsite + product (used when stock
     * changes on target to know which sources to sync back).
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveByTarget(string $businessId, string $targetSubsiteId, string $targetProductExternalId): array;
}
