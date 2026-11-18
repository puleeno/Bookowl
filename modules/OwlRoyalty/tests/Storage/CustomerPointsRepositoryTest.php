<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Storage;

use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\CustomerPointsRepository;

class CustomerPointsRepositoryTest extends RepositoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'owlroyalty_customer_points', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('royalty_external_id', 128);
            $table->string('customer_external_id', 128);
            $table->string('customer_name', 255);
            $table->string('customer_mobile', 64);
            $table->string('customer_email', 255);
            $table->bigInteger('current_points')->defaultValue(0);
            $table->bigInteger('lifetime_earned')->defaultValue(0);
            $table->bigInteger('lifetime_redeemed')->defaultValue(0);
            $table->string('tier', 32)->defaultValue('bronze');
            $table->text('payload');
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at');
            $table->index(['business_id', 'royalty_external_id', 'customer_external_id']);
            $table->index(['business_id', 'royalty_external_id', 'current_points']);
            $table->index(['business_id', 'royalty_external_id', 'tier']);
        });

        // addPoints() reads the royalty's config for tier thresholds.
        $this->createTable(self::PREFIX . 'royalty_sites', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('external_id', 128);
            $table->text('config');
        });
    }

    private function seedRoyaltyConfig(array $config): void
    {
        $this->db->insert(self::PREFIX . 'royalty_sites')->values([
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'config' => json_encode($config),
        ])->run();
    }

    private function repo(): CustomerPointsRepository
    {
        return new CustomerPointsRepository($this->db, self::PREFIX);
    }

    public function test_save_and_find(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'customer_name' => 'John Doe',
            'customer_mobile' => '0901234567',
            'customer_email' => 'john@example.com',
            'current_points' => 5000,
            'lifetime_earned' => 10000,
            'lifetime_redeemed' => 5000,
            'tier' => 'silver',
        ]);

        $found = $repo->findById('biz1', 'royalty_001', 'cust_001');

        $this->assertSame('cust_001', $found['customer_external_id']);
        $this->assertSame('John Doe', $found['customer_name']);
        $this->assertSame(5000, $found['current_points']);
        $this->assertSame(10000, $found['lifetime_earned']);
        $this->assertSame('silver', $found['tier']);
    }

    public function test_balance_or_zero_returns_existing_row(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'customer_name' => 'John Doe',
            'current_points' => 5000,
            'tier' => 'silver',
        ]);

        $balance = $repo->getCustomerBalanceOrZero('biz1', 'royalty_001', 'cust_001');

        $this->assertSame(5000, $balance['current_points']);
        $this->assertSame('silver', $balance['tier']);
    }

    public function test_balance_or_zero_synthesizes_zero_row_for_new_customer(): void
    {
        $repo = $this->repo();

        $balance = $repo->getCustomerBalanceOrZero('biz1', 'royalty_001', 'cust_new', 'Jane');

        $this->assertSame('cust_new', $balance['customer_external_id']);
        $this->assertSame('Jane', $balance['customer_name']);
        $this->assertSame(0, $balance['current_points']);
        $this->assertSame(0, $balance['lifetime_earned']);
        $this->assertSame(0, $balance['lifetime_redeemed']);
        $this->assertSame('bronze', $balance['tier']);
        // Never null for a logged-in customer: null reads as "guest" upstream.
        $this->assertNotNull($balance);
    }

    public function test_add_points_new_customer(): void
    {
        $repo = $this->repo();
        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_001', 1000, 'John', '0901234567', 'john@example.com');

        $this->assertSame(1000, $result['current_points']);
        $this->assertSame(1000, $result['lifetime_earned']);
        $this->assertSame(0, $result['lifetime_redeemed']);
        $this->assertSame('bronze', $result['tier']);
    }

    public function test_add_points_existing_customer(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'current_points' => 500,
            'lifetime_earned' => 1000,
        ]);

        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_001', 500);

        $this->assertSame(1000, $result['current_points']);
        $this->assertSame(1500, $result['lifetime_earned']);
    }

    public function test_deduct_points(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'current_points' => 5000,
            'lifetime_redeemed' => 1000,
        ]);

        $result = $repo->deductPoints('biz1', 'royalty_001', 'cust_001', 2000);

        $this->assertSame(3000, $result['current_points']);
        $this->assertSame(3000, $result['lifetime_redeemed']);
    }

    public function test_deduct_points_insufficient_throws(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'customer_external_id' => 'cust_001',
            'current_points' => 100,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Insufficient points');
        $repo->deductPoints('biz1', 'royalty_001', 'cust_001', 200);
    }

    public function test_deduct_points_not_found_throws(): void
    {
        $repo = $this->repo();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Customer not found');
        $repo->deductPoints('biz1', 'royalty_001', 'nonexistent', 100);
    }

    public function test_tier_calculation(): void
    {
        $repo = $this->repo();

        // Bronze (default)
        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_bronze', 5000);
        $this->assertSame('bronze', $result['tier']);

        // Silver (10,000+)
        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_silver', 15000);
        $this->assertSame('silver', $result['tier']);

        // Gold (100,000+)
        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_gold', 150000);
        $this->assertSame('gold', $result['tier']);

        // Platinum (500,000+)
        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_platinum', 600000);
        $this->assertSame('platinum', $result['tier']);

        // Diamond (1,000,000+)
        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_diamond', 1500000);
        $this->assertSame('diamond', $result['tier']);
    }

    public function test_tier_calculation_respects_config_thresholds(): void
    {
        $this->seedRoyaltyConfig([
            'tier_thresholds' => [
                'bronze' => 0,
                'silver' => 100,
                'gold' => 500,
                'platinum' => 2000,
                'diamond' => 9000,
            ],
        ]);
        $repo = $this->repo();

        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_1', 400);
        $this->assertSame('silver', $result['tier']);

        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_2', 600);
        $this->assertSame('gold', $result['tier']);

        $result = $repo->addPoints('biz1', 'royalty_001', 'cust_3', 9500);
        $this->assertSame('diamond', $result['tier']);
    }

    public function test_recalculate_tiers_after_threshold_change(): void
    {
        $repo = $this->repo();
        // 15,000 earned under the defaults → silver.
        $repo->addPoints('biz1', 'royalty_001', 'cust_a', 15000);
        $repo->addPoints('biz1', 'royalty_001', 'cust_b', 5000);
        $this->assertSame('silver', $repo->findById('biz1', 'royalty_001', 'cust_a')['tier']);

        // Owner raises silver's threshold above 15,000.
        $this->seedRoyaltyConfig([
            'tier_thresholds' => [
                'bronze' => 0,
                'silver' => 20000,
                'gold' => 100000,
                'platinum' => 500000,
                'diamond' => 1000000,
            ],
        ]);

        $changed = $repo->recalculateTiers('biz1', 'royalty_001');

        $this->assertSame(1, $changed);
        $this->assertSame('bronze', $repo->findById('biz1', 'royalty_001', 'cust_a')['tier']);
        $this->assertSame('bronze', $repo->findById('biz1', 'royalty_001', 'cust_b')['tier']);

        // Second run with no further config change → nothing changes.
        $this->assertSame(0, $repo->recalculateTiers('biz1', 'royalty_001'));
    }

    public function test_get_leaderboard(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'current_points' => 1000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'current_points' => 5000]);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust3', 'current_points' => 3000]);

        $leaderboard = $repo->getLeaderboard('biz1', 'royalty_001', 2);

        $this->assertCount(2, $leaderboard);
        $this->assertSame('cust2', $leaderboard[0]['customer_external_id']);
        $this->assertSame('cust3', $leaderboard[1]['customer_external_id']);
    }

    public function test_search_with_filters(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust1', 'customer_name' => 'John Doe', 'customer_mobile' => '0901234567', 'customer_email' => 'john@example.com', 'current_points' => 1000, 'tier' => 'silver']);
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust2', 'customer_name' => 'Jane Smith', 'customer_mobile' => '0987654321', 'customer_email' => 'jane@example.com', 'current_points' => 5000, 'tier' => 'gold']);

        // Search by keyword (name)
        $found = $repo->search('biz1', 'royalty_001', ['keyword' => 'John'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('cust1', $found['items'][0]['customer_external_id']);

        // Search by keyword (mobile)
        $found = $repo->search('biz1', 'royalty_001', ['keyword' => '0987654321'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('cust2', $found['items'][0]['customer_external_id']);

        // Filter by tier
        $found = $repo->search('biz1', 'royalty_001', ['tier' => 'silver'], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('cust1', $found['items'][0]['customer_external_id']);

        // Filter by min_points
        $found = $repo->search('biz1', 'royalty_001', ['min_points' => 3000], 0, 100);
        $this->assertSame(1, $found['total']);
        $this->assertSame('cust2', $found['items'][0]['customer_external_id']);
    }

    public function test_delete(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['customer_external_id' => 'cust_001', 'current_points' => 1000]);

        $result = $repo->delete('biz1', 'royalty_001', 'cust_001');

        $this->assertTrue($result);
        $this->assertNull($repo->findById('biz1', 'royalty_001', 'cust_001'));
    }
}