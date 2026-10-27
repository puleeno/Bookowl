<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Core\SyncCore\Domain\Enums\SyncDirection;
use PrestoWorld\Core\SyncCore\Domain\Enums\SyncStatus;
use PrestoWorld\Core\SyncCore\Domain\Enums\SyncTrigger;

class SyncJobRepositoryScopeTest extends ScopeDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->migrate();
    }

    public function test_create_persists_the_scope_and_defaults_to_global(): void
    {
        $repo = $this->jobs();

        $globalId = $repo->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL);
        $accountId = $repo->create(
            'nhanh',
            SyncDirection::INBOUND,
            'products',
            SyncTrigger::MANUAL,
            ['business_id' => 'B1'],
            0,
            SyncScope::account('7'),
        );

        $globalJob = $repo->find($globalId);
        $accountJob = $repo->find($accountId);

        $this->assertTrue($globalJob?->scope()->isGlobal());
        $this->assertSame('global', $globalJob?->scopeType);

        $this->assertTrue($accountJob?->scope()->isAccount());
        $this->assertSame('account', $accountJob?->scopeType);
        $this->assertSame('7', $accountJob?->scopeId);
        $this->assertSame('B1', $accountJob?->options['business_id'] ?? null);

        $toArray = $accountJob?->toArray() ?? [];
        $this->assertSame('account', $toArray['scope_type'] ?? null);
        $this->assertSame('7', $toArray['scope_id'] ?? null);
    }

    public function test_paginate_is_scoped_to_one_slice(): void
    {
        $repo = $this->jobs();
        $repo->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL);
        $repo->create('nhanh', SyncDirection::INBOUND, 'orders', SyncTrigger::MANUAL, [], 0, SyncScope::account('1'));
        $repo->create('nhanh', SyncDirection::INBOUND, 'orders', SyncTrigger::MANUAL, [], 0, SyncScope::account('1'));
        $repo->create('nhanh', SyncDirection::INBOUND, 'orders', SyncTrigger::MANUAL, [], 0, SyncScope::account('2'));

        // Null scope = global only (admin/CLI behaviour unchanged).
        $global = $repo->paginate(['platform' => 'nhanh'], 1, 10);
        $this->assertSame(1, $global['total']);
        $this->assertTrue($global['items'][0]->scope()->isGlobal());

        $user1 = $repo->paginate(['platform' => 'nhanh'], 1, 10, SyncScope::account('1'));
        $this->assertSame(2, $user1['total']);
        foreach ($user1['items'] as $job) {
            $this->assertSame('1', $job->scopeId);
        }

        $user2 = $repo->paginate(['platform' => 'nhanh'], 1, 10, SyncScope::account('2'));
        $this->assertSame(1, $user2['total']);

        // Extra filters combine with the scope.
        $user1Orders = $repo->paginate(['platform' => 'nhanh', 'resource' => 'orders'], 1, 10, SyncScope::account('1'));
        $this->assertSame(2, $user1Orders['total']);
    }

    public function test_has_running_and_stats_respect_scope(): void
    {
        $repo = $this->jobs();

        $globalId = $repo->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL);
        $accountId = $repo->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL, [], 0, SyncScope::account('1'));

        $repo->markRunning($accountId);

        $this->assertTrue($repo->hasRunning('nhanh', 'products', SyncScope::account('1')));
        $this->assertFalse($repo->hasRunning('nhanh', 'products', SyncScope::global()));
        $this->assertFalse($repo->hasRunning('nhanh', 'products')); // null scope = global

        $accountStats = $repo->stats('nhanh', SyncScope::account('1'));
        $this->assertSame(1, $accountStats['total']);
        $this->assertSame(1, $accountStats['running']);

        $globalStats = $repo->stats('nhanh'); // null scope = global
        $this->assertSame(1, $globalStats['total']);
        $this->assertSame(0, $globalStats['running']);

        // Failures are counted per scope too.
        $repo->finish($globalId, SyncStatus::FAILED, 'boom');
        $this->assertSame(1, $repo->stats('nhanh')['failed']);
        $this->assertSame(0, $repo->stats('nhanh', SyncScope::account('1'))['failed']);
    }

    public function test_cancel_marks_only_the_target_job(): void
    {
        $repo = $this->jobs();
        $accountId = $repo->create('nhanh', SyncDirection::INBOUND, 'products', SyncTrigger::MANUAL, [], 0, SyncScope::account('1'));

        $this->assertTrue($repo->cancel($accountId));
        $this->assertSame(SyncStatus::CANCELLED->value, $repo->find($accountId)?->status);
        $this->assertTrue($repo->isCancelled($accountId));
    }

    public function test_find_returns_null_for_unknown_job(): void
    {
        $this->assertNull($this->jobs()->find(999999));
    }
}
