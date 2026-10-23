<?php

declare(strict_types=1);

namespace App\Providers;

use App\Queue\DatabaseFailedJobProvider;
use App\Queue\QueueManager;
use Witals\Framework\Queue\QueueManager as BaseQueueManager;
use Witals\Framework\Queue\QueueServiceProvider as BaseQueueServiceProvider;

/**
 * Bookowl's config repository is not ArrayAccess, so the framework provider
 * cannot read `$config['queue']` directly. This subclass builds the queue
 * manager from `$app->config('queue')` instead and keeps the stock commands.
 */
class QueueServiceProvider extends BaseQueueServiceProvider
{
    public function register(): void
    {
        $factory = function ($app) {
            $config = (array) $app->config('queue', $this->getDefaultConfig());

            $manager = new QueueManager($config);
            $manager->setContainer($app);

            // Bookowl's database driver patches cycle/database 2.x API
            // compatibility, so replace the framework's built-in provider.
            $manager->extendFailedJobProvider('database', static fn (array $failedConfig) => new DatabaseFailedJobProvider(
                connection: $failedConfig['connection'] ?? 'presto',
                table: $failedConfig['table'] ?? 'failed_jobs',
            ));

            if ($app->has(\Psr\Log\LoggerInterface::class)) {
                $manager->setLogger($app->make(\Psr\Log\LoggerInterface::class));
            }

            $manager->setFailedJobProvider(
                $manager->createFailedJobProvider($config['failed'] ?? null)
            );

            return $manager;
        };

        $this->app->singleton(BaseQueueManager::class, $factory);
        $this->app->singleton(QueueManager::class, fn ($app) => $app->make(BaseQueueManager::class));
        $this->app->alias(BaseQueueManager::class, 'queue');
    }

}
