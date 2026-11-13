<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Service;

use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\GiftService;
use PrestoWorld\Modules\OwlRoyalty\Service\PointsCalculator;
use PrestoWorld\Modules\OwlRoyalty\Tests\TestCase;
use Cycle\Database\DatabaseInterface;

class GiftServiceTest extends TestCase
{
    private GiftService $service;
    private $mockGiftRepo;
    private $mockRedemptionRepo;
    private $mockCustomerPointsRepo;
    private $mockPointsCalculator;
    private $mockDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockGiftRepo = $this->createMock(GiftRepositoryInterface::class);
        $this->mockRedemptionRepo = $this->createMock(RedemptionRepositoryInterface::class);
        $this->mockCustomerPointsRepo = $this->createMock(CustomerPointsRepositoryInterface::class);
        $this->mockPointsCalculator = $this->createMock(PointsCalculator::class);
        $this->mockDatabase = $this->createMock(DatabaseInterface::class);

        $this->service = new GiftService(
            $this->mockGiftRepo,
            $this->mockRedemptionRepo,
            $this->mockCustomerPointsRepo,
            $this->mockPointsCalculator,
            $this->mockDatabase
        );
    }

    public function test_get_available_gifts_returns_empty_for_unknown_customer(): void
    {
        $this->mockCustomerPointsRepo->method('getCustomerBalance')
            ->willReturn(null);

        $result = $this->service->getAvailableGifts('biz1', 'royalty_001', 'unknown_customer');

        $this->assertEmpty($result);
    }

    public function test_get_available_gifts_filters_by_points_and_stock(): void
    {
        $customerPoints = [
            'customer_external_id' => 'cust_001',
            'current_points' => 5000,
        ];

        $gifts = [
            [
                'external_id' => 'gift1',
                'title' => 'Available Gift',
                'points_cost' => 3000,
                'stock' => 10,
                'max_per_customer' => 2,
                'is_active' => true,
            ],
            [
                'external_id' => 'gift2',
                'title' => 'Too Expensive',
                'points_cost' => 10000,
                'stock' => 10,
                'max_per_customer' => 1,
                'is_active' => true,
            ],
            [
                'external_id' => 'gift3',
                'title' => 'Out of Stock',
                'points_cost' => 1000,
                'stock' => 0,
                'max_per_customer' => 1,
                'is_active' => true,
            ],
        ];

        $this->mockCustomerPointsRepo->method('getCustomerBalance')
            ->willReturn($customerPoints);

        // Repository should return only gifts that are affordable and in stock
        $this->mockGiftRepo->method('getAvailableGifts')
            ->willReturn([$gifts[0]]); // Only gift1 is affordable (3000 <= 5000) and in stock (10 > 0)

        $this->mockRedemptionRepo->method('getCustomerRedemptions')
            ->willReturn([]);

        $result = $this->service->getAvailableGifts('biz1', 'royalty_001', 'cust_001');

        // Only gift1 should be available (affordable and in stock)
        $this->assertCount(1, $result);
        $this->assertSame('gift1', $result[0]['external_id']);
    }

    public function test_get_available_gifts_adds_redemption_eligibility(): void
    {
        $customerPoints = [
            'customer_external_id' => 'cust_001',
            'current_points' => 5000,
        ];

        $gifts = [
            [
                'external_id' => 'gift1',
                'title' => 'Gift 1',
                'points_cost' => 1000,
                'stock' => 10,
                'max_per_customer' => 2,
                'is_active' => true,
            ],
        ];

        $this->mockCustomerPointsRepo->method('getCustomerBalance')
            ->willReturn($customerPoints);

        $this->mockGiftRepo->method('getAvailableGifts')
            ->willReturn($gifts);

        // Customer already redeemed 1 of gift1
        $this->mockRedemptionRepo->method('getCustomerRedemptions')
            ->willReturn([
                [
                    'gift_external_id' => 'gift1',
                    'quantity' => 1,
                    'status' => 'confirmed',
                ],
            ]);

        $result = $this->service->getAvailableGifts('biz1', 'royalty_001', 'cust_001');

        $this->assertCount(1, $result);
        $this->assertSame(1, $result[0]['already_redeemed']);
        $this->assertSame(1, $result[0]['remaining_quota']); // 2 - 1 = 1
        $this->assertTrue($result[0]['can_redeem']);
    }

    public function test_get_available_gifts_respects_max_per_customer(): void
    {
        $customerPoints = ['customer_external_id' => 'cust_001', 'current_points' => 5000];
        $gifts = [['external_id' => 'gift1', 'title' => 'Gift 1', 'points_cost' => 1000, 'stock' => 10, 'max_per_customer' => 1, 'is_active' => true]];

        $this->mockCustomerPointsRepo->method('getCustomerBalance')->willReturn($customerPoints);
        $this->mockGiftRepo->method('getAvailableGifts')->willReturn($gifts);
        $this->mockRedemptionRepo->method('getCustomerRedemptions')
            ->willReturn([
                ['gift_external_id' => 'gift1', 'quantity' => 1, 'status' => 'confirmed'],
            ]);

        $result = $this->service->getAvailableGifts('biz1', 'royalty_001', 'cust_001');

        $this->assertSame(0, $result[0]['remaining_quota']);
        $this->assertFalse($result[0]['can_redeem']);
    }

    public function test_create_redemption_success(): void
    {
        $gift = [
            'external_id' => 'gift_001',
            'title' => 'Gift Card',
            'points_cost' => 1000,
            'stock' => 10,
            'max_per_customer' => 2,
            'is_active' => true,
        ];

        $customerPoints = [
            'customer_external_id' => 'cust_001',
            'current_points' => 5000,
        ];

        $this->mockGiftRepo->method('findById')->willReturn($gift);
        $this->mockCustomerPointsRepo->method('getCustomerBalance')->willReturn($customerPoints);
        $this->mockRedemptionRepo->method('getCustomerRedemptions')->willReturn([]);
        $this->mockPointsCalculator->method('redeemPoints')->willReturn($customerPoints);
        $this->mockGiftRepo->method('updateStock')->willReturn(true);
        $this->mockRedemptionRepo->method('save')->willReturn([
            'id' => 1,
            'customer_external_id' => 'cust_001',
            'gift_external_id' => 'gift_001',
            'points_spent' => 1000,
            'quantity' => 1,
            'status' => 'pending',
        ]);

        $result = $this->service->createRedemption(
            'biz1',
            'royalty_001',
            'cust_001',
            'gift_001',
            1,
            ['name' => 'John', 'mobile' => '0901234567', 'address' => '123 Main St']
        );

        $this->assertSame(1, $result['id']);
        $this->assertSame('cust_001', $result['customer_external_id']);
        $this->assertSame('pending', $result['status']);
    }

    public function test_create_redemption_fails_gift_not_found(): void
    {
        $this->mockGiftRepo->method('findById')->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Gift not found');

        $this->service->createRedemption('biz1', 'royalty_001', 'cust_001', 'nonexistent', 1);
    }

    public function test_create_redemption_fails_gift_inactive(): void
    {
        $this->mockGiftRepo->method('findById')->willReturn([
            'external_id' => 'gift_001',
            'is_active' => false,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Gift is not available');

        $this->service->createRedemption('biz1', 'royalty_001', 'cust_001', 'gift_001', 1);
    }

    public function test_create_redemption_fails_insufficient_stock(): void
    {
        $this->mockGiftRepo->method('findById')->willReturn([
            'external_id' => 'gift_001',
            'is_active' => true,
            'stock' => 1,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Insufficient stock');

        $this->service->createRedemption('biz1', 'royalty_001', 'cust_001', 'gift_001', 5);
    }

    public function test_create_redemption_fails_insufficient_points(): void
    {
        $this->mockGiftRepo->method('findById')->willReturn([
            'external_id' => 'gift_001',
            'is_active' => true,
            'points_cost' => 10000,
            'stock' => 10,
        ]);

        $this->mockCustomerPointsRepo->method('getCustomerBalance')->willReturn([
            'customer_external_id' => 'cust_001',
            'current_points' => 5000,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Insufficient points');

        $this->service->createRedemption('biz1', 'royalty_001', 'cust_001', 'gift_001', 1);
    }

    public function test_create_redemption_fails_exceeds_max_per_customer(): void
    {
        $gift = [
            'external_id' => 'gift_001',
            'is_active' => true,
            'points_cost' => 1000,
            'stock' => 10,
            'max_per_customer' => 1,
        ];

        $this->mockGiftRepo->method('findById')->willReturn($gift);
        $this->mockCustomerPointsRepo->method('getCustomerBalance')->willReturn([
            'customer_external_id' => 'cust_001',
            'current_points' => 5000,
        ]);
        $this->mockRedemptionRepo->method('getCustomerRedemptions')->willReturn([
            ['gift_external_id' => 'gift_001', 'quantity' => 1, 'status' => 'confirmed'],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Exceeds maximum redemption limit per customer');

        $this->service->createRedemption('biz1', 'royalty_001', 'cust_001', 'gift_001', 1);
    }

    public function test_process_redemption_valid_transition(): void
    {
        $redemption = [
            'id' => '1',
            'customer_external_id' => 'cust_001',
            'gift_external_id' => 'gift_001',
            'gift_title' => 'Gift Card',
            'points_spent' => 1000,
            'quantity' => 1,
            'status' => 'pending',
        ];

        $this->mockRedemptionRepo->method('findById')
            ->willReturnOnConsecutiveCalls($redemption, array_merge($redemption, ['status' => 'confirmed']));
        $this->mockRedemptionRepo->method('updateStatus')->willReturn(true);

        $result = $this->service->processRedemption('biz1', 'royalty_001', '1', 'confirmed', 'admin_001');

        $this->assertSame('confirmed', $result['status']);
    }

    public function test_process_redemption_invalid_transition(): void
    {
        $this->mockRedemptionRepo->method('findById')->willReturn([
            'id' => '1',
            'status' => 'delivered',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid status transition');

        $this->service->processRedemption('biz1', 'royalty_001', '1', 'shipped', 'admin_001');
    }

    public function test_process_redemption_cancel_refunds_points(): void
    {
        $redemption = [
            'id' => '1',
            'customer_external_id' => 'cust_001',
            'gift_external_id' => 'gift_001',
            'gift_title' => 'Gift Card',
            'points_spent' => 1000,
            'quantity' => 1,
            'status' => 'pending',
        ];

        $this->mockRedemptionRepo->method('findById')
            ->willReturnOnConsecutiveCalls($redemption, array_merge($redemption, ['status' => 'cancelled']));
        $this->mockCustomerPointsRepo->method('addPoints')->willReturn(['current_points' => 5000]);
        $this->mockPointsCalculator->method('adjustPoints')->willReturn(['current_points' => 5000]);
        $this->mockGiftRepo->method('findById')->willReturn(['external_id' => 'gift_001', 'stock' => 10]);
        $this->mockGiftRepo->method('table')->willReturn('pw_owlroyalty_gifts');
        $this->mockRedemptionRepo->method('updateStatus')->willReturn(true);
        $this->mockDatabase->method('execute')->willReturn(1);

        $result = $this->service->processRedemption('biz1', 'royalty_001', '1', 'cancelled', 'admin_001');

        $this->assertSame('cancelled', $result['status']);
    }

    public function test_process_redemption_reject_refunds_points(): void
    {
        $redemption = [
            'id' => '1',
            'customer_external_id' => 'cust_001',
            'gift_external_id' => 'gift_001',
            'gift_title' => 'Gift Card',
            'points_spent' => 1000,
            'quantity' => 1,
            'status' => 'confirmed',
        ];

        $this->mockRedemptionRepo->method('findById')
            ->willReturnOnConsecutiveCalls($redemption, array_merge($redemption, ['status' => 'rejected']));
        $this->mockCustomerPointsRepo->method('addPoints')->willReturn(['current_points' => 5000]);
        $this->mockPointsCalculator->method('adjustPoints')->willReturn(['current_points' => 5000]);
        $this->mockGiftRepo->method('findById')->willReturn(['external_id' => 'gift_001', 'stock' => 10]);
        $this->mockGiftRepo->method('table')->willReturn('pw_owlroyalty_gifts');
        $this->mockRedemptionRepo->method('updateStatus')->willReturn(true);
        $this->mockDatabase->method('execute')->willReturn(1);

        $result = $this->service->processRedemption('biz1', 'royalty_001', '1', 'rejected', 'admin_001');

        $this->assertSame('rejected', $result['status']);
    }

    public function test_get_pending_count(): void
    {
        $this->mockRedemptionRepo->method('getPendingCount')->willReturn(5);

        $count = $this->service->getPendingCount('biz1', 'royalty_001');

        $this->assertSame(5, $count);
    }
}