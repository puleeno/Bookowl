<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncSettings;
use PrestoWorld\Core\SyncCore\Domain\Enums\SyncDirection;
use PrestoWorld\Core\SyncCore\Domain\Enums\SyncTrigger;
use PrestoWorld\Core\SyncCore\Engine\SyncEngine;
use Tests\Unit\SyncCore\Fakes\FakeConnector;
use Tests\Unit\SyncCore\Fakes\FakeRegistry;
use Witals\Framework\Application;

/**
 * The engine is the single place where a scope enters a sync run:
 *  - enqueue() stamps scope columns on the job + injects options['scope'],
 *  - run() rehydrates the scope and passes scoped settings to the connector.
 */
class SyncEngineScopeTest extends ScopeDatabaseTestCase
{
    private FakeRegistry $registry;

    private FakeConnector $connector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrate();

        $this->connector = new FakeConnector();
        $this->registry = new FakeRegistry();
        $this->registry->register($this->connector);
    }

    public function test_enqueue_account_scope_stamps_job_and_injects_scope_option(): void
    {
        $engine = $this->engine();

        $job = $engine->enqueue(
            'nhanh',
            SyncDirection::INBOUND,
            'products',
            SyncTrigger::MANUAL,
            ['business_id' => 'BIZ_ACC'],
            SyncScope::account('5'),
        );

        $stored = $this->jobs()->find($job->id);
        $this->assertSame('account', $stored?->scopeType);
        $this->assertSame('5', $stored?->scopeId);
        $this->assertSame(['type' => 'account', 'id' => '5'], $stored?->options['scope'] ?? null);
        $this->assertSame('BIZ_ACC', $stored?->options['business_id'] ?? null);
    }

    public function test_enqueue_global_scope_leaves_no_scope_option(): void
    {
        $engine = $this->engine();

        $job = $engine->enqueue('nhanh', SyncDirection::INBOUND, 'products');

        $stored = $this->jobs()->find($job->id);
        $this->assertSame('global', $stored?->scopeType);
        $this->assertArrayNotHasKey('scope', $stored?->options ?? []);
    }

    public function test_enqueue_rejects_unknown_platform_and_resource(): void
    {
        $engine = $this->engine();

        $this->expectException(\InvalidArgumentException::class);
        $engine->enqueue('unknown-platform', SyncDirection::INBOUND, 'products');
    }

    public function test_enqueue_honours_scoped_inbound_flag(): void
    {
        // The account turned inbound sync off in its own settings row.
        $this->settings()->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: false,
            outboundEnabled: false,
            data: [],
        ), SyncScope::account('5'));

        $engine = $this->engine();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Inbound sync is disabled');
        $engine->enqueue('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL, [], SyncScope::account('5'));
    }

    public function test_run_passes_rehydrated_scope_and_scoped_settings_to_the_connector(): void
    {
        // Scoped credentials live in the account's own settings row.
        $this->settings()->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: true,
            outboundEnabled: false,
            data: [
                'credentials' => [
                    'app_id' => 'ACC_APP',
                    'business_id' => 'ACC_BIZ',
                    'access_token' => 'ACC_TOKEN',
                ],
            ],
        ), SyncScope::account('5'));

        $engine = $this->engine();

        $job = $engine->enqueue(
            'nhanh',
            SyncDirection::INBOUND,
            'products',
            SyncTrigger::MANUAL,
            ['business_id' => 'ACC_BIZ'],
            SyncScope::account('5'),
        );

        $this->assertTrue($engine->run($job->id));

        $run = $this->connector->lastRun;
        $this->assertNotNull($run);

        // Scope is rehydrated from the job columns into options.
        $this->assertSame(['type' => 'account', 'id' => '5'], $run['options']['scope'] ?? null);
        $this->assertSame('ACC_BIZ', $run['options']['business_id'] ?? null);

        // Settings come from the account's own row, never the global one.
        $this->assertSame('ACC_APP', $run['settings']->credential('app_id'));
        $this->assertSame('ACC_TOKEN', $run['settings']->credential('access_token'));

        $finished = $this->jobs()->find($job->id);
        $this->assertSame('completed', $finished?->status);
    }

    public function test_run_uses_scoped_settings_fallback_for_business_id(): void
    {
        // No business_id pinned in options: it comes from scoped settings.
        $this->settings()->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: true,
            outboundEnabled: false,
            data: ['credentials' => ['business_id' => 'FROM_SETTINGS']],
        ), SyncScope::account('8'));

        $engine = $this->engine();
        $job = $engine->enqueue(
            'nhanh',
            SyncDirection::INBOUND,
            'products',
            SyncTrigger::MANUAL,
            [],
            SyncScope::account('8'),
        );

        $engine->run($job->id);

        // The business id fallback feeds the observer's mapping partition.
        $observer = $this->connector->lastObserver;
        $this->assertNotNull($observer);
        $this->assertSame('FROM_SETTINGS', $this->readProperty($observer, 'businessId'));
        $this->assertEquals(SyncScope::account('8'), $this->readProperty($observer, 'scope'));
        $this->assertSame(['type' => 'account', 'id' => '8'], $this->connector->lastRun['options']['scope'] ?? null);
    }

    public function test_run_fails_cleanly_when_connector_is_missing(): void
    {
        $engine = $this->engine(new FakeRegistry()); // no connector registered
        $id = $this->jobs()->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL);

        $this->assertFalse($engine->run($id));
        $this->assertSame('failed', $this->jobs()->find($id)?->status);
    }

    public function test_run_skips_jobs_that_are_not_queued(): void
    {
        $engine = $this->engine();
        $id = $this->jobs()->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL);
        $this->jobs()->markRunning($id);

        $this->assertFalse($engine->run($id));
        $this->assertNull($this->connector->lastRun);
    }

    /**
     * Read a private property of the observer (businessId / scope travel
     * through JobObserver's constructor as private state).
     */
    private function readProperty(object $object, string $name): mixed
    {
        $property = new \ReflectionProperty($object, $name);
        $property->setAccessible(true);

        return $property->getValue($object);
    }

    private function engine(?FakeRegistry $registry = null): SyncEngine
    {        $app = new class extends Application {
            public function __construct()
            {
            }

            public function config(string $key, mixed $default = null): mixed
            {
                return $default;
            }
        };

        return new SyncEngine(
            $app,
            $registry ?? $this->registry,
            $this->settings(),
            $this->jobs(),
            $this->records(),
            $this->mappings(),
        );
    }
}
