<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\BookTokensJob;
use App\Services\BookTokenService;
use App\Queue\QueueManager;
use Throwable;
use Witals\Framework\Console\Command;

/**
 * Token daemon: creates ownership tokens for successful orders via queue.
 *
 *   php witals book-tokens:work            # run as a daemon (poll loop)
 *   php witals book-tokens:work --once     # single scan + process pass
 *
 * Each pass:
 *   1. scans bow_orders for successfully purchased orders (confirmed →
 *      delivered) that have not been enqueued yet and claims them;
 *   2. pushes one BookTokensJob per order onto the `book-tokens` queue;
 *   3. drains the queue — the job mints a token per purchased book and
 *      transfers existing tokens to the buyer (owner_user_id).
 *
 * The stock `php witals queue:work --queue=book-tokens` can also consume
 * the queue; this command just adds the producer scan so a single process
 * runs the whole pipeline.
 */
final class BookTokensWorkCommand extends Command
{
    protected string $name = 'book-tokens:work';

    protected string $description = 'Daemon: enqueue token jobs for successful orders and process the book-tokens queue';

    protected array $options = [
        '--once' => 'Run a single scan + process pass, then exit',
        '--sleep' => 'Seconds to sleep between idle polls (default: 3)',
        '--limit' => 'Max orders claimed per scan (default: 50)',
    ];

    public function handle(array $args): int
    {
        $options = $this->parseOptions($args);
        $once = isset($options['once']);
        $sleep = max(1, (int) ($options['sleep'] ?? 3));
        $limit = max(1, (int) ($options['limit'] ?? 50));

        $tokens = $this->app->make(BookTokenService::class);
        if (!$tokens instanceof BookTokenService) {
            $this->error('BookTokenService is not bound.');

            return 1;
        }

        $manager = $this->app->make(QueueManager::class);
        if (!$manager instanceof QueueManager) {
            $this->error('QueueManager is not bound.');

            return 1;
        }

        $connection = $manager->getConnectionName();
        $queue = 'book-tokens';
        $worker = $manager->getWorker();

        $this->info("book-tokens daemon — connection: {$connection}, queue: {$queue}" . ($once ? ' (single pass)' : ''));

        while (true) {
            $enqueued = 0;
            foreach ($tokens->claimPending($limit) as $orderId) {
                try {
                    $manager->connection($connection)->push(new BookTokensJob($orderId), $queue);
                    $enqueued++;
                } catch (Throwable $e) {
                    // Give the claim back so the next pass retries it.
                    $tokens->unclaim($orderId);
                    $this->error("enqueue failed for order #{$orderId}: {$e->getMessage()}");
                }
            }
            if ($enqueued > 0) {
                $this->info("enqueued {$enqueued} order job(s)");
            }

            $processed = 0;
            while (($job = $manager->connection($connection)->pop($queue)) !== null) {
                // max_tries=3: failed jobs land in bow_failed_jobs, their
                // claim is re-enqueued by the stale-claim sweep later.
                $worker->runJob($job, $connection, ['max_tries' => 3]);
                $processed++;
            }
            if ($processed > 0) {
                $this->info("processed {$processed} job(s)");
            }

            if ($once) {
                $this->info('done (--once).');

                return 0;
            }

            sleep($sleep);
        }
    }
}
