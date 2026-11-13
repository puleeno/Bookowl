<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Service;

use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\ProductCreditsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\PointsCalculator;
use PrestoWorld\Modules\OwlRoyalty\Tests\TestCase;

class PointsCalculatorTest extends TestCase
{
    private PointsCalculator $calculator;
    private $mockProductCreditsRepo;
    private $mockCustomerPointsRepo;
    private $mockTransactionRepo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockProductCreditsRepo = $this->createMock(ProductCreditsRepositoryInterface::class);
        $this->mockCustomerPointsRepo = $this->createMock(CustomerPointsRepositoryInterface::class);
        $this->mockTransactionRepo = $this->createMock(TransactionRepositoryInterface::class);

        $this->calculator = new PointsCalculator(
            $this->mockProductCreditsRepo,
            $this->mockCustomerPointsRepo,
            $this->mockTransactionRepo
        );
    }

    public function test_calculate_purchase_points_rate_mode(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'config' => [],
        ];

        $productCredits = [
            'calculation_mode' => 'rate',
            'ceiling_price' => 100000,
            'points_rate' => 0.01,
            'fixed_points' => 0,
        ];

        $orderItem = [
            'product_external_id' => 'prod_001',
            'quantity' => 2,
            'unit_price' => 120000, // Higher than ceiling, should use ceiling
        ];

        $result = $this->calculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

        // ceiling_price (100000) * points_rate (0.01) * quantity (2) = 2000
        $this->assertSame(2000, $result['points']);
        $calculation = json_decode($result['calculation'], true);
        $this->assertSame('rate', $calculation['mode']);
        $this->assertSame(100000, $calculation['ceiling_price']);
        $this->assertSame(0.01, $calculation['points_rate']);
    }

    public function test_calculate_purchase_points_fixed_mode(): void
    {
        $royalty = ['business_id' => 'biz1', 'external_id' => 'royalty_001', 'config' => []];
        $productCredits = [
            'calculation_mode' => 'fixed',
            'ceiling_price' => 100000,
            'points_rate' => 0.01,
            'fixed_points' => 500,
        ];
        $orderItem = ['product_external_id' => 'prod_001', 'quantity' => 3];

        $result = $this->calculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

        // fixed_points (500) * quantity (3) = 1500
        $this->assertSame(1500, $result['points']);
        $calculation = json_decode($result['calculation'], true);
        $this->assertSame('fixed', $calculation['mode']);
        $this->assertSame(500, $calculation['fixed_points_per_unit']);
        $this->assertSame(3, $calculation['quantity']);
    }

    public function test_calculate_purchase_points_hybrid_mode(): void
    {
        $royalty = ['business_id' => 'biz1', 'external_id' => 'royalty_001', 'config' => []];
        $productCredits = [
            'calculation_mode' => 'hybrid',
            'ceiling_price' => 100000,
            'points_rate' => 0.01,
            'fixed_points' => 100,
        ];
        $orderItem = ['product_external_id' => 'prod_001', 'quantity' => 2, 'unit_price' => 150000];

        $result = $this->calculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

        // rate: floor(100000 * 0.01) * 2 = 2000
        // fixed: 100 * 2 = 200
        // total: 2200
        $this->assertSame(2200, $result['points']);
        $calculation = json_decode($result['calculation'], true);
        $this->assertSame('hybrid', $calculation['mode']);
        $this->assertSame(2000, $calculation['rate_points']);
        $this->assertSame(200, $calculation['fixed_points']);
    }

    public function test_calculate_purchase_points_uses_ceiling_price_over_unit_price(): void
    {
        $royalty = ['business_id' => 'biz1', 'external_id' => 'royalty_001', 'config' => []];
        $productCredits = [
            'calculation_mode' => 'rate',
            'ceiling_price' => 100000,
            'points_rate' => 0.01,
        ];
        // Unit price is higher than ceiling price (dropshipper markup)
        $orderItem = ['product_external_id' => 'prod_001', 'quantity' => 1, 'unit_price' => 200000];

        $result = $this->calculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

        // Should use ceiling_price (100000) not unit_price (200000)
        $this->assertSame(1000, $result['points']);
        $calculation = json_decode($result['calculation'], true);
        $this->assertSame(100000, $calculation['base_price_used']);
    }

    public function test_calculate_purchase_points_falls_back_to_unit_price_when_no_ceiling(): void
    {
        $royalty = ['business_id' => 'biz1', 'external_id' => 'royalty_001', 'config' => []];
        $productCredits = [
            'calculation_mode' => 'rate',
            'ceiling_price' => 0,
            'points_rate' => 0.01,
        ];
        $orderItem = ['product_external_id' => 'prod_001', 'quantity' => 1, 'unit_price' => 150000];

        $result = $this->calculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

        // Should use unit_price since ceiling_price is 0
        $this->assertSame(1500, $result['points']);
        $calculation = json_decode($result['calculation'], true);
        $this->assertSame(150000, $calculation['base_price_used']);
    }

    public function test_calculate_purchase_points_with_royalty_multiplier(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'config' => ['points_multiplier' => 1.5],
        ];
        $productCredits = [
            'calculation_mode' => 'rate',
            'ceiling_price' => 100000,
            'points_rate' => 0.01,
        ];
        $orderItem = ['product_external_id' => 'prod_001', 'quantity' => 1];

        $result = $this->calculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

        // base: 1000, with multiplier 1.5 = 1500
        $this->assertSame(1500, $result['points']);
        $calculation = json_decode($result['calculation'], true);
        $this->assertSame(1.5, $calculation['multiplier']);
        $this->assertSame(1500, $calculation['final_points']);
    }

    public function test_calculate_purchase_points_min_zero(): void
    {
        $royalty = ['business_id' => 'biz1', 'external_id' => 'royalty_001', 'config' => []];
        $productCredits = [
            'calculation_mode' => 'rate',
            'ceiling_price' => 0,
            'points_rate' => 0,
        ];
        $orderItem = ['product_external_id' => 'prod_001', 'quantity' => 1];

        $result = $this->calculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

        $this->assertSame(0, $result['points']);
    }

    public function test_award_purchase_points(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'config' => [],
        ];

        $order = [
            'external_id' => 'order_001',
            'code' => 'ORD-001',
        ];

        $orderItems = [
            [
                'product_external_id' => 'prod_001',
                'product_name' => 'Product 1',
                'quantity' => 1,
                'unit_price' => 100000,
            ],
            [
                'product_external_id' => 'prod_002',
                'product_name' => 'Product 2',
                'quantity' => 2,
                'unit_price' => 50000,
            ],
        ];

        // Mock product credits for both products
        $this->mockProductCreditsRepo->method('getCreditsForProduct')
            ->willReturnCallback(function ($bizId, $royaltyId, $productId) {
                if ($productId === 'prod_001') {
                    return [
                        'ceiling_price' => 100000,
                        'points_rate' => 0.01,
                        'calculation_mode' => 'rate',
                        'is_active' => true,
                    ];
                }
                if ($productId === 'prod_002') {
                    return [
                        'ceiling_price' => 50000,
                        'points_rate' => 0.02,
                        'calculation_mode' => 'rate',
                        'is_active' => true,
                    ];
                }
                return null;
            });

        // Mock customer points addPoints
        $this->mockCustomerPointsRepo->method('addPoints')
            ->willReturnCallback(function ($bizId, $royaltyId, $custId, $points) {
                return [
                    'customer_external_id' => $custId,
                    'current_points' => $points,
                    'lifetime_earned' => $points,
                ];
            });

        // Mock transaction save
        $this->mockTransactionRepo->method('save')
            ->willReturnCallback(function ($bizId, $royaltyId, $data) {
                return ['id' => 1] + $data;
            });

        $result = $this->calculator->awardPurchasePoints(
            $royalty,
            $order,
            $orderItems,
            'cust_001',
            'John Doe',
            '0901234567',
            'john@example.com'
        );

        // prod_001: floor(100000 * 0.01) * 1 = 1000
        // prod_002: floor(50000 * 0.02) * 2 = 2000
        // total = 3000
        $this->assertSame(3000, $result['total_points']);
        $this->assertCount(2, $result['items']);
    }

    public function test_award_purchase_points_skips_inactive_product_credits(): void
    {
        $royalty = ['business_id' => 'biz1', 'external_id' => 'royalty_001', 'config' => []];
        $order = ['external_id' => 'order_001'];
        $orderItems = [['product_external_id' => 'prod_001', 'quantity' => 1, 'unit_price' => 100000]];

        // Return inactive product credits
        $this->mockProductCreditsRepo->method('getCreditsForProduct')
            ->willReturn(['is_active' => false]);

        $result = $this->calculator->awardPurchasePoints($royalty, $order, $orderItems, 'cust_001');

        $this->assertSame(0, $result['total_points']);
        $this->assertEmpty($result['items']);
    }

    public function test_redeem_points(): void
    {
        $this->mockCustomerPointsRepo->method('deductPoints')
            ->willReturn([
                'customer_external_id' => 'cust_001',
                'current_points' => 5000,
                'lifetime_redeemed' => 3000,
            ]);

        $this->mockTransactionRepo->method('save')
            ->willReturnCallback(function ($bizId, $royaltyId, $data) {
                return ['id' => 1] + $data;
            });

        $result = $this->calculator->redeemPoints(
            'biz1',
            'royalty_001',
            'cust_001',
            2000,
            'gift_001',
            'Gift Card',
            'Test redemption'
        );

        $this->assertSame('cust_001', $result['customer_external_id']);
        $this->assertSame(5000, $result['current_points']);
    }

    public function test_adjust_points_positive(): void
    {
        $this->mockCustomerPointsRepo->method('addPoints')
            ->willReturn([
                'customer_external_id' => 'cust_001',
                'current_points' => 5000,
            ]);

        $this->mockTransactionRepo->method('save')
            ->willReturnCallback(function ($bizId, $royaltyId, $data) {
                return ['id' => 1] + $data;
            });

        $result = $this->calculator->adjustPoints(
            'biz1',
            'royalty_001',
            'cust_001',
            500,
            'Birthday bonus',
            'admin_001'
        );

        $this->assertSame(5000, $result['current_points']);
    }

    public function test_adjust_points_negative(): void
    {
        $this->mockCustomerPointsRepo->method('deductPoints')
            ->willReturn([
                'customer_external_id' => 'cust_001',
                'current_points' => 4000,
            ]);

        $this->mockTransactionRepo->method('save')
            ->willReturnCallback(function ($bizId, $royaltyId, $data) {
                return ['id' => 1] + $data;
            });

        $result = $this->calculator->adjustPoints(
            'biz1',
            'royalty_001',
            'cust_001',
            -1000,
            'Penalty',
            'admin_001'
        );

        $this->assertSame(4000, $result['current_points']);
    }

    public function test_expire_points(): void
    {
        $this->mockCustomerPointsRepo->method('deductPoints')
            ->willReturn([
                'customer_external_id' => 'cust_001',
                'current_points' => 2000,
            ]);

        $this->mockTransactionRepo->method('save')
            ->willReturnCallback(function ($bizId, $royaltyId, $data) {
                return ['id' => 1] + $data;
            });

        $result = $this->calculator->expirePoints(
            'biz1',
            'royalty_001',
            'cust_001',
            3000,
            'Yearly expiry'
        );

        $this->assertSame(2000, $result['current_points']);
    }
}