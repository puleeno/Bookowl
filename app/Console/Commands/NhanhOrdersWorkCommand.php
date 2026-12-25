<?php

declare(strict_types=1);

namespace App\Console\Commands;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\NhanhSync\Service\NhanhConnectionService;
use Witals\Framework\Console\Command;

final class NhanhOrdersWorkCommand extends Command
{
    protected string $name = 'nhanh-orders:work';

    protected string $description = 'Daemon: monitor and sync new orders from Nhanh.vn for a Bookowl account';

    protected array $options = [
        '--user=ID' => 'Bookowl account user id (required)',
        '--sleep' => 'Seconds to sleep between polls (default: 30)',
        '--pages' => 'Max pages per sync (default: 5)',
        '--once' => 'Run a single sync pass, then exit',
    ];

    public function handle(array $args): int
    {
        $userId = trim((string) $this->getOption($args, 'user', ''));
        if ($userId === '') {
            $this->error('Missing --user=<id>. Example: php witals nhanh-orders:work --user=1');
            return 1;
        }

        $sleep = max(5, (int) ($this->getOption($args, 'sleep', 30)));
        $pages = max(1, (int) ($this->getOption($args, 'pages', 5)));
        $once = $this->hasOption($args, 'once');

        $scope = SyncScope::account($userId);

        /** @var NhanhConnectionService|null $service */
        $service = $this->app->has(NhanhConnectionService::class)
            ? $this->app->make(NhanhConnectionService::class)
            : null;
        if (!$service instanceof NhanhConnectionService) {
            $this->error('NhanhConnectionService is not bound.');
            return 1;
        }

        $this->info("nhanh-orders daemon — user: {$userId}" . ($once ? ' (single pass)' : ''));

        while (true) {
            try {
                $connection = $service->connection($scope);
                if ($connection === null || $connection->accessToken === '') {
                    $this->error("Account '{$userId}' has no Nhanh.vn connection.");
                } else {
                    $connection = $service->connection($scope);
                    $subsiteId = (string) ($connection?->settings['subsite_id'] ?? '');
                    $storeId = (string) ($connection?->settings['store_id'] ?? '');
                    if ($subsiteId === '' || $storeId === '') {
                        $this->error("Account '{$userId}' missing subsite_id/store_id in Nhanh connection settings.");
                    } else {
                        $stampFile = sys_get_temp_dir() . '/nhanh_orders_last_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $userId) . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $subsiteId) . '.txt';
                        $last = is_file($stampFile) ? (int) trim((string) file_get_contents($stampFile)) : 0;
                        $options = [
                            'max_pages' => $pages,
                            'subsite_id' => $subsiteId,
                            'store_id' => $storeId,
                        ];
                        if ($last > 0) {
                            $options['updated_at_from'] = $last;
                        }
                        $jobs = $service->startSync($scope, ['orders'], $options);
                        $this->info('Queued ' . count($jobs) . ' order sync job(s) for ' . $subsiteId . '.');
                        file_put_contents($stampFile, (string) time());
                    }
                }
            } catch (\Throwable $e) {
                $this->error('sync failed: ' . $e->getMessage());
            }

            if ($once) {
                $this->info('done (--once).');
                return 0;
            }

            sleep($sleep);
        }
    }
}
