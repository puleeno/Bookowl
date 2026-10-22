<?php

declare(strict_types=1);

namespace App\Providers;

use Witals\Framework\Queue\QueueManager;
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
        $this->app->singleton(QueueManager::class, function ($app) {
            $config = (array) $app->config('queue', $this->getDefaultConfig());

            $manager = new QueueManager($config);

            if ($app->has(\Psr\Log\LoggerInterface::class)) {
                $manager->setLogger($app->make(\Psr\Log\LoggerInterface::class));
            }

            $manager->setFailedJobProvider($this->resolveFailedJobProvider($config));

            return $manager;
        });

        $this->app->alias(QueueManager::class, 'queue');
    }
}
