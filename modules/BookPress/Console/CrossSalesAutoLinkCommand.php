<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Console;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Service\CrossSalesAutoLinkService;
use Witals\Framework\Console\Command;

/**
 * Auto-link cheephub products whose name contains "(BOL)" to their bookowl
 * counterparts (matched by SKU) using cross-sales links.
 *
 * Runs as a background task (cron / scheduler) so stock stays in sync
 * between cheephub and bookowl once a sale happens on either side.
 *
 * Usage:
 *   php witals cross-sales:auto-link --business-id=<biz>
 *   php witals cross-sales:auto-link --all --limit=100
 *   php witals cross-sales:auto-link --business-id=<biz> --dry-run
 */
final class CrossSalesAutoLinkCommand extends Command
{
    protected string $name = 'cross-sales:auto-link';
    protected string $description = 'Auto-link cheephub (BOL) products to bookowl via cross-sales links';
    protected array $options = [
        '--business-id=ID' => 'Process a specific business (required unless --all)',
        '--limit=N' => 'Max cheephub products to check per business (default: 50)',
        '--dry-run' => 'Show what would be linked without creating links',
        '--all' => 'Process all businesses that have both cheephub and bookowl subsites',
    ];

    public function handle(array $args): int
    {
        $businessId = (string) $this->getOption($args, 'business-id', '');
        $rawLimit = $this->getOption($args, 'limit', 50);
        $limit = is_numeric($rawLimit) ? max(1, (int) $rawLimit) : 50;
        $dryRun = (bool) $this->getOption($args, 'dry-run', false);
        $all = (bool) $this->getOption($args, 'all', false);

        $service = $this->app->make(CrossSalesAutoLinkService::class);
        if (!$service instanceof CrossSalesAutoLinkService) {
            $this->error('CrossSalesAutoLinkService is not bound in the container.');

            return 1;
        }

        $db = $this->app->make(DatabaseInterface::class);
        $prefix = (string) ($this->app->config('bookpress.table_prefix', 'pw_') ?: 'pw_');

        $businessIds = [];
        if ($businessId !== '') {
            $businessIds[] = $businessId;
        } elseif ($all) {
            $businessIds = $service->findBusinessesWithBothSubsites($db, $prefix);
            if ($businessIds === []) {
                $this->info('No businesses found with both cheephub and bookowl subsites.');

                return 0;
            }
        } else {
            $this->error('Provide --business-id=<ID> or --all to process all businesses.');

            return 1;
        }

        $totalLinked = 0;
        $totalSkipped = 0;
        $totalErrors = 0;

        foreach ($businessIds as $bid) {
            $this->comment("Processing business: $bid");
            $result = $service->autoLink($bid, $limit, $dryRun);

            $totalLinked += $result['linked'];
            $totalSkipped += $result['skipped'];
            $totalErrors += count($result['errors']);

            $this->info(
                "  linked={$result['linked']} skipped={$result['skipped']}" .
                (count($result['errors']) > 0 ? " errors=" . count($result['errors']) : '')
            );

            foreach ($result['errors'] as $err) {
                $this->warn("  - $err");
            }
        }

        $this->info(
            "Done: {$totalLinked} linked, {$totalSkipped} skipped, {$totalErrors} errors."
        );

        return $totalErrors > 0 ? 1 : 0;
    }
}
