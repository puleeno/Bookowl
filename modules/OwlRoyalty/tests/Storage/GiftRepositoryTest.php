<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Storage;

use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\GiftRepository;

class GiftRepositoryTest extends RepositoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'owlroyalty_gifts', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('royalty_external_id', 128);
            $table->string('external_id', 128);
            $table->string('title', 255);
            $table->text('description');
            $table->string('image', 512)->nullable();
            $table->bigInteger('points_cost')->defaultValue(0);
            $table->bigInteger('stock')->defaultValue(-1);
            $table->bigInteger('max_per_customer')->defaultValue(1);
            $table->string('type', 32)->defaultValue('physical');
            $table->text('meta');
            $table->boolean('is_active')->defaultValue(true);
            $table->bigInteger('sort_order')->defaultValue(0);
            $table->bigInteger('available_from')->nullable();
            $table->bigInteger('available_until')->nullable();
            $table->text('payload');
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at');
            $table->index(['business_id', 'royalty_external_id', 'external_id']);
            $table->index(['business_id', 'royalty_external_id', 'is_active']);
            $table->index(['business_id', 'royalty_external_id', 'type']);
            $table->index(['business_id', 'royalty_external_id', 'sort_order']);
        });
    }

    private function repo(): GiftRepository
    {
        return new GiftRepository($this->db, self::PREFIX);
    }

    public function test_save_and_find(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift_001',
            'title' => 'Gift Card 100k',
            'description' => 'Voucher 100,000 VND',
            'image' => 'https://example.com/gift.jpg',
            'points_cost' => 10000,
            'stock' => 50,
            'max_per_customer' => 2,
            'type' => 'voucher',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $found = $repo->findById('biz1', 'royalty_001', 'gift_001');

        $this->assertSame('gift_001', $found['external_id']);
        $this->assertSame('Gift Card 100k', $found['title']);
        $this->assertSame(10000, $found['points_cost']);
        $this->assertSame(50, $found['stock']);
        $this->assertSame(2, $found['max_per_customer']);
        $this->assertSame('voucher', $found['type']);
        $this->assertSame(1, $found['is_active']);
    }

    public function test_find_by_royalty(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['external_id' => 'gift1', 'title' => 'Gift 1', 'is_active' => true]);
        $repo->save('biz1', 'royalty_001', ['external_id' => 'gift2', 'title' => 'Gift 2', 'is_active' => false]);
        $repo->save('biz2', 'royalty_001', ['external_id' => 'gift3', 'title' => 'Gift 3', 'is_active' => true]);

        $all = $repo->findByRoyalty('biz1', 'royalty_001');
        $this->assertCount(2, $all);

        $active = $repo->findByRoyalty('biz1', 'royalty_001', true);
        $this->assertCount(1, $active);
        $this->assertSame('gift1', $active[0]['external_id']);
    }

    public function test_update_stock(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift_001',
            'title' => 'Limited Gift',
            'points_cost' => 1000,
            'stock' => 10,
        ]);

        // Deduct stock
        $result = $repo->updateStock('biz1', 'royalty_001', 'gift_001', 3);
        $this->assertTrue($result);

        $found = $repo->findById('biz1', 'royalty_001', 'gift_001');
        $this->assertSame(7, $found['stock']);

        // Deduct more than available should fail
        $result = $repo->updateStock('biz1', 'royalty_001', 'gift_001', 10);
        $this->assertFalse($result);
    }

    public function test_update_stock_unlimited(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift_unlimited',
            'title' => 'Unlimited Gift',
            'points_cost' => 1000,
            'stock' => -1, // unlimited
        ]);

        // Should not update stock for unlimited gifts
        $result = $repo->updateStock('biz1', 'royalty_001', 'gift_unlimited', 100);
        $this->assertFalse($result);

        $found = $repo->findById('biz1', 'royalty_001', 'gift_unlimited');
        $this->assertSame(-1, $found['stock']);
    }

    public function test_update_status(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['external_id' => 'gift_001', 'title' => 'Test', 'is_active' => true]);

        $result = $repo->updateStatus('biz1', 'royalty_001', 'gift_001', false);
        $this->assertTrue($result);

        $found = $repo->findById('biz1', 'royalty_001', 'gift_001');
        $this->assertSame(0, $found['is_active']);
    }

    public function test_get_available_gifts(): void
    {
        $repo = $this->repo();
        $now = time();

        // Active gift with stock, affordable
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift1',
            'title' => 'Available Gift',
            'points_cost' => 1000,
            'stock' => 10,
            'is_active' => true,
        ]);

        // Active but too expensive
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift2',
            'title' => 'Expensive Gift',
            'points_cost' => 5000,
            'stock' => 10,
            'is_active' => true,
        ]);

        // Inactive
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift3',
            'title' => 'Inactive Gift',
            'points_cost' => 1000,
            'stock' => 10,
            'is_active' => false,
        ]);

        // Out of stock
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift4',
            'title' => 'Out of Stock',
            'points_cost' => 1000,
            'stock' => 0,
            'is_active' => true,
        ]);

        // Not yet available
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift5',
            'title' => 'Future Gift',
            'points_cost' => 1000,
            'stock' => 10,
            'is_active' => true,
            'available_from' => $now + 3600,
        ]);

        // Expired
        $repo->save('biz1', 'royalty_001', [
            'external_id' => 'gift6',
            'title' => 'Expired Gift',
            'points_cost' => 1000,
            'stock' => 10,
            'is_active' => true,
            'available_until' => $now - 3600,
        ]);

        $available = $repo->getAvailableGifts('biz1', 'royalty_001', 2000);

        // Only gift1 should be available
        $this->assertCount(1, $available);
        $this->assertSame('gift1', $available[0]['external_id']);
    }

    public function test_search_with_filters(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['external_id' => 'gift1', 'title' => 'Voucher 100k', 'points_cost' => 10000, 'type' => 'voucher', 'is_active' => true]);
        $repo->save('biz1', 'royalty_001', ['external_id' => 'gift2', 'title' => 'Physical Gift', 'points_cost' => 5000, 'type' => 'physical', 'is_active' => true]);
        $repo->save('biz1', 'royalty_001', ['external_id' => 'gift3', 'title' => 'Digital Item', 'points_cost' => 2000, 'type' => 'digital', 'is_active' => false]);

        // Search by keyword
        $found = $repo->search('biz1', 'royalty_001', ['keyword' => 'Voucher'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('gift1', $found['items'][0]['external_id']);

        // Filter by type
        $found = $repo->search('biz1', 'royalty_001', ['type' => 'physical'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('gift2', $found['items'][0]['external_id']);

        // Filter by is_active
        $found = $repo->search('biz1', 'royalty_001', ['is_active' => false], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('gift3', $found['items'][0]['external_id']);

        // Filter by min_points
        $found = $repo->search('biz1', 'royalty_001', ['min_points' => 5000], 0, 100);
        $this->assertSame(2, $found['total']);
    }

    public function test_delete(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['external_id' => 'gift_001', 'title' => 'Test']);

        $result = $repo->delete('biz1', 'royalty_001', 'gift_001');
        $this->assertTrue($result);
        $this->assertNull($repo->findById('biz1', 'royalty_001', 'gift_001'));
    }

    public function test_generates_external_id(): void
    {
        $repo = $this->repo();
        $saved = $repo->save('biz1', 'royalty_001', [
            'title' => 'Auto ID Gift',
            'points_cost' => 1000,
        ]);

        $this->assertNotEmpty($saved['external_id']);
        $this->assertStringStartsWith('or_gift_', $saved['external_id']);
    }
}