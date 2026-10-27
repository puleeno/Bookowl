<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

/**
 * Migration smoke tests for the scope system: 002 must add the scope
 * columns, widen the unique keys, and be reversible via down().
 */
class ScopeMigrationTest extends ScopeDatabaseTestCase
{
    public function test_base_schema_keeps_the_old_single_column_unique_keys(): void
    {
        $this->migrateBase();

        $this->assertFalse($this->hasColumn('pw_sync_settings', 'scope_type'));
        $this->assertFalse($this->hasColumn('pw_sync_jobs', 'scope_type'));
        $this->assertFalse($this->hasColumn('pw_sync_mappings', 'scope_type'));

        // platform alone is unique before scoping exists.
        $this->insertSettings('nhanh', 'global', '');
        $this->expectException(\Throwable::class);
        $this->insertSettings('nhanh', 'account', '1');
    }

    public function test_scope_migration_adds_columns_and_widens_unique_keys(): void
    {
        $this->migrate();

        foreach (['pw_sync_settings', 'pw_sync_jobs', 'pw_sync_mappings'] as $table) {
            $this->assertTrue($this->hasColumn($table, 'scope_type'), "{$table}.scope_type");
            $this->assertTrue($this->hasColumn($table, 'scope_id'), "{$table}.scope_id");
        }

        // sync_records stays unscoped on purpose.
        $this->assertFalse($this->hasColumn('pw_sync_records', 'scope_type'));

        // Same platform, different scopes => two rows allowed.
        $this->insertSettings('nhanh', 'global', '');
        $this->insertSettings('nhanh', 'account', '1');
        $this->insertSettings('nhanh', 'account', '2');
        $this->assertSame(3, (int) $this->db->table('pw_sync_settings')->count());
    }

    public function test_duplicate_platform_within_the_same_scope_is_rejected(): void
    {
        $this->migrate();

        $this->insertSettings('nhanh', 'account', '1');

        $this->expectException(\Throwable::class);
        $this->insertSettings('nhanh', 'account', '1');
    }

    public function test_down_restores_the_original_unique_key(): void
    {
        $this->migrate();

        $root = dirname(__DIR__, 3);
        $migration = require $root . '/framework/presto/SyncCore/migrations/002_sync_scope.php';
        $migration->down($this->db, self::PREFIX);

        foreach (['pw_sync_settings', 'pw_sync_jobs', 'pw_sync_mappings'] as $table) {
            $this->assertFalse($this->hasColumn($table, 'scope_type'), "{$table}.scope_type dropped");
        }

        // platform is unique again after rolling back.
        $this->insertSettings('nhanh', 'global', '');
        $this->expectException(\Throwable::class);
        $this->insertSettings('nhanh', 'account', '1');
    }

    public function test_nhanh_connections_table_declares_a_unique_scope(): void
    {
        $root = dirname(__DIR__, 3);
        $migration = require $root . '/modules/NhanhDataConnector/migrations/001_nhanh_connections.php';
        $migration->up($this->db, self::PREFIX);

        $this->assertTrue($this->hasColumn('pw_nhanh_connections', 'scope_type'));
        $this->assertTrue($this->hasColumn('pw_nhanh_connections', 'scope_id'));

        $this->insertConnection('account', '1');
        $this->expectException(\Throwable::class);
        $this->insertConnection('account', '1');
    }

    private function hasColumn(string $table, string $column): bool
    {
        return $this->db->table($table)->getSchema()->hasColumn($column);
    }

    private function insertSettings(string $platform, string $scopeType, string $scopeId): void
    {
        $values = [
            'platform' => $platform,
            'inbound_enabled' => 1,
            'outbound_enabled' => 0,
            'settings' => null,
            'created_at' => time(),
            'updated_at' => time(),
        ];

        // Only include scope columns while they still exist (down() drops them).
        if ($this->hasColumn('pw_sync_settings', 'scope_type')) {
            $values['scope_type'] = $scopeType;
            $values['scope_id'] = $scopeId;
        }

        $this->db->insert('pw_sync_settings')->values($values)->run();
    }

    private function insertConnection(string $scopeType, string $scopeId): void
    {
        $this->db->insert('pw_nhanh_connections')->values([
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'business_id' => 'B1',
            'app_id' => 'A1',
            'access_token' => 'T1',
            'status' => 'active',
            'created_at' => time(),
            'updated_at' => time(),
        ])->run();
    }
}
