<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Core\SyncCore\Domain\Enums\ScopeType;

class SyncScopeTest extends TestCase
{
    public function test_global_is_the_default_scope(): void
    {
        $scope = SyncScope::global();

        $this->assertTrue($scope->isGlobal());
        $this->assertFalse($scope->isAccount());
        $this->assertSame(ScopeType::GLOBAL, $scope->type);
        $this->assertSame('', $scope->id);
    }

    public function test_account_carries_the_user_id(): void
    {
        $scope = SyncScope::account('42');

        $this->assertTrue($scope->isAccount());
        $this->assertFalse($scope->isGlobal());
        $this->assertSame(ScopeType::ACCOUNT, $scope->type);
        $this->assertSame('42', $scope->id);
    }

    public function test_is_same_compares_type_and_id(): void
    {
        $this->assertTrue(SyncScope::account('1')->isSame(SyncScope::account('1')));
        $this->assertFalse(SyncScope::account('1')->isSame(SyncScope::account('2')));
        $this->assertFalse(SyncScope::account('1')->isSame(SyncScope::global()));
        $this->assertTrue(SyncScope::global()->isSame(SyncScope::global()));
    }

    public function test_round_trip_through_array(): void
    {
        $account = SyncScope::fromArray(SyncScope::account('77')->toArray());
        $this->assertTrue($account->isAccount());
        $this->assertSame('77', $account->id);

        $global = SyncScope::fromArray(SyncScope::global()->toArray());
        $this->assertTrue($global->isGlobal());
    }

    public function test_from_array_falls_back_to_global_for_junk(): void
    {
        $this->assertTrue(SyncScope::fromArray(null)->isGlobal());
        $this->assertTrue(SyncScope::fromArray([])->isGlobal());
        // account type without an id is not a usable scope.
        $this->assertTrue(SyncScope::fromArray(['type' => 'account', 'id' => ''])->isGlobal());
        $this->assertTrue(SyncScope::fromArray(['type' => 'bogus', 'id' => '1'])->isGlobal());
    }

    public function test_from_options_reads_the_injected_scope(): void
    {
        $scope = SyncScope::fromOptions(['scope' => ['type' => 'account', 'id' => '9']]);
        $this->assertTrue($scope->isAccount());
        $this->assertSame('9', $scope->id);

        // Queue payloads without a scope (legacy jobs) run globally.
        $this->assertTrue(SyncScope::fromOptions([])->isGlobal());
        $this->assertTrue(SyncScope::fromOptions(['scope' => 'not-an-array'])->isGlobal());
    }
}
