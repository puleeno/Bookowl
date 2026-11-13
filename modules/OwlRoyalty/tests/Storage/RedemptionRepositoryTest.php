<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Storage;

use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\RedemptionRepository;

class RedemptionRepositoryTest extends RepositoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'owlroyalty_redemptions', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('royalty_external_id', 128);
            $table->string('customer_external_id', 128);
            $table->string('gift_external_id', 128);
            $table->string('gift_title', 255);
            $table->bigInteger('points_spent');
            $table->bigInteger('quantity')->defaultValue(1);
            $table->string('status', 32)->defaultValue('pending');
            $table->string('shipping_name', 255)->nullable();
            $table->string('shipping_mobile', 64)->nullable();
            $table->text('shipping_address')->nullable();
            $table->text('shipping_note')->nullable();
            $table->bigInteger('processed_at')->nullable();
            $table->string('processed_by', 128)->nullable();
            $table->string('tracking_code', 128)->nullable();
            $table->text('meta');
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at');
            $table->index(['business_id', 'royalty_external_id', 'customer_external_id']);
            $table->index(['business_id', 'royalty_external_id', 'gift_external_id']);
            $table->index(['business_id', 'royalty_external_id', 'status']);
            $table->index(['business_id', 'royalty_external_id', 'created_at']);
        });
    }

    private function repo(): RedemptionRepository
    {
        return new RedemptionRepository($this->db, self::PREFIX);
    }

    public function test_save_and_find(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'gift_external_id' => 'gift_001',
            'gift_title' => 'Gift Card 100k',
            'points_spent' => 10000,
            'quantity' => 1,
            'status' => 'pending',
        ]);

        $found = $repo->findById('biz1', '1');

        $this->assertSame(1, $found['id']);
        $this->assertSame('cust_001', $found['customer_external_id']);
        $this->assertSame('gift_001', $found['gift_external_id']);
        $this->assertSame(10000, $found['points_spent']);
        $this->assertSame('pending', $found['status']);
    }

    public function test_find_by_customer(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'status' => 'pending']);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift2', 'gift_title' => 'Gift 2', 'points_spent' => 2000, 'status' => 'confirmed']);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'status' => 'pending']);

        $result = $repo->findByCustomer('biz1', 'royalty_001', 'cust1', 0, 100);

        $this->assertSame(2, $result['total']);
        $this->assertCount(2, $result['items']);
    }

    public function test_find_by_gift(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust3', 'gift_external_id' => 'gift2', 'gift_title' => 'Gift 2', 'points_spent' => 2000]);

        $result = $repo->findByGift('biz1', 'royalty_001', 'gift1', 0, 100);

        $this->assertSame(2, $result['total']);
        $this->assertCount(2, $result['items']);
    }

    public function test_update_status(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'gift_external_id' => 'gift_001',
            'gift_title' => 'Test Gift',
            'points_spent' => 1000,
            'status' => 'pending',
        ]);

        // Update to confirmed
        $result = $repo->updateStatus('biz1', '1', 'confirmed', 'admin_001');
        $this->assertTrue($result);

        $found = $repo->findById('biz1', '1');
        $this->assertSame('confirmed', $found['status']);
        $this->assertSame('admin_001', $found['processed_by']);
        $this->assertNotNull($found['processed_at']);
    }

    public function test_update_status_with_meta(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'gift_external_id' => 'gift_001',
            'gift_title' => 'Test Gift',
            'points_spent' => 1000,
            'status' => 'pending',
            'meta' => ['original' => 'data'],
        ]);

        $result = $repo->updateStatus('biz1', '1', 'shipped', 'admin_001', ['tracking_code' => 'TRK123']);
        $this->assertTrue($result);

        $found = $repo->findById('biz1', '1');
        $this->assertSame('shipped', $found['status']);
        $this->assertSame('TRK123', $found['meta']['tracking_code']);
        $this->assertSame('data', $found['meta']['original']);
    }

    public function test_get_customer_redemptions(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'created_at' => 1000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift2', 'gift_title' => 'Gift 2', 'points_spent' => 2000, 'created_at' => 2000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'created_at' => 3000]);

        $redemptions = $repo->getCustomerRedemptions('biz1', 'royalty_001', 'cust1');

        $this->assertCount(2, $redemptions);
        // Should be ordered by created_at DESC
        $this->assertSame('gift2', $redemptions[0]['gift_external_id']);
        $this->assertSame('gift1', $redemptions[1]['gift_external_id']);
    }

    public function test_get_pending_count(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'status' => 'pending']);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift2', 'gift_title' => 'Gift 2', 'points_spent' => 2000, 'status' => 'confirmed']);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'status' => 'pending']);

        $count = $repo->getPendingCount('biz1', 'royalty_001');

        $this->assertSame(2, $count);
    }

    public function test_search_with_filters(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'status' => 'pending']);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'gift_external_id' => 'gift2', 'gift_title' => 'Gift 2', 'points_spent' => 2000, 'status' => 'confirmed']);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'gift_external_id' => 'gift1', 'gift_title' => 'Gift 1', 'points_spent' => 1000, 'status' => 'shipped']);

        // Filter by customer
        $found = $repo->search('biz1', 'royalty_001', ['customer_external_id' => 'cust1'], 0, 100);
        $this->assertSame(2, $found['total']);

        // Filter by gift
        $found = $repo->search('biz1', 'royalty_001', ['gift_external_id' => 'gift1'], 0, 100);
        $this->assertSame(2, $found['total']);

        // Filter by status
        $found = $repo->search('biz1', 'royalty_001', ['status' => 'pending'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('pending', $found['items'][0]['status']);
    }
}