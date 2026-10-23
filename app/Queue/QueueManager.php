<?php

declare(strict_types=1);

namespace App\Queue;

use Witals\Framework\Queue\QueueManager as BaseQueueManager;

/**
 * Uses the Bookowl-compatible database driver. Witals' bundled driver calls
 * Cycle\Database\Database::withTable(), which no longer exists in cycle/database
 * 2.x (only table()/hasTable() remain).
 */
class QueueManager extends BaseQueueManager
{
    protected function createDatabaseDriver(array $config): DatabaseQueue
    {
        return new DatabaseQueue(
            connection: $config['connection'] ?? 'presto',
            table: $config['table'] ?? 'pw_jobs',
            queue: $config['queue'] ?? 'default',
            retryAfter: $config['retry_after'] ?? 90,
            afterCommit: $config['after_commit'] ?? false,
        );
    }
}
