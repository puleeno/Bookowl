<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Jobs;

use PrestoWorld\Core\SyncCore\Engine\SyncEngine;
use Witals\Framework\Queue\Job;

/**
 * Queue transport for one sync job. Only the sync_jobs id is serialized so
 * the worker can resolve repositories and connectors from the container in
 * its own process.
 */
final class RunSyncJob extends Job
{
    public ?string $queue = 'sync';

    public ?int $maxTries = 1;

    public ?int $timeout = 0;

    // Must stay public: private/protected properties serialize with NUL
    // bytes, which PostgreSQL text (bow_jobs.payload) truncates at the first
    // NUL and leaves an unserializable job payload stuck in the queue.
    public function __construct(
        public int $syncJobId,
    ) {
    }

    public function handle(): void
    {
        $engine = app(SyncEngine::class);
        if (!$engine instanceof SyncEngine) {
            throw new \RuntimeException('SyncEngine is not bound in the container.');
        }

        $engine->run($this->syncJobId);
    }

    public function displayName(): string
    {
        return 'sync:job:' . $this->syncJobId;
    }

    /**
     * PostgreSQL text (bow_jobs.payload) cannot store NUL bytes; PHP's default
     * serialization of inherited protected properties inserts "\0*\0" and
     * truncates the payload, leaving a stuck unusable job. Serialize only the
     * scalar fields the worker needs.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [
            'syncJobId' => $this->syncJobId,
            'queue' => $this->queue,
            'maxTries' => $this->maxTries,
            'timeout' => $this->timeout,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
        $this->syncJobId = (int) $data['syncJobId'];
        $this->queue = $data['queue'] ?? 'sync';
        $this->maxTries = $data['maxTries'] ?? 1;
        $this->timeout = $data['timeout'] ?? 0;
        $this->jobId = null;
    }
}
