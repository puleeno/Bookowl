<?php

declare(strict_types=1);

$tablePrefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';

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

    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => 'presto',
            'table' => $tablePrefix . 'jobs',
            'queue' => 'sync',
            'retry_after' => (int) (getenv('QUEUE_RETRY_AFTER') ?: 1800),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'queue' => 'sync',
            'retry_after' => (int) (getenv('QUEUE_RETRY_AFTER') ?: 1800),
            'block_for' => 5,
        ],
    ],

    'failed' => [
        'driver' => 'database',
        'connection' => 'presto',
        'table' => $tablePrefix . 'failed_jobs',
    ],
];
