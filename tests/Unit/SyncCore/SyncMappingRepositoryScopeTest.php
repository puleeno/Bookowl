<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;

class SyncMappingRepositoryScopeTest extends ScopeDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->migrate();
    }

    public function test_external_id_namespace_is_isolated_per_scope(): void
    {
        $repo = $this->mappings();

        $repo->upsert('nhanh', 'products', 'EXT1', 'local-1', 'BIZ1', [], SyncScope::account('1'));
        $repo->upsert('nhanh', 'products', 'EXT1', 'local-2', 'BIZ2', [], SyncScope::account('2'));
        $repo->upsert('nhanh', 'products', 'EXT1', 'local-g', 'BIZG', []); // global

        $user1 = $repo->find('nhanh', 'products', 'EXT1', SyncScope::account('1'));
        $user2 = $repo->find('nhanh', 'products', 'EXT1', SyncScope::account('2'));
        $global = $repo->find('nhanh', 'products', 'EXT1'); // null = global

        $this->assertSame('local-1', $user1['local_id'] ?? null);
        $this->assertSame('local-2', $user2['local_id'] ?? null);
        $this->assertSame('local-g', $global['local_id'] ?? null);

        // The same external id in another scope is invisible.
        $this->assertNull($repo->find('nhanh', 'products', 'EXT1', SyncScope::account('3')));
    }

    public function test_upsert_updates_within_the_same_scope_only(): void
    {
        $repo = $this->mappings();

        $repo->upsert('nhanh', 'products', 'EXT1', 'v1', 'BIZ1', ['a' => 1], SyncScope::account('1'));
        $repo->upsert('nhanh', 'products', 'EXT1', 'v2', 'BIZ1', ['a' => 2], SyncScope::account('1'));

        $found = $repo->find('nhanh', 'products', 'EXT1', SyncScope::account('1'));
        $this->assertSame('v2', $found['local_id'] ?? null);
        $this->assertSame(2, $found['meta']['a'] ?? null);

        // Upsert is an update, not an insert.
        $this->assertSame(1, (int) $this->db->table('pw_sync_mappings')->count());
    }

    public function test_upsert_ignores_empty_identifiers(): void
    {
        $repo = $this->mappings();
        $repo->upsert('nhanh', 'products', '', 'local', 'BIZ', [], SyncScope::account('1'));
        $repo->upsert('nhanh', 'products', 'EXT', '', 'BIZ', [], SyncScope::account('1'));

        $this->assertSame(0, (int) $this->db->table('pw_sync_mappings')->count());
    }

    public function test_paginate_returns_only_the_requested_scope(): void
    {
        $repo = $this->mappings();
        $repo->upsert('nhanh', 'products', 'E1', 'l1', 'B1', [], SyncScope::account('1'));
        $repo->upsert('nhanh', 'products', 'E2', 'l2', 'B2', [], SyncScope::account('2'));
        $repo->upsert('nhanh', 'products', 'E3', 'l3', 'B3', []);

        $user1 = $repo->paginate(['platform' => 'nhanh'], 1, 10, SyncScope::account('1'));
        $this->assertSame(1, $user1['total']);
        $this->assertSame('E1', $user1['items'][0]['external_id'] ?? null);

        $global = $repo->paginate(['platform' => 'nhanh'], 1, 10); // null = global
        $this->assertSame(1, $global['total']);
        $this->assertSame('E3', $global['items'][0]['external_id'] ?? null);

        $all = $repo->paginate(['platform' => 'nhanh'], 1, 10, SyncScope::account('2'));
        $this->assertSame(1, $all['total']);
    }

    public function test_delete_targets_one_mapping(): void
    {
        $repo = $this->mappings();
        $repo->upsert('nhanh', 'products', 'E1', 'l1', 'B1', [], SyncScope::account('1'));
        $repo->upsert('nhanh', 'products', 'E1', 'l1', 'B1', []);

        $row = $repo->find('nhanh', 'products', 'E1', SyncScope::account('1'));

        $this->assertTrue($repo->delete((int) ($row['id'] ?? 0)));
        $this->assertNull($repo->find('nhanh', 'products', 'E1', SyncScope::account('1')));
        $this->assertNotNull($repo->find('nhanh', 'products', 'E1'));
        $this->assertFalse($repo->delete(999999));
    }
}
