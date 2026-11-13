<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Service;

use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\PointsCalculator;

/**
 * Service for managing gifts and redemptions.
 */
class GiftService
{
    public const GIFT_TYPE_PHYSICAL = 'physical';
    public const GIFT_TYPE_DIGITAL = 'digital';
    public const GIFT_TYPE_VOUCHER = 'voucher';
    public const GIFT_TYPE_EXPERIENCE = 'experience';

    public const REDEMPTION_STATUS_PENDING = 'pending';
    public const REDEMPTION_STATUS_CONFIRMED = 'confirmed';
    public const REDEMPTION_STATUS_SHIPPED = 'shipped';
    public const REDEMPTION_STATUS_DELIVERED = 'delivered';
    public const REDEMPTION_STATUS_CANCELLED = 'cancelled';
    public const REDEMPTION_STATUS_REJECTED = 'rejected';

    public function __construct(
        private GiftRepositoryInterface $giftRepository,
        private RedemptionRepositoryInterface $redemptionRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
        private PointsCalculator $pointsCalculator,
        private \Cycle\Database\DatabaseInterface $database,
    ) {
    }

    /**
     * Get available gifts for a customer based on their points balance.
     */
    public function getAvailableGifts(
        string $businessId,
        string $royaltyExternalId,
        string $customerExternalId
    ): array {
        $customerPoints = $this->customerPointsRepository->getCustomerBalance(
            $businessId,
            $royaltyExternalId,
            $customerExternalId
        );

        if ($customerPoints === null) {
            return [];
        }

        $gifts = $this->giftRepository->getAvailableGifts(
            $businessId,
            $royaltyExternalId,
            (int) $customerPoints['current_points']
        );

        // Add redemption eligibility info
        foreach ($gifts as &$gift) {
            $gift['can_redeem'] = true;
            $gift['points_shortfall'] = max(0, (int) $gift['points_cost'] - (int) $customerPoints['current_points']);
            $gift['max_redeemable'] = (int) $gift['max_per_customer'];

            // Check if customer already redeemed this gift
            $redemptions = $this->redemptionRepository->getCustomerRedemptions(
                $businessId,
                $royaltyExternalId,
                $customerExternalId
            );

            $alreadyRedeemed = 0;
            foreach ($redemptions as $redemption) {
                if (($redemption['gift_external_id'] ?? '') === ($gift['external_id'] ?? '')
                    && in_array($redemption['status'] ?? '', [self::REDEMPTION_STATUS_PENDING, self::REDEMPTION_STATUS_CONFIRMED, self::REDEMPTION_STATUS_SHIPPED, self::REDEMPTION_STATUS_DELIVERED], true)) {
                    $alreadyRedeemed += (int) ($redemption['quantity'] ?? 1);
                }
            }

            $gift['already_redeemed'] = $alreadyRedeemed;
            $gift['remaining_quota'] = max(0, (int) $gift['max_per_customer'] - $alreadyRedeemed);
            $gift['can_redeem'] = $gift['can_redeem'] && $gift['remaining_quota'] > 0;
        }

        return $gifts;
    }

    /**
     * Create a redemption request.
     */
    public function createRedemption(
        string $businessId,
        string $royaltyExternalId,
        string $customerExternalId,
        string $giftExternalId,
        int $quantity = 1,
        array $shippingInfo = []
    ): array {
        // Get gift details
        $gift = $this->giftRepository->findById($businessId, $royaltyExternalId, $giftExternalId);
        if ($gift === null) {
            throw new \RuntimeException('Gift not found');
        }

        if (!($gift['is_active'] ?? false)) {
            throw new \RuntimeException('Gift is not available');
        }

        // Check stock
        $stock = (int) ($gift['stock'] ?? -1);
        if ($stock !== -1 && $stock < $quantity) {
            throw new \RuntimeException('Insufficient stock');
        }

        // Check customer points
        $customerPoints = $this->customerPointsRepository->getCustomerBalance(
            $businessId,
            $royaltyExternalId,
            $customerExternalId
        );

        if ($customerPoints === null) {
            throw new \RuntimeException('Customer not found in royalty system');
        }

        $totalPointsCost = (int) ($gift['points_cost'] ?? 0) * $quantity;
        if ((int) $customerPoints['current_points'] < $totalPointsCost) {
            throw new \RuntimeException('Insufficient points');
        }

        // Check max per customer
        $maxPerCustomer = (int) ($gift['max_per_customer'] ?? 1);
        $redemptions = $this->redemptionRepository->getCustomerRedemptions(
            $businessId,
            $royaltyExternalId,
            $customerExternalId
        );

        $alreadyRedeemed = 0;
        foreach ($redemptions as $redemption) {
            if (($redemption['gift_external_id'] ?? '') === $giftExternalId
                && in_array($redemption['status'] ?? '', [self::REDEMPTION_STATUS_PENDING, self::REDEMPTION_STATUS_CONFIRMED, self::REDEMPTION_STATUS_SHIPPED, self::REDEMPTION_STATUS_DELIVERED], true)) {
                $alreadyRedeemed += (int) ($redemption['quantity'] ?? 1);
            }
        }

        if ($alreadyRedeemed + $quantity > $maxPerCustomer) {
            throw new \RuntimeException('Exceeds maximum redemption limit per customer');
        }

        // Check availability dates
        $now = time();
        if (!empty($gift['available_from']) && (int) $gift['available_from'] > $now) {
            throw new \RuntimeException('Gift is not yet available');
        }

        if (!empty($gift['available_until']) && (int) $gift['available_until'] < $now) {
            throw new \RuntimeException('Gift is no longer available');
        }

        // Deduct points
        $this->pointsCalculator->redeemPoints(
            $businessId,
            $royaltyExternalId,
            $customerExternalId,
            $totalPointsCost,
            $giftExternalId,
            (string) ($gift['title'] ?? ''),
            'Đổi quà: ' . (string) ($gift['title'] ?? '') . ' x' . $quantity
        );

        // Reduce stock
        if ($stock !== -1) {
            $this->giftRepository->updateStock($businessId, $royaltyExternalId, $giftExternalId, $quantity);
        }

        // Create redemption record
        $redemption = $this->redemptionRepository->save($businessId, $royaltyExternalId, [
            'customer_external_id' => $customerExternalId,
            'gift_external_id' => $giftExternalId,
            'gift_title' => (string) ($gift['title'] ?? ''),
            'points_spent' => $totalPointsCost,
            'quantity' => $quantity,
            'status' => self::REDEMPTION_STATUS_PENDING,
            'shipping_name' => $shippingInfo['name'] ?? null,
            'shipping_mobile' => $shippingInfo['mobile'] ?? null,
            'shipping_address' => $shippingInfo['address'] ?? null,
            'shipping_note' => $shippingInfo['note'] ?? null,
            'meta' => $shippingInfo['meta'] ?? [],
        ]);

        return $redemption;
    }

    /**
     * Process redemption (confirm, ship, deliver).
     */
    public function processRedemption(
        string $businessId,
        string $royaltyExternalId,
        string $redemptionId,
        string $newStatus,
        string $processedBy,
        array $meta = []
    ): array {
        $redemption = $this->redemptionRepository->findById($businessId, $redemptionId);
        if ($redemption === null) {
            throw new \RuntimeException('Redemption not found');
        }

        $validTransitions = [
            self::REDEMPTION_STATUS_PENDING => [self::REDEMPTION_STATUS_CONFIRMED, self::REDEMPTION_STATUS_REJECTED, self::REDEMPTION_STATUS_CANCELLED],
            self::REDEMPTION_STATUS_CONFIRMED => [self::REDEMPTION_STATUS_SHIPPED, self::REDEMPTION_STATUS_CANCELLED, self::REDEMPTION_STATUS_REJECTED],
            self::REDEMPTION_STATUS_SHIPPED => [self::REDEMPTION_STATUS_DELIVERED, self::REDEMPTION_STATUS_CANCELLED],
            self::REDEMPTION_STATUS_DELIVERED => [],
            self::REDEMPTION_STATUS_CANCELLED => [],
            self::REDEMPTION_STATUS_REJECTED => [],
        ];

        $currentStatus = (string) ($redemption['status'] ?? self::REDEMPTION_STATUS_PENDING);
        if (!in_array($newStatus, $validTransitions[$currentStatus] ?? [], true)) {
            throw new \RuntimeException("Invalid status transition from {$currentStatus} to {$newStatus}");
        }

        // If cancelling or rejecting, refund points
        if (in_array($newStatus, [self::REDEMPTION_STATUS_CANCELLED, self::REDEMPTION_STATUS_REJECTED], true)
            && in_array($currentStatus, [self::REDEMPTION_STATUS_PENDING, self::REDEMPTION_STATUS_CONFIRMED], true)) {

            $customerExternalId = (string) ($redemption['customer_external_id'] ?? '');
            $pointsSpent = (int) ($redemption['points_spent'] ?? 0);

            if ($pointsSpent > 0 && $customerExternalId !== '') {
                $this->customerPointsRepository->addPoints(
                    $businessId,
                    $royaltyExternalId,
                    $customerExternalId,
                    $pointsSpent
                );

                $this->pointsCalculator->adjustPoints(
                    $businessId,
                    $royaltyExternalId,
                    $customerExternalId,
                    $pointsSpent,
                    'Hoàn trả điểm do hủy đổi quà: ' . (string) ($redemption['gift_title'] ?? ''),
                    $processedBy
                );
            }

            // Restore stock
            $giftExternalId = (string) ($redemption['gift_external_id'] ?? '');
            $quantity = (int) ($redemption['quantity'] ?? 1);
            if ($giftExternalId !== '') {
                $gift = $this->giftRepository->findById($businessId, $royaltyExternalId, $giftExternalId);
                if ($gift !== null && (int) ($gift['stock'] ?? -1) !== -1) {
                    // Restore stock by adding back (negative quantity)
                    $this->database->execute(
                        'UPDATE ' . $this->giftRepository->table('owlroyalty_gifts')
                        . ' SET stock = stock + ?, updated_at = ?'
                        . ' WHERE business_id = ? AND royalty_external_id = ? AND external_id = ?',
                        [$quantity, time(), $businessId, $royaltyExternalId, $giftExternalId]
                    );
                }
            }
        }

        $this->redemptionRepository->updateStatus($businessId, $redemptionId, $newStatus, $processedBy, $meta);

        return $this->redemptionRepository->findById($businessId, $redemptionId) ?? $redemption;
    }

    /**
     * Get redemption history for a customer.
     */
    public function getCustomerRedemptions(
        string $businessId,
        string $royaltyExternalId,
        string $customerExternalId
    ): array {
        return $this->redemptionRepository->getCustomerRedemptions(
            $businessId,
            $royaltyExternalId,
            $customerExternalId
        );
    }

    /**
     * Get all redemptions for admin dashboard.
     */
    public function getRedemptions(
        string $businessId,
        string $royaltyExternalId,
        array $filters = [],
        int $offset = 0,
        int $size = 20,
        array $sort = []
    ): array {
        return $this->redemptionRepository->search(
            $businessId,
            $royaltyExternalId,
            $filters,
            $offset,
            $size,
            $sort
        );
    }

    /**
     * Get pending redemptions count.
     */
    public function getPendingCount(string $businessId, string $royaltyExternalId): int
    {
        return $this->redemptionRepository->getPendingCount($businessId, $royaltyExternalId);
    }
}