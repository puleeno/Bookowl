<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

/**
 * Cross-sales mapping rule repository.
 *
 * Manages configurable rules that drive auto-linking between subsites.
 * All methods are scoped by businessId.
 */
interface CrossSalesMappingRuleRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $ruleId): ?array;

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

    public function delete(string $businessId, string $ruleId): bool;

    /**
     * Set status to active/inactive for a rule.
     */
    public function updateStatus(string $businessId, string $ruleId, string $status): bool;

    /**
     * Find all active rules for a source subsite.
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveBySource(string $businessId, string $sourceSubsiteId): array;
}
