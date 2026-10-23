<?php

declare(strict_types=1);

$tablePrefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
$queueName = getenv('QUEUE_NAME') ?: 'sync';
$retryAfter = (int) (getenv('QUEUE_RETRY_AFTER') ?: 1800);

return [
    /*
     * Default queue connection. Sync jobs are pushed onto the database queue
     * so a worker can pick them up without blocking the dashboard request.
     */
    'default' => getenv('QUEUE_CONNECTION') ?: 'database',

    /*
     * When true, SyncEngine pushes sync jobs onto the queue. Set to false to
     * fall back to spawning `php witals sync:run-job <id>` per request.
     */
    'sync_dispatch' => filter_var(getenv('QUEUE_SYNC_DISPATCH') ?: 'true', FILTER_VALIDATE_BOOLEAN),

    /*
     * Connections are driver-agnostic. `driver` may be a built-in alias
     * (sync, null, database, redis), an alias registered at runtime with
     * QueueManager::extend(), or a class implementing QueueInterface.
     *
     * A connection can also define `factory` (callable) for full control:
     *   'factory' => [App\Queue\SqsDriverFactory::class, 'create'],
     */
    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => 'presto',
            'table' => $tablePrefix . 'jobs',
            'queue' => $queueName,
            'retry_after' => $retryAfter,
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'queue' => $queueName,
            'retry_after' => $retryAfter,
            'block_for' => 5,
            // Optional: an existing client, a callable factory, or a client
            // class. When omitted, ext-redis or predis/predis is auto-detected.
            'client' => null,
            'host' => getenv('REDIS_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('REDIS_PORT') ?: 6379),
            'password' => getenv('REDIS_PASSWORD') ?: null,
            'database' => getenv('REDIS_DB') !== false ? (int) getenv('REDIS_DB') : 0,
            'timeout' => (float) (getenv('REDIS_TIMEOUT') ?: 1.0),
            'persistent' => filter_var(getenv('REDIS_PERSISTENT') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
     * Failed jobs use the same driver registry. `driver` can be an alias
     * (database, null), a class, or a connection-level `factory`.
     */
    'failed' => [
        'driver' => getenv('QUEUE_FAILED_DRIVER') ?: 'database',
        'connection' => getenv('QUEUE_DB_CONNECTION') ?: 'presto',
        'table' => $tablePrefix . 'failed_jobs',
    ],
];
