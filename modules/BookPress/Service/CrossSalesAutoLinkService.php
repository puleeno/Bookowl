<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesLinkRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;

/**
 * Auto-links cheephub products whose name contains "(BOL)" to their
 * bookowl counterparts (matched by SKU) using cross-sales links.
 *
 * Runs as a background task (console command) so that once a sale happens
 * on either side, stock is kept in sync via CrossSalesStockSyncService.
 */
final class CrossSalesAutoLinkService
{
    public function __construct(
        private SubsiteRepositoryInterface $subsites,
        private ProductRepositoryInterface $products,
        private CrossSalesLinkRepositoryInterface $links,
    ) {}

    /**
     * Auto-link cheephub → bookowl for one business.
     *
     * @return array{linked: int, skipped: int, errors: list<string>}
     */
    public function autoLink(string $businessId, int $limit = 50, bool $dryRun = false): array
    {
        $cheephub = $this->subsites->findBySiteId($businessId, 'cheephub');
        $bookowl = $this->subsites->findBySiteId($businessId, 'bookowl');

        if ($cheephub === null || $bookowl === null) {
            return [
                'linked' => 0,
                'skipped' => 0,
                'errors' => [
                    'Both cheephub and bookowl subsites must exist for business ' . $businessId,
                ],
            ];
        }

        $cheephubProducts = $this->products->search($businessId, [
            'subsite_id' => 'cheephub',
            'keyword' => '(BOL)',
        ], 0, $limit);

        $linked = 0;
        $skipped = 0;
        $errors = [];

        foreach ($cheephubProducts['items'] as $cp) {
            $sku = trim((string) ($cp['sku'] ?? ''));
            $cpExternalId = (string) ($cp['external_id'] ?? '');

            if ($sku === '') {
                $skipped++;
                continue;
            }

            // Find matching bookowl product by SKU
            $bookowlProducts = $this->products->search($businessId, [
                'subsite_id' => 'bookowl',
                'keyword' => $sku,
            ], 0, 5);

            $matched = null;
            foreach ($bookowlProducts['items'] as $bp) {
                if ((string) ($bp['sku'] ?? '') === $sku) {
                    $matched = $bp;
                    break;
                }
            }

            if ($matched === null) {
                $skipped++;
                continue;
            }

            $bpExternalId = (string) ($matched['external_id'] ?? '');

            // Check if link already exists
            $existing = $this->links->findByProducts(
                $businessId,
                'cheephub',
                $cpExternalId,
                'bookowl',
                $bpExternalId,
            );

            if ($existing !== null) {
                $skipped++;
                continue;
            }

            if (!$dryRun) {
                try {
                    $this->links->save($businessId, [
                        'source_subsite_id' => 'cheephub',
                        'source_product_external_id' => $cpExternalId,
                        'target_subsite_id' => 'bookowl',
                        'target_product_external_id' => $bpExternalId,
                        'sync_direction' => 'both',
                        'status' => 'active',
                        'notes' => 'Auto-linked: cheephub name contains (BOL)',
                        'payload' => [],
                    ]);
                } catch (\Throwable $e) {
                    $errors[] = sprintf(
                        'cheephub %s → bookowl %s: %s',
                        $cpExternalId,
                        $bpExternalId,
                        $e->getMessage(),
                    );
                    $skipped++;
                    continue;
                }
            }

            $linked++;
        }

        return ['linked' => $linked, 'skipped' => $skipped, 'errors' => $errors];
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
