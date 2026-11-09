<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Console;

use PrestoWorld\Core\SyncCore\Archive\PayloadArchiveService;
use Witals\Framework\Console\Command;

final class SyncArchiveExpiredCommand extends Command
{
    protected string $name = 'sync:archive-expired';
    protected string $description = 'Back up sync payload versions older than 90 days to the sheet archive, then clear them from the DB';
    protected array $options = [
        '--limit' => 'Maximum rows archived per run (default 500)',
        '--dry-run' => 'Report how many rows are due without writing anything',
    ];

    public function handle(array $args): int
    {
        $limit = (int) $this->getOption($args, 'limit', 500);
        if ($limit < 1) {
            $limit = 500;
        }

        $service = $this->app->make(PayloadArchiveService::class);
        if (!$service instanceof PayloadArchiveService) {
            $this->error('PayloadArchiveService is not bound in the container.');

            return 1;
        }

        $dryRun = $this->hasOption($args, 'dry-run');
        $result = $service->archiveExpired($limit, $dryRun);

        if ($result['pending'] === 0) {
            $this->info('No expired payload versions.');

            return 0;
        }

        if ($dryRun) {
            $this->info(sprintf('%d payload version(s) due for archive.', $result['pending']));

            return 0;
        }

        $this->info(sprintf(
            'Archived %d payload version(s) -> %s',
            $result['archived'],
            (string) $result['ref'],
        ));

        return 0;
    }
}
