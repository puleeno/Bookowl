<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeInterface;
use DateInterval;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Witals\Framework\Queue\Contracts\FailedJobProviderInterface;
use Witals\Framework\Queue\Contracts\JobInterface;
use Witals\Framework\Queue\Contracts\QueueInterface;
use Witals\Framework\Queue\QueueManager;

class QueueManagerTest extends TestCase
{
    public function test_builtin_and_extended_drivers_are_resolved_through_registry(): void
    {
        $manager = new QueueManager([
            'default' => 'custom',
            'connections' => [
                'sync' => ['driver' => 'sync'],
                'custom' => ['driver' => 'custom', 'queue' => 'custom-queue'],
            ],
        ]);

        $this->assertInstanceOf(QueueInterface::class, $manager->connection('sync'));

        $manager->extend('custom', fn (array $config) => new FakeQueue($config['queue']));

        $this->assertSame('custom-queue', $manager->connection()->getConnectionName());
        $this->assertSame('custom-queue', $manager->getQueueName('custom'));
    }

    public function test_extend_can_replace_a_builtin_driver(): void
    {
        $manager = new QueueManager([
            'default' => 'database',
            'connections' => [
                'database' => ['driver' => 'database', 'queue' => 'sync'],
            ],
        ]);

        $manager->extend('database', fn () => new FakeQueue('replaced'));

        $this->assertSame('replaced', $manager->connection()->getConnectionName());
    }

    public function test_driver_class_can_be_used_without_registration(): void
    {
        $manager = new QueueManager([
            'default' => 'array',
            'connections' => [
                'array' => ['driver' => FakeArrayQueue::class, 'queue' => 'config-queue'],
                'static' => ['driver' => FakeStaticQueue::class, 'queue' => 'config-queue'],
            ],
        ]);

        $this->assertSame('config-queue', $manager->connection('array')->getConnectionName());
        $this->assertSame('static-config-queue', $manager->connection('static')->getConnectionName());
    }

    public function test_connection_factory_and_failed_provider_registry(): void
    {
        $manager = new QueueManager([
            'default' => 'factory',
            'connections' => [
                'factory' => [
                    'driver' => 'ignored',
                    'factory' => fn () => new FakeQueue('factory-queue'),
                ],
            ],
            'failed' => ['driver' => 'fake'],
        ]);

        $manager->extendFailedJobProvider('fake', fn () => new FakeFailedJobProvider());

        $this->assertSame('factory-queue', $manager->connection()->getConnectionName());
        $this->assertInstanceOf(
            FakeFailedJobProvider::class,
            $manager->createFailedJobProvider(['driver' => 'fake'])
        );
        $this->assertNull($manager->createFailedJobProvider(['driver' => 'null']));
    }

    public function test_unknown_driver_throws_a_clear_exception(): void
    {
        $manager = new QueueManager([
            'default' => 'unknown',
            'connections' => ['unknown' => ['driver' => 'unknown']],
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Register it with QueueManager::extend()');

        $manager->connection();
    }
}

class FakeQueue implements QueueInterface
{
    public function __construct(protected string $name = 'fake')
    {
    }

    public function push(object $job, ?string $queue = null): string
    {
        return '1';
    }

    public function pushRaw(string $payload, ?string $queue = null): string
    {
        return '1';
    }

    public function later(DateTimeInterface|DateInterval|int $delay, object $job, ?string $queue = null): string
    {
        return '1';
    }

    public function pop(?string $queue = null): ?JobInterface
    {
        return null;
    }

    public function bulk(array $jobs, ?string $queue = null): array
    {
        return [];
    }

    public function getConnectionName(): string
    {
        return $this->name;
    }

    public function setConnectionName(string $name): void
    {
        $this->name = $name;
    }
}

class FakeArrayQueue extends FakeQueue
{
    public function __construct(array $config = [])
    {
        parent::__construct($config['queue'] ?? 'array');
    }
}

class FakeStaticQueue extends FakeQueue
{
    public static function fromConfig(array $config, QueueManager $manager): self
    {
        return new self('static-' . ($config['queue'] ?? 'static'));
    }
}

class FakeFailedJobProvider implements FailedJobProviderInterface
{
    public function log(string $connection, string $queue, string $payload, \Throwable $exception): string
    {
        return '1';
    }

    public function all(): array
    {
        return [];
    }

    public function find(string $id): ?array
    {
        return null;
    }

    public function forget(string $id): bool
    {
        return true;
    }

    public function flush(): int
    {
        return 0;
    }
}
