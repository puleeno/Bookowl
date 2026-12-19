<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesLinkRepositoryInterface;
use PrestoWorld\Modules\BookPress\Models\CrossSalesLink as CrossSalesLinkModel;

/**
 * Cross-sales stock sync service.
 *
 * Keeps stock in sync between linked products on two BookPress subsites.
 * When a sale decreases stock on one side, the linked product on the other
 * side is decreased by the same quantity.
 *
 * sync_direction on the link controls which directions are allowed:
 *   - 'both' → sync both ways
 *   - 'source_to_target' → only source → target
 *   - 'target_to_source' → only target → source
 */
final class CrossSalesStockSyncService
{
    public function __construct(
        private CrossSalesLinkRepositoryInterface $links,
        private ProductVariantRepositoryInterface $variants,
    ) {}

    /**
     * Stock decreased on a source product. Sync the same decrease to all
     * active target links.
     *
     * @return array{success: int, failed: int, errors: list<string>}
     */
    public function syncFromSource(string $businessId, string $sourceSubsiteId, string $sourceProductExternalId, int $quantity): array
    {
        $links = $this->links->findActiveBySource($businessId, $sourceSubsiteId, $sourceProductExternalId);

        return $this->syncLinks($businessId, $links, $quantity, 'target_product_external_id', 'target_subsite_id');
    }

    /**
     * Stock decreased on a target product. Sync the same decrease back to all
     * active source links.
     *
     * @return array{success: int, failed: int, errors: list<string>}
     */
    public function syncFromTarget(string $businessId, string $targetSubsiteId, string $targetProductExternalId, int $quantity): array
    {
        $links = $this->links->findActiveByTarget($businessId, $targetSubsiteId, $targetProductExternalId);

        return $this->syncLinks($businessId, $links, $quantity, 'source_product_external_id', 'source_subsite_id');
    }

    /**
     * @param list<array<string, mixed>> $links
     *
     * @return array{success: int, failed: int, errors: list<string>}
     */
    private function syncLinks(string $businessId, array $links, int $quantity, string $targetField, string $labelField): array
    {
        $success = 0;
        $failed = 0;
        $errors = [];

        foreach ($links as $raw) {
            $link = CrossSalesLinkModel::fromArray($raw);

            if ($targetField === 'target_product_external_id' && !$link->isSourceToTarget()) {
                continue;
            }
            if ($targetField === 'source_product_external_id' && !$link->isTargetToSource()) {
                continue;
            }

            try {
                $this->variants->updateStock(
                    $businessId,
                    (string) ($raw[$targetField] ?? ''),
                    $quantity,
                    'subtract',
                );
                $success++;
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = sprintf(
                    '%s %s/%s: %s',
                    ucfirst($targetField === 'target_product_external_id' ? 'target' : 'source'),
                    (string) ($raw[$labelField] ?? ''),
                    (string) ($raw[$targetField] ?? ''),
                    $e->getMessage(),
                );
            }
        }

        return ['success' => $success, 'failed' => $failed, 'errors' => $errors];
    }

    /**
     * Manually reconcile stock for all active links in a business.
     * For each link, reads current stock from source and forces target to match
     * (or vice versa depending on direction). Useful for initial setup.
     *
     * @return array{processed: int, synced: int, errors: list<string>}
     */
    public function reconcileAll(string $businessId): array
    {
        $result = $this->links->search($businessId, ['status' => 'active'], 0, 1000, []);
        $links = $result['items'];

        $processed = 0;
        $synced = 0;
        $errors = [];

        foreach ($links as $raw) {
            $processed++;

            try {
                $link = CrossSalesLinkModel::fromArray($raw);

                $sourceVariant = $this->variants->find(
                    $businessId,
                    $link->sourceProductExternalId,
                );
                $targetVariant = $this->variants->find(
                    $businessId,
                    $link->targetProductExternalId,
                );

                if (!$sourceVariant || !$targetVariant) {
                    $errors[] = sprintf(
                        'link %s: source or target variant not found',
                        $link->externalId,
                    );
                    continue;
                }

                $sourceStock = (int) ($sourceVariant['stock_on_hand'] ?? 0);
                $targetStock = (int) ($targetVariant['stock_on_hand'] ?? 0);

                if ($link->isSourceToTarget() && $targetStock !== $sourceStock) {
                    $this->variants->updateStock(
                        $businessId,
                        $link->targetProductExternalId,
                        $sourceStock,
                        'set',
                    );
                    $synced++;
                }

                if ($link->isTargetToSource() && $sourceStock !== $targetStock) {
                    $this->variants->updateStock(
                        $businessId,
                        $link->sourceProductExternalId,
                        $targetStock,
                        'set',
                    );
                    $synced++;
                }
            } catch (\Throwable $e) {
                $errors[] = sprintf(
                    'link %s: %s',
                    (string) ($raw['external_id'] ?? ''),
                    $e->getMessage(),
                );
            }
        }

        return ['processed' => $processed, 'synced' => $synced, 'errors' => $errors];
    }
}
