<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Storage;

use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\RoyaltyRepository;

class RoyaltyRepositoryTest extends RepositoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'owlroyalty_royalties', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('external_id', 128);
            $table->string('owner_id', 128);
            $table->string('subsite_id', 128);
            $table->string('slug', 128);
            $table->string('title', 255);
            $table->text('description');
            $table->string('currency_label', 32);
            $table->string('currency_symbol', 32);
            $table->bigInteger('points_per_currency');
            $table->bigInteger('min_redemption_points');
            $table->boolean('is_active')->defaultValue(true);
            $table->text('config');
            $table->text('payload');
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at');
            $table->index(['business_id', 'external_id']);
            $table->index(['business_id', 'slug']);
            $table->index(['business_id', 'owner_id']);
            $table->index(['business_id', 'subsite_id']);
        });
    }

    private function repo(): RoyaltyRepository
    {
        return new RoyaltyRepository($this->db, self::PREFIX);
    }

    public function test_save_and_find(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'external_id' => 'royalty_001',
            'owner_id' => 'user_001',
            'subsite_id' => 'subsite_001',
            'slug' => 'my-loyalty',
            'title' => 'My Loyalty Program',
            'description' => 'Description',
            'currency_label' => 'xu',
            'currency_symbol' => '🪙',
            'points_per_currency' => 1000,
            'min_redemption_points' => 1000,
            'is_active' => true,
        ]);

        $found = $repo->findById('biz1', 'royalty_001');

        $this->assertSame('royalty_001', $found['external_id']);
        $this->assertSame('user_001', $found['owner_id']);
        $this->assertSame('my-loyalty', $found['slug']);
        $this->assertSame('My Loyalty Program', $found['title']);
        $this->assertSame('xu', $found['currency_label']);
        $this->assertSame(1000, $found['points_per_currency']);
        $this->assertSame(1000, $found['min_redemption_points']);
        $this->assertSame(1, $found['is_active']);
        $this->assertIsArray($found['config']);
        $this->assertIsArray($found['payload']);
    }

    public function test_find_by_slug(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'external_id' => 'royalty_001',
            'slug' => 'my-loyalty',
            'title' => 'My Loyalty',
        ]);

        $found = $repo->findBySlug('biz1', 'my-loyalty');

        $this->assertSame('royalty_001', $found['external_id']);
        $this->assertSame('my-loyalty', $found['slug']);
    }

    public function test_find_by_owner_id(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'external_id' => 'royalty_001',
            'owner_id' => 'user_001',
            'title' => 'Loyalty 1',
        ]);
        $repo->save('biz1', [
            'external_id' => 'royalty_002',
            'owner_id' => 'user_002',
            'title' => 'Loyalty 2',
        ]);

        $found = $repo->findByOwnerId('biz1', 'user_001');

        $this->assertSame('royalty_001', $found['external_id']);
    }

    public function test_find_by_subsite_id(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'external_id' => 'royalty_001',
            'subsite_id' => 'subsite_001',
            'title' => 'Loyalty 1',
        ]);

        $found = $repo->findBySubsiteId('biz1', 'subsite_001');

        $this->assertSame('royalty_001', $found['external_id']);
    }

    public function test_search_with_filters(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['external_id' => 'r1', 'slug' => 'loyalty-a', 'title' => 'Loyalty A', 'is_active' => true]);
        $repo->save('biz1', ['external_id' => 'r2', 'slug' => 'loyalty-b', 'title' => 'Loyalty B', 'is_active' => false]);
        $repo->save('biz2', ['external_id' => 'r3', 'slug' => 'loyalty-c', 'title' => 'Loyalty C', 'is_active' => true]);

        // Search by keyword
        $found = $repo->search('biz1', ['keyword' => 'loyalty-a'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('r1', $found['items'][0]['external_id']);

        // Filter by is_active
        $active = $repo->search('biz1', ['is_active' => true], 0, 100);
        $this->assertSame(1, $active['total']);
        $this->assertSame('r1', $active['items'][0]['external_id']);

        // Filter by owner_id
        $owned = $repo->search('biz1', ['owner_id' => 'user_001'], 0, 100);
        $this->assertSame(0, $owned['total']);

        $repo->save('biz1', ['external_id' => 'r4', 'owner_id' => 'user_001', 'title' => 'Owner 1']);
        $owned = $repo->search('biz1', ['owner_id' => 'user_001'], 0, 100);
        $this->assertSame(1, $owned['total']);
    }

    public function test_save_generates_external_id_if_missing(): void
    {
        $repo = $this->repo();
        $saved = $repo->save('biz1', [
            'title' => 'Auto ID Loyalty',
            'slug' => 'auto-id',
        ]);

        $this->assertNotEmpty($saved['external_id']);
        $this->assertStringStartsWith('or_royalty_', $saved['external_id']);
    }

    public function test_update_status(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['external_id' => 'royalty_001', 'title' => 'Test', 'is_active' => true]);

        $result = $repo->updateStatus('biz1', 'royalty_001', false);

        $this->assertTrue($result);
        $found = $repo->findById('biz1', 'royalty_001');
        $this->assertSame(0, $found['is_active']);
    }

    public function test_delete(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['external_id' => 'royalty_001', 'title' => 'Test']);

        $result = $repo->delete('biz1', 'royalty_001');

        $this->assertTrue($result);
        $this->assertNull($repo->findById('biz1', 'royalty_001'));
    }

    public function test_pagination(): void
    {
        $repo = $this->repo();
        foreach (range(1, 5) as $i) {
            $repo->save('biz1', ['external_id' => 'r' . $i, 'title' => 'Loyalty ' . $i]);
        }

        $page1 = $repo->search('biz1', [], 0, 2);
        $this->assertSame(5, $page1['total']);
        $this->assertCount(2, $page1['items']);

        $page2 = $repo->search('biz1', [], 2, 2);
        $this->assertSame(5, $page2['total']);
        $this->assertCount(2, $page2['items']);
    }

    public function test_sort(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', ['external_id' => 'r1', 'title' => 'A Loyalty', 'created_at' => 1000]);
        $repo->save('biz1', ['external_id' => 'r2', 'title' => 'B Loyalty', 'created_at' => 2000]);
        $repo->save('biz1', ['external_id' => 'r3', 'title' => 'C Loyalty', 'created_at' => 3000]);

        $asc = $repo->search('biz1', [], 0, 100, ['createdAt' => 'asc']);
        $this->assertSame(['r1', 'r2', 'r3'], array_column($asc['items'], 'external_id'));

        $desc = $repo->search('biz1', [], 0, 100, ['createdAt' => 'desc']);
        $this->assertSame(['r3', 'r2', 'r1'], array_column($desc['items'], 'external_id'));
    }

    public function test_config_and_payload_json_encoding(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', [
            'external_id' => 'royalty_001',
            'title' => 'Test',
            'config' => ['points_multiplier' => 1.5, 'custom' => 'value'],
            'payload' => ['extra' => 'data'],
        ]);

        $found = $repo->findById('biz1', 'royalty_001');

        $this->assertSame(1.5, $found['config']['points_multiplier']);
        $this->assertSame('value', $found['config']['custom']);
        $this->assertSame('data', $found['payload']['extra']);
    }
}