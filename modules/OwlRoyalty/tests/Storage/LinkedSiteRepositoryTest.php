<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Storage;

use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\LinkedSiteRepository;

class LinkedSiteRepositoryTest extends RepositoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'owlroyalty_linked_sites', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('royalty_external_id', 128);
            $table->string('bookpress_subsite_id', 128);
            $table->string('bookpress_store_id', 128);
            $table->string('role', 32)->defaultValue('partner');
            $table->string('status', 32)->defaultValue('pending');
            $table->string('invited_by', 128)->nullable();
            $table->bigInteger('invited_at')->defaultValue(0);
            $table->bigInteger('accepted_at')->nullable();
            $table->text('config');
            $table->text('payload');
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at');
            $table->index(['business_id', 'royalty_external_id', 'bookpress_subsite_id']);
            $table->index(['business_id', 'bookpress_subsite_id']);
            $table->index(['business_id', 'bookpress_store_id']);
            $table->index(['business_id', 'royalty_external_id', 'status']);
        });
    }

    private function repo(): LinkedSiteRepository
    {
        return new LinkedSiteRepository($this->db, self::PREFIX);
    }

    public function test_save_and_find(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'royalty_external_id' => 'royalty_001',
            'bookpress_subsite_id' => 'subsite_001',
            'bookpress_store_id' => 'store_001',
            'role' => 'partner',
            'status' => 'active',
            'invited_by' => 'user_001',
            'invited_at' => time(),
            'accepted_at' => time(),
        ]);

        $found = $repo->findById('biz1', '1');

        $this->assertSame(1, $found['id']);
        $this->assertSame('royalty_001', $found['royalty_external_id']);
        $this->assertSame('subsite_001', $found['bookpress_subsite_id']);
        $this->assertSame('store_001', $found['bookpress_store_id']);
        $this->assertSame('partner', $found['role']);
        $this->assertSame('active', $found['status']);
    }

    public function test_find_by_royalty_and_subsite(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'royalty_external_id' => 'royalty_001',
            'bookpress_subsite_id' => 'subsite_001',
            'bookpress_store_id' => 'store_001',
        ]);

        $found = $repo->findByRoyaltyAndSubsite('biz1', 'royalty_001', 'subsite_001');
        $this->assertNotNull($found);
        $this->assertSame('subsite_001', $found['bookpress_subsite_id']);

        // Different subsite
        $notFound = $repo->findByRoyaltyAndSubsite('biz1', 'royalty_001', 'other_subsite');
        $this->assertNull($notFound);
    }

    public function test_find_by_royalty(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub1', 'bookpress_store_id' => 'store1']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub2', 'bookpress_store_id' => 'store2']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_002', 'bookpress_subsite_id' => 'sub1', 'bookpress_store_id' => 'store3']);

        $royalty1 = $repo->findByRoyalty('biz1', 'royalty_001');
        $this->assertCount(2, $royalty1);
    }

    public function test_find_by_subsite(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'subsite_001', 'bookpress_store_id' => 'store_001']);

        $found = $repo->findBySubsite('biz1', 'subsite_001');
        $this->assertNotNull($found);
        $this->assertSame('subsite_001', $found['bookpress_subsite_id']);
    }

    public function test_find_by_store(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub1', 'bookpress_store_id' => 'store_001']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_002', 'bookpress_subsite_id' => 'sub2', 'bookpress_store_id' => 'store_001']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub3', 'bookpress_store_id' => 'store_002']);

        $store1 = $repo->findByStore('biz1', 'store_001');
        $this->assertCount(2, $store1);
    }

    public function test_get_active_linked_sites(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub1', 'bookpress_store_id' => 'store1', 'status' => 'active']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub2', 'bookpress_store_id' => 'store2', 'status' => 'pending']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub3', 'bookpress_store_id' => 'store3', 'status' => 'active']);

        $active = $repo->getActiveLinkedSites('biz1', 'royalty_001');

        $this->assertCount(2, $active);
        foreach ($active as $site) {
            $this->assertSame('active', $site['status']);
        }
    }

    public function test_update_status(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'royalty_external_id' => 'royalty_001',
            'bookpress_subsite_id' => 'sub1',
            'bookpress_store_id' => 'store1',
            'status' => 'pending',
        ]);

        $result = $repo->updateStatus('biz1', '1', 'active');
        $this->assertTrue($result);

        $found = $repo->findById('biz1', '1');
        $this->assertSame('active', $found['status']);
        $this->assertNotNull($found['accepted_at']);
    }

    public function test_search_with_filters(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub1', 'bookpress_store_id' => 'store1', 'status' => 'active', 'role' => 'partner']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub2', 'bookpress_store_id' => 'store2', 'status' => 'pending', 'role' => 'partner']);
        $repo->save('biz1', ['royalty_external_id' => 'royalty_002', 'bookpress_subsite_id' => 'sub3', 'bookpress_store_id' => 'store3', 'status' => 'active', 'role' => 'owner']);

        // Filter by royalty
        $found = $repo->search('biz1', ['royalty_external_id' => 'royalty_001'], 0, 100);
        $this->assertSame(2, $found['total']);

        // Filter by subsite
        $found = $repo->search('biz1', ['bookpress_subsite_id' => 'sub2'], 0, 100);
        $this->assertSame(1, $found['total']);

        // Filter by store
        $found = $repo->search('biz1', ['bookpress_store_id' => 'store3'], 0, 100);
        $this->assertSame(1, $found['total']);

        // Filter by status
        $found = $repo->search('biz1', ['status' => 'pending'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('pending', $found['items'][0]['status']);

        // Filter by role
        $found = $repo->search('biz1', ['role' => 'owner'], 0, 100);
        $this->assertSame(1, $found['total']);
    }

    public function test_delete(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['royalty_external_id' => 'royalty_001', 'bookpress_subsite_id' => 'sub1', 'bookpress_store_id' => 'store1']);

        $result = $repo->delete('biz1', '1');
        $this->assertTrue($result);
        $this->assertNull($repo->findById('biz1', '1'));
    }
}