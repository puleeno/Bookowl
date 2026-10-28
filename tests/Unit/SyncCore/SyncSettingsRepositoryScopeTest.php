<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncSettings;

class SyncSettingsRepositoryScopeTest extends ScopeDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->migrate();
    }

    public function test_missing_row_returns_defaults(): void
    {
        $settings = $this->settings()->get('nhanh', [
            'inbound_enabled' => true,
            'outbound_enabled' => false,
            'settings' => ['credentials' => ['app_id' => '']],
        ]);

        $this->assertTrue($settings->inboundEnabled);
        $this->assertFalse($settings->outboundEnabled);
        $this->assertSame('', $settings->credential('app_id'));
    }

    public function test_null_scope_reads_and_writes_the_global_row(): void
    {
        $repo = $this->settings();

        $repo->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: true,
            outboundEnabled: true,
            data: ['credentials' => ['app_id' => 'GLOBAL']],
        )); // null scope = global

        $global = $repo->get('nhanh');
        $this->assertSame('GLOBAL', $global->credential('app_id'));
        $this->assertTrue($global->outboundEnabled);

        // Explicit global() matches the implicit null scope.
        $explicit = $repo->get('nhanh', [], SyncScope::global());
        $this->assertSame('GLOBAL', $explicit->credential('app_id'));
    }

    public function test_each_scope_gets_its_own_isolated_row(): void
    {
        $repo = $this->settings();

        $repo->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: true,
            outboundEnabled: false,
            data: ['credentials' => ['app_id' => 'GLOBAL']],
        ));

        $repo->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: false,
            outboundEnabled: true,
            data: ['credentials' => ['app_id' => 'USER_1']],
        ), SyncScope::account('1'));

        $repo->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: true,
            outboundEnabled: false,
            data: ['credentials' => ['app_id' => 'USER_2']],
        ), SyncScope::account('2'));

        $global = $repo->get('nhanh');
        $user1 = $repo->get('nhanh', [], SyncScope::account('1'));
        $user2 = $repo->get('nhanh', [], SyncScope::account('2'));

        $this->assertSame('GLOBAL', $global->credential('app_id'));
        $this->assertTrue($global->inboundEnabled);

        $this->assertSame('USER_1', $user1->credential('app_id'));
        $this->assertFalse($user1->inboundEnabled);
        $this->assertTrue($user1->outboundEnabled);

        $this->assertSame('USER_2', $user2->credential('app_id'));

        // Saving one scope never touches the others.
        $repo->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: true,
            outboundEnabled: false,
            data: ['credentials' => ['app_id' => 'USER_1_EDITED']],
        ), SyncScope::account('1'));

        $this->assertSame('USER_1_EDITED', $repo->get('nhanh', [], SyncScope::account('1'))->credential('app_id'));
        $this->assertSame('GLOBAL', $repo->get('nhanh')->credential('app_id'));
        $this->assertSame('USER_2', $repo->get('nhanh', [], SyncScope::account('2'))->credential('app_id'));

        // Exactly one row per (platform, scope) — save() upserts.
        $this->assertSame(3, (int) $this->db->table('pw_sync_settings')->count());
    }

    public function test_defaults_merge_under_stored_settings(): void
    {
        $repo = $this->settings();

        $repo->save(new SyncSettings(
            platform: 'nhanh',
            inboundEnabled: true,
            outboundEnabled: false,
            data: ['options' => ['page_size' => 50]],
        ), SyncScope::account('1'));

        $settings = $repo->get('nhanh', [
            'settings' => ['options' => ['page_size' => 100, 'max_pages' => 20]],
        ], SyncScope::account('1'));

        // Stored value wins, missing keys come from the defaults.
        $this->assertSame(50, $settings->option('page_size'));
        $this->assertSame(20, $settings->option('max_pages'));
    }
}
