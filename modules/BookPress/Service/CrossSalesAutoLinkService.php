<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesLinkRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesMappingRuleRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;

/**
 * Auto-links products between subsites using configurable mapping rules.
 *
 * Rules are defined per business (e.g. "cheephub name contains '(BOL)' →
 * bookowl match by SKU"). Once linked, stock is kept in sync via
 * CrossSalesStockSyncService.
 *
 * Runs as a background task (console command).
 */
final class CrossSalesAutoLinkService
{
    public function __construct(
        private SubsiteRepositoryInterface $subsites,
        private ProductRepositoryInterface $products,
        private CrossSalesLinkRepositoryInterface $links,
        private CrossSalesMappingRuleRepositoryInterface $rules,
    ) {}

    /**
     * Auto-link products for one business using all active mapping rules.
     *
     * @return array{linked: int, skipped: int, errors: list<string>}
     */
    public function autoLink(string $businessId, int $limit = 50, bool $dryRun = false): array
    {
        $businessRules = $this->rules->findActiveBySource($businessId, '');
        // findActiveBySource filters by source_subsite_id too; we want all rules
        // for this business, so fetch via search without source filter.
        $result = $this->rules->search($businessId, ['status' => 'active'], 0, 1000, []);
        $businessRules = $result['items'];

        $linked = 0;
        $skipped = 0;
        $errors = [];

        foreach ($businessRules as $raw) {
            $sourceSubsiteId = (string) ($raw['source_subsite_id'] ?? '');
            $targetSubsiteId = (string) ($raw['target_subsite_id'] ?? '');
            $sourceMatchField = (string) ($raw['source_match_field'] ?? 'name');
            $sourceMatchPattern = (string) ($raw['source_match_pattern'] ?? '');
            $sourceMatchOperator = (string) ($raw['source_match_operator'] ?? 'contains');
            // Join key on the source side. Historically auto-link matched
            // SKU → SKU while the rule's source_match_field only declares
            // which field carries the pattern (e.g. name contains "(BOL)").
            // A rule may set source_join_field explicitly for other fields.
            $sourceJoinField = (string) ($raw['source_join_field'] ?? ($sourceMatchField === 'name' ? 'sku' : $sourceMatchField));
            $targetMatchField = (string) ($raw['target_match_field'] ?? 'sku');

            if ($sourceMatchPattern === '') {
                $skipped++;
                continue;
            }

            // Find source products matching the rule's pattern
            $filters = [
                'subsite_id' => $sourceSubsiteId,
                'keyword' => $sourceMatchPattern,
            ];
            $sourceProducts = $this->products->search($businessId, $filters, 0, $limit);

            foreach ($sourceProducts['items'] as $sp) {
                $sourceValue = trim((string) ($sp[$sourceMatchField] ?? ''));
                if ($sourceValue === '') {
                    $skipped++;
                    continue;
                }

                // Verify the source product actually matches the rule pattern
                // (keyword search is broad; do an exact operator check)
                if (!$this->patternMatches($sourceValue, $sourceMatchPattern, $sourceMatchOperator)) {
                    $skipped++;
                    continue;
                }

                $spExternalId = (string) ($sp['external_id'] ?? '');
                $joinValue = trim((string) ($sp[$sourceJoinField] ?? ''));
                if ($joinValue === '') {
                    $skipped++;
                    continue;
                }

                // Find target products where target_match_field matches the
                // source product's join value (default: SKU → SKU).
                $targetFilters = [
                    'subsite_id' => $targetSubsiteId,
                    'keyword' => $joinValue,
                ];
                $targetProducts = $this->products->search($businessId, $targetFilters, 0, 5);

                $matched = null;
                foreach ($targetProducts['items'] as $tp) {
                    if ((string) ($tp[$targetMatchField] ?? '') === $joinValue) {
                        $matched = $tp;
                        break;
                    }
                }

                if ($matched === null) {
                    $skipped++;
                    continue;
                }

                $tpExternalId = (string) ($matched['external_id'] ?? '');

                // Check if link already exists
                $existing = $this->links->findByProducts(
                    $businessId,
                    $sourceSubsiteId,
                    $spExternalId,
                    $targetSubsiteId,
                    $tpExternalId,
                );

                if ($existing !== null) {
                    $skipped++;
                    continue;
                }

                if (!$dryRun) {
                    try {
                        $this->links->save($businessId, [
                            'source_subsite_id' => $sourceSubsiteId,
                            'source_product_external_id' => $spExternalId,
                            'target_subsite_id' => $targetSubsiteId,
                            'target_product_external_id' => $tpExternalId,
                            'sync_direction' => (string) ($raw['sync_direction'] ?? 'both'),
                            'status' => 'active',
                            'notes' => 'Auto-linked by mapping rule #' . ((string) ($raw['id'] ?? '')),
                            'payload' => [],
                        ]);
                    } catch (\Throwable $e) {
                        $errors[] = sprintf(
                            '%s/%s → %s/%s: %s',
                            $sourceSubsiteId,
                            $spExternalId,
                            $targetSubsiteId,
                            $tpExternalId,
                            $e->getMessage(),
                        );
                        $skipped++;
                        continue;
                    }
                }

                $linked++;
            }
        }

        return ['linked' => $linked, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Check whether $value matches $pattern using $operator.
     */
    private function patternMatches(string $value, string $pattern, string $operator): bool
    {
        if ($pattern === '') {
            return false;
        }

        return match ($operator) {
            'contains' => str_contains($value, $pattern),
            'equals' => $value === $pattern,
            'starts_with' => str_starts_with($value, $pattern),
            default => str_contains($value, $pattern),
        };
    }

    /**
     * Find all business_ids that have both cheephub and bookowl subsites.
     *
     * @return list<string>
     */
    public function findBusinessesWithBothSubsites(DatabaseInterface $db, string $tablePrefix): array
    {
        $table = $tablePrefix . 'bookpress_subsites';

        if (!$db->hasTable($table)) {
            return [];
        }

        $rows = $db->select('business_id')
            ->from($table)
            ->where('subsite_id', 'IN', ['cheephub', 'bookowl'])
            ->groupBy('business_id')
            ->run()
            ->fetchAll();

        $businesses = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $bid = (string) ($row['business_id'] ?? '');
            if ($bid !== '' && !in_array($bid, $businesses, true)) {
                $businesses[] = $bid;
            }
        }

        return $businesses;
    }
}
