<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Storage;

use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\TransactionRepository;

class TransactionRepositoryTest extends RepositoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'owlroyalty_transactions', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('royalty_external_id', 128);
            $table->string('customer_external_id', 128);
            $table->string('type', 32);
            $table->bigInteger('points');
            $table->bigInteger('balance_before');
            $table->bigInteger('balance_after');
            $table->string('reference_type', 64)->nullable();
            $table->string('reference_id', 128)->nullable();
            $table->text('description')->nullable();
            $table->text('meta');
            $table->bigInteger('created_at');
            $table->index(['business_id', 'royalty_external_id', 'customer_external_id']);
            $table->index(['business_id', 'royalty_external_id', 'type']);
            $table->index(['business_id', 'royalty_external_id', 'reference_type', 'reference_id']);
            $table->index(['business_id', 'royalty_external_id', 'created_at']);
        });
    }

    private function repo(): TransactionRepository
    {
        return new TransactionRepository($this->db, self::PREFIX);
    }

    public function test_save_and_find(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'type' => 'purchase',
            'points' => 1000,
            'balance_before' => 500,
            'balance_after' => 1500,
            'reference_type' => 'order',
            'reference_id' => 'order_123',
            'description' => 'Purchase from order #123',
        ]);

        $found = $repo->findById('biz1', '1');

        $this->assertSame(1, $found['id']);
        $this->assertSame('cust_001', $found['customer_external_id']);
        $this->assertSame('purchase', $found['type']);
        $this->assertSame(1000, $found['points']);
        $this->assertSame('order', $found['reference_type']);
    }

    public function test_find_by_customer(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'purchase', 'points' => 1000, 'balance_before' => 0, 'balance_after' => 1000, 'created_at' => 1000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'redeem', 'points' => -500, 'balance_before' => 1000, 'balance_after' => 500, 'created_at' => 2000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'type' => 'purchase', 'points' => 2000, 'balance_before' => 0, 'balance_after' => 2000, 'created_at' => 3000]);

        $result = $repo->findByCustomer('biz1', 'royalty_001', 'cust1', 0, 100);

        $this->assertSame(2, $result['total']);
        $this->assertCount(2, $result['items']);
    }

    public function test_find_by_reference(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'type' => 'purchase',
            'points' => 1000,
            'balance_before' => 0,
            'balance_after' => 1000,
            'reference_type' => 'order',
            'reference_id' => 'order_123',
        ]);

        $found = $repo->findByReference('biz1', 'royalty_001', 'order', 'order_123');
        $this->assertNotNull($found);
        $this->assertSame('order_123', $found['reference_id']);

        $notFound = $repo->findByReference('biz1', 'royalty_001', 'order', 'nonexistent');
        $this->assertNull($notFound);
    }

    public function test_search_with_filters(): void
    {
        $repo = $this->repo();
        $now = time();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'purchase', 'points' => 1000, 'balance_before' => 0, 'balance_after' => 1000, 'reference_type' => 'order', 'reference_id' => 'order_1', 'created_at' => $now]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'redeem', 'points' => -500, 'balance_before' => 1000, 'balance_after' => 500, 'reference_type' => 'redemption', 'reference_id' => 'gift_1', 'created_at' => $now + 100]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'type' => 'purchase', 'points' => 2000, 'balance_before' => 0, 'balance_after' => 2000, 'reference_type' => 'order', 'reference_id' => 'order_2', 'created_at' => $now + 200]);

        // Filter by customer
        $found = $repo->search('biz1', 'royalty_001', ['customer_external_id' => 'cust1'], 0, 100);
        $this->assertSame(2, $found['total']);

        // Filter by type
        $found = $repo->search('biz1', 'royalty_001', ['type' => 'redeem'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('redeem', $found['items'][0]['type']);

        // Filter by reference_type
        $found = $repo->search('biz1', 'royalty_001', ['reference_type' => 'order'], 0, 100);
        $this->assertSame(2, $found['total']);

        // Filter by date range
        $found = $repo->search('biz1', 'royalty_001', ['from_date' => $now + 50, 'to_date' => $now + 150], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('redeem', $found['items'][0]['type']);
    }

    public function test_get_summary(): void
    {
        $repo = $this->repo();
        $now = time();

        // Add various transaction types
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'purchase', 'points' => 1000, 'balance_before' => 0, 'balance_after' => 1000, 'created_at' => $now]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'earn', 'points' => 500, 'balance_before' => 1000, 'balance_after' => 1500, 'created_at' => $now + 100]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'redeem', 'points' => -300, 'balance_before' => 1500, 'balance_after' => 1200, 'created_at' => $now + 200]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'expire', 'points' => -100, 'balance_before' => 1200, 'balance_after' => 1100, 'created_at' => $now + 300]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'adjust', 'points' => 200, 'balance_before' => 1100, 'balance_after' => 1300, 'created_at' => $now + 400]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'type' => 'adjust', 'points' => -50, 'balance_before' => 1300, 'balance_after' => 1250, 'created_at' => $now + 500]);

        $summary = $repo->getSummary('biz1', 'royalty_001', $now, $now + 1000);

        // earned = purchase(1000) + earn(500) = 1500
        $this->assertSame(1500, $summary['earned']);
        // redeemed = redeem(300)
        $this->assertSame(300, $summary['redeemed']);
        // expired = expire(100)
        $this->assertSame(100, $summary['expired']);
        // adjusted = adjust(200) + adjust(-50) = 150
        $this->assertSame(150, $summary['adjusted']);
        // total_transactions = 6
        $this->assertSame(6, $summary['total_transactions']);
    }

    public function test_meta_json_encoding(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust1',
            'type' => 'purchase',
            'points' => 1000,
            'balance_before' => 0,
            'balance_after' => 1000,
            'meta' => ['product_name' => 'Test Product', 'quantity' => 2],
        ]);

        $found = $repo->findById('biz1', '1');
        $this->assertSame('Test Product', $found['meta']['product_name']);
        $this->assertSame(2, $found['meta']['quantity']);
    }
}