<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Service;

use PrestoWorld\Modules\OwlRoyalty\Contracts\ProductCreditsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface;

/**
 * Calculate loyalty points based on ceiling price (original store owner's price)
 * to maintain fairness in dropshipping scenarios.
 */
final class PointsCalculator
{
    public const CALCULATION_MODE_RATE = 'rate';
    public const CALCULATION_MODE_FIXED = 'fixed';
    public const CALCULATION_MODE_HYBRID = 'hybrid';

    public const TRANSACTION_TYPE_EARN = 'earn';
    public const TRANSACTION_TYPE_PURCHASE = 'purchase';
    public const TRANSACTION_TYPE_REDEEM = 'redeem';
    public const TRANSACTION_TYPE_EXPIRE = 'expire';
    public const TRANSACTION_TYPE_ADJUST = 'adjust';

    public function __construct(
        private ProductCreditsRepositoryInterface $productCreditsRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
        private TransactionRepositoryInterface $transactionRepository,
    ) {
    }

    /**
     * Calculate points for a purchase based on product credits configuration.
     * Uses ceiling price (original store owner's price) for fairness.
     *
     * @param array<string, mixed> $royalty
     * @param array<string, mixed> $productCredits
     * @param array<string, mixed> $orderItem
     * @return array{points: int, calculation: string}
     */
    public function calculatePurchasePoints(
        array $royalty,
        array $productCredits,
        array $orderItem
    ): array {
        $calculationMode = (string) ($productCredits['calculation_mode'] ?? self::CALCULATION_MODE_RATE);
        $ceilingPrice = (int) ($productCredits['ceiling_price'] ?? 0);
        $pointsRate = (float) ($productCredits['points_rate'] ?? 0.01);
        $fixedPoints = (int) ($productCredits['fixed_points'] ?? 0);
        $quantity = (int) ($orderItem['quantity'] ?? 1);

        // Use ceiling price (original store owner's price) for calculation
        // This ensures dropshippers can't inflate points by marking up prices
        $basePrice = $ceilingPrice > 0 ? $ceilingPrice : (int) ($orderItem['unit_price'] ?? $orderItem['price'] ?? 0);

        $points = 0;
        $calculationDetails = [];

        switch ($calculationMode) {
            case self::CALCULATION_MODE_FIXED:
                $points = $fixedPoints * $quantity;
                $calculationDetails = [
                    'mode' => 'fixed',
                    'fixed_points_per_unit' => $fixedPoints,
                    'quantity' => $quantity,
                ];
                break;

            case self::CALCULATION_MODE_HYBRID:
                $ratePoints = (int) floor($basePrice * $pointsRate) * $quantity;
                $points = $ratePoints + ($fixedPoints * $quantity);
                $calculationDetails = [
                    'mode' => 'hybrid',
                    'ceiling_price' => $ceilingPrice,
                    'points_rate' => $pointsRate,
                    'fixed_points_per_unit' => $fixedPoints,
                    'quantity' => $quantity,
                    'rate_points' => $ratePoints,
                    'fixed_points' => $fixedPoints * $quantity,
                ];
                break;

            case self::CALCULATION_MODE_RATE:
            default:
                $points = (int) floor($basePrice * $pointsRate) * $quantity;
                $calculationDetails = [
                    'mode' => 'rate',
                    'ceiling_price' => $ceilingPrice,
                    'points_rate' => $pointsRate,
                    'quantity' => $quantity,
                    'base_price_used' => $basePrice,
                ];
                break;
        }

        // Apply royalty-level multiplier if configured
        $multiplier = (float) ($royalty['config']['points_multiplier'] ?? 1.0);
        if ($multiplier !== 1.0) {
            $points = (int) floor($points * $multiplier);
            $calculationDetails['multiplier'] = $multiplier;
            $calculationDetails['final_points'] = $points;
        }

        return [
            'points' => max(0, $points),
            'calculation' => json_encode($calculationDetails, JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * Award points to customer for a purchase across all linked BookPress sites.
     *
     * @param array<string, mixed> $royalty
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $orderItems
     * @param string $customerExternalId
     * @param string $customerName
     * @param string $customerMobile
     * @param string $customerEmail
     * @return array{total_points: int, items: array<int, array<string, mixed>>}
     */
    public function awardPurchasePoints(
        array $royalty,
        array $order,
        array $orderItems,
        string $customerExternalId,
        string $customerName = '',
        string $customerMobile = '',
        string $customerEmail = ''
    ): array {
        $businessId = (string) ($royalty['business_id'] ?? '');
        $royaltyExternalId = (string) ($royalty['external_id'] ?? '');

        $totalPoints = 0;
        $items = [];

        foreach ($orderItems as $item) {
            $productExternalId = (string) ($item['product_external_id'] ?? $item['sku'] ?? '');

            if ($productExternalId === '') {
                continue;
            }

            $productCredits = $this->productCreditsRepository->getCreditsForProduct(
                $businessId,
                $royaltyExternalId,
                $productExternalId
            );

            if ($productCredits === null || !($productCredits['is_active'] ?? false)) {
                // No credits configured for this product, skip
                continue;
            }

            $result = $this->calculatePurchasePoints($royalty, $productCredits, $item);
            $points = $result['points'];

            if ($points <= 0) {
                continue;
            }

            // Award points to customer
            $customerPoints = $this->customerPointsRepository->addPoints(
                $businessId,
                $royaltyExternalId,
                $customerExternalId,
                $points,
                $customerName,
                $customerMobile,
                $customerEmail
            );

            // Record transaction
            $this->transactionRepository->save($businessId, $royaltyExternalId, [
                'customer_external_id' => $customerExternalId,
                'type' => self::TRANSACTION_TYPE_PURCHASE,
                'points' => $points,
                'balance_before' => $customerPoints['current_points'] - $points,
                'balance_after' => $customerPoints['current_points'],
                'reference_type' => 'order',
                'reference_id' => (string) ($order['external_id'] ?? $order['id'] ?? ''),
                'description' => 'Tích điểm từ đơn hàng: ' . (string) ($order['code'] ?? ''),
                'meta' => [
                    'product_external_id' => $productExternalId,
                    'product_name' => (string) ($item['product_name'] ?? ''),
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'unit_price' => (int) ($item['unit_price'] ?? 0),
                    'calculation' => $result['calculation'],
                ],
            ]);

            $totalPoints += $points;
            $items[] = [
                'product_external_id' => $productExternalId,
                'product_name' => (string) ($item['product_name'] ?? ''),
                'points' => $points,
                'calculation' => $result['calculation'],
            ];
        }

        return [
            'total_points' => $totalPoints,
            'items' => $items,
        ];
    }

    /**
     * Deduct points for gift redemption.
     */
    public function redeemPoints(
        string $businessId,
        string $royaltyExternalId,
        string $customerExternalId,
        int $points,
        string $giftExternalId,
        string $giftTitle,
        string $description = ''
    ): array {
        $customerPoints = $this->customerPointsRepository->deductPoints(
            $businessId,
            $royaltyExternalId,
            $customerExternalId,
            $points
        );

        $this->transactionRepository->save($businessId, $royaltyExternalId, [
            'customer_external_id' => $customerExternalId,
            'type' => self::TRANSACTION_TYPE_REDEEM,
            'points' => -$points,
            'balance_before' => $customerPoints['current_points'] + $points,
            'balance_after' => $customerPoints['current_points'],
            'reference_type' => 'redemption',
            'reference_id' => $giftExternalId,
            'description' => $description ?: 'Đổi quà: ' . $giftTitle,
            'meta' => [
                'gift_external_id' => $giftExternalId,
                'gift_title' => $giftTitle,
            ],
        ]);

        return $customerPoints;
    }

    /**
     * Adjust points manually (admin action).
     */
    public function adjustPoints(
        string $businessId,
        string $royaltyExternalId,
        string $customerExternalId,
        int $points,
        string $reason,
        string $processedBy
    ): array {
        $isPositive = $points > 0;
        $type = $isPositive ? self::TRANSACTION_TYPE_ADJUST : self::TRANSACTION_TYPE_ADJUST;

        if ($isPositive) {
            $customerPoints = $this->customerPointsRepository->addPoints(
                $businessId,
                $royaltyExternalId,
                $customerExternalId,
                $points
            );
        } else {
            $customerPoints = $this->customerPointsRepository->deductPoints(
                $businessId,
                $royaltyExternalId,
                $customerExternalId,
                abs($points)
            );
        }

        $this->transactionRepository->save($businessId, $royaltyExternalId, [
            'customer_external_id' => $customerExternalId,
            'type' => $type,
            'points' => $points,
            'balance_before' => $customerPoints['current_points'] - $points,
            'balance_after' => $customerPoints['current_points'],
            'reference_type' => 'adjustment',
            'reference_id' => 'manual_' . time(),
            'description' => $reason,
            'meta' => [
                'processed_by' => $processedBy,
                'adjustment_type' => $isPositive ? 'add' : 'subtract',
            ],
        ]);

        return $customerPoints;
    }

    /**
     * Expire points (e.g., yearly expiry).
     */
    public function expirePoints(
        string $businessId,
        string $royaltyExternalId,
        string $customerExternalId,
        int $points,
        string $reason
    ): array {
        $customerPoints = $this->customerPointsRepository->deductPoints(
            $businessId,
            $royaltyExternalId,
            $customerExternalId,
            $points
        );

        $this->transactionRepository->save($businessId, $royaltyExternalId, [
            'customer_external_id' => $customerExternalId,
            'type' => self::TRANSACTION_TYPE_EXPIRE,
            'points' => -$points,
            'balance_before' => $customerPoints['current_points'] + $points,
            'balance_after' => $customerPoints['current_points'],
            'reference_type' => 'expiry',
            'reference_id' => 'expiry_' . time(),
            'description' => $reason,
            'meta' => [],
        ]);

        return $customerPoints;
    }
}