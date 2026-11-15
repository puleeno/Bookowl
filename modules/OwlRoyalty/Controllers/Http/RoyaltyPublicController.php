<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Controllers\Http;

use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Service\GiftService;
use Witals\Framework\Application;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public-facing controller for customer royalty pages.
 * Handles the customer-facing UI at /owlroyalty/{slug}/
 */
final class RoyaltyPublicController
{
    public function __construct(
        private Application $app,
        private RoyaltyRepositoryInterface $royaltyRepository,
        private GiftRepositoryInterface $giftRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
        private RedemptionRepositoryInterface $redemptionRepository,
        private RoyaltyContextResolver $contextResolver,
        private GiftService $giftService,
        private ?AuthContextInterface $auth = null,
    ) {
    }

    private function getUserId(Request $request): string
    {
        $payload = $this->auth?->getToken()?->getPayload();
        $payload = is_array($payload) ? $payload : [];

        // ModuleRouter::dispatch() bypasses AuthMiddleware, so AuthContext holds
        // no token even when the auth cookie is present. Fall back to loading the
        // cookie directly (same as AbstractSiteController::authorize()).
        if (($payload['user_id'] ?? '') === '') {
            $tokenId = $request->cookie('token');
            if ($tokenId !== null) {
                $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $tokenStorage->load($tokenId);
                if ($token !== null && is_array($loaded = $token->getPayload())) {
                    $payload = $loaded;
                }
            }
        }

        return trim((string) ($payload['user_id'] ?? ''));
    }

    public function handle(Request $request): Response
    {
        $method = $request->method();
        $path = $request->path();
        $pathParts = array_filter(explode('/', trim($path, '/')));

        // /owlroyalty/{slug}
        // /owlroyalty/{slug}/dashboard
        // /owlroyalty/{slug}/gifts
        // /owlroyalty/{slug}/redemptions
        // /owlroyalty/{slug}/history

        if (count($pathParts) < 2 || $pathParts[0] !== 'owlroyalty') {
            return Response::json(['error' => 'Not found'], 404);
        }

        $slug = $pathParts[1] ?? '';
        $action = $pathParts[2] ?? 'home';

        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $context = $this->contextResolver->resolveBySlug($slug);

        if ($context === null) {
            return Response::json(['error' => 'Royalty not found'], 404);
        }

        $royalty = $context['royalty'];
        $royaltyExternalId = (string) ($royalty['external_id'] ?? '');

        // Check if royalty is active
        if (!($royalty['is_active'] ?? false)) {
            return Response::json(['error' => 'Royalty is not active'], 403);
        }

        $userId = $this->getUserId($request);
        $customerExternalId = $userId; // Assuming user_id maps to customer_external_id

        switch ($action) {
            case 'home':
            case '':
                return $this->handleHome($royalty, $royaltyExternalId, $customerExternalId);
            case 'dashboard':
                return $this->handleDashboard($royalty, $royaltyExternalId, $customerExternalId);
            case 'gifts':
                return $this->handleGifts($royalty, $royaltyExternalId, $customerExternalId);
            case 'redemptions':
                return $this->handleRedemptions($royalty, $royaltyExternalId, $customerExternalId);
            case 'history':
                return $this->handleHistory($royalty, $royaltyExternalId, $customerExternalId);
            default:
                return Response::json(['error' => 'Not found'], 404);
        }
    }

    private function handleHome(array $royalty, string $royaltyExternalId, string $customerExternalId): Response
    {
        $businessId = (string) ($royalty['business_id'] ?? '');

        // Get customer points if logged in
        $customerPoints = null;
        if ($customerExternalId !== '') {
            $customerPoints = $this->customerPointsRepository->getCustomerBalance($businessId, $royaltyExternalId, $customerExternalId);
        }

        // Get featured gifts (active, low points cost)
        $gifts = $this->giftRepository->findByRoyalty($businessId, $royaltyExternalId, true);
        $featuredGifts = array_slice($gifts, 0, 6);

        // Get linked sites count
        // This would come from LinkedSiteRepository

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'description' => $royalty['description'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
                'currency_symbol' => $royalty['currency_symbol'] ?? '🪙',
                'points_per_currency' => $royalty['points_per_currency'] ?? 1000,
                'min_redemption_points' => $royalty['min_redemption_points'] ?? 1000,
            ],
            'customer_points' => $customerPoints,
            'featured_gifts' => $featuredGifts,
            'stats' => [
                'total_gifts' => count($gifts),
            ],
        ]);
    }

    private function handleDashboard(array $royalty, string $royaltyExternalId, string $customerExternalId): Response
    {
        $businessId = (string) ($royalty['business_id'] ?? '');

        if ($customerExternalId === '') {
            return Response::json(['error' => 'Authentication required'], 401);
        }

        $customerPoints = $this->customerPointsRepository->getCustomerBalance($businessId, $royaltyExternalId, $customerExternalId);

        if ($customerPoints === null) {
            return Response::json(['error' => 'Customer not found in royalty system'], 404);
        }

        // Get available gifts
        $availableGifts = $this->giftService->getAvailableGifts($businessId, $royaltyExternalId, $customerExternalId);

        // Get redemption history
        $redemptions = $this->redemptionRepository->getCustomerRedemptions($businessId, $royaltyExternalId, $customerExternalId);

        // Get recent transactions
        $transactions = $this->app->make(\PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface::class)
            ->findByCustomer($businessId, $royaltyExternalId, $customerExternalId, 0, 20);

        // Tier info
        $tierLabels = [
            'bronze' => ['label' => 'Đồng', 'color' => '#CD7F32', 'icon' => '🥉'],
            'silver' => ['label' => 'Bạc', 'color' => '#C0C0C0', 'icon' => '🥈'],
            'gold' => ['label' => 'Vàng', 'color' => '#FFD700', 'icon' => '🥇'],
            'platinum' => ['label' => 'Bạch Kim', 'color' => '#E5E4E2', 'icon' => '💎'],
            'diamond' => ['label' => 'Kim Cương', 'color' => '#B9F2FF', 'icon' => '💠'],
        ];

        $tier = $customerPoints['tier'] ?? 'bronze';
        $tierInfo = $tierLabels[$tier] ?? $tierLabels['bronze'];

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
                'currency_symbol' => $royalty['currency_symbol'] ?? '🪙',
            ],
            'customer' => [
                'points' => $customerPoints['current_points'],
                'lifetime_earned' => $customerPoints['lifetime_earned'],
                'lifetime_redeemed' => $customerPoints['lifetime_redeemed'],
                'tier' => $tier,
                'tier_label' => $tierInfo['label'],
                'tier_color' => $tierInfo['color'],
                'tier_icon' => $tierInfo['icon'],
            ],
            'available_gifts' => $availableGifts,
            'redemptions' => $redemptions,
            'recent_transactions' => $transactions['items'],
        ]);
    }

    private function handleGifts(array $royalty, string $royaltyExternalId, string $customerExternalId): Response
    {
        $businessId = (string) ($royalty['business_id'] ?? '');

        $filters = [];
        $offset = 0;
        $size = 50;

        $result = $this->giftRepository->search($businessId, $royaltyExternalId, $filters, $offset, $size, ['sort_order' => 'ASC', 'points_cost' => 'ASC']);

        $customerPoints = null;
        if ($customerExternalId !== '') {
            $customerPoints = $this->customerPointsRepository->getCustomerBalance($businessId, $royaltyExternalId, $customerExternalId);
        }

        // Add can_redeem flag for each gift
        foreach ($result['items'] as &$gift) {
            $gift['can_redeem'] = $customerPoints !== null
                && (int) $customerPoints['current_points'] >= (int) ($gift['points_cost'] ?? 0)
                && ($gift['is_active'] ?? false);

            if ($customerPoints !== null) {
                $gift['points_shortfall'] = max(0, (int) ($gift['points_cost'] ?? 0) - (int) $customerPoints['current_points']);
            }
        }

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
                'currency_symbol' => $royalty['currency_symbol'] ?? '🪙',
            ],
            'customer_points' => $customerPoints,
            'gifts' => $result,
        ]);
    }

    private function handleRedemptions(array $royalty, string $royaltyExternalId, string $customerExternalId): Response
    {
        $businessId = (string) ($royalty['business_id'] ?? '');

        if ($customerExternalId === '') {
            return Response::json(['error' => 'Authentication required'], 401);
        }

        $redemptions = $this->redemptionRepository->getCustomerRedemptions($businessId, $royaltyExternalId, $customerExternalId);

        $statusLabels = [
            'pending' => ['label' => 'Chờ xử lý', 'color' => '#F59E0B'],
            'confirmed' => ['label' => 'Đã xác nhận', 'color' => '#3B82F6'],
            'shipped' => ['label' => 'Đang giao', 'color' => '#8B5CF6'],
            'delivered' => ['label' => 'Đã nhận', 'color' => '#10B981'],
            'cancelled' => ['label' => 'Đã hủy', 'color' => '#EF4444'],
            'rejected' => ['label' => 'Từ chối', 'color' => '#EF4444'],
        ];

        foreach ($redemptions as &$redemption) {
            $status = $redemption['status'] ?? 'pending';
            $redemption['status_label'] = $statusLabels[$status]['label'] ?? $status;
            $redemption['status_color'] = $statusLabels[$status]['color'] ?? '#6B7280';
        }

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
            ],
            'redemptions' => $redemptions,
        ]);
    }

    private function handleHistory(array $royalty, string $royaltyExternalId, string $customerExternalId): Response
    {
        $businessId = (string) ($royalty['business_id'] ?? '');

        if ($customerExternalId === '') {
            return Response::json(['error' => 'Authentication required'], 401);
        }

        $transactions = $this->app->make(\PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface::class)
            ->findByCustomer($businessId, $royaltyExternalId, $customerExternalId, 0, 100);

        $typeLabels = [
            'earn' => ['label' => 'Tích điểm', 'color' => '#10B981', 'icon' => '➕'],
            'purchase' => ['label' => 'Mua hàng', 'color' => '#3B82F6', 'icon' => '🛒'],
            'redeem' => ['label' => 'Đổi quà', 'color' => '#F59E0B', 'icon' => '🎁'],
            'expire' => ['label' => 'Hết hạn', 'color' => '#EF4444', 'icon' => '⏰'],
            'adjust' => ['label' => 'Điều chỉnh', 'color' => '#8B5CF6', 'icon' => '⚖️'],
        ];

        foreach ($transactions['items'] as &$txn) {
            $type = $txn['type'] ?? '';
            $txn['type_label'] = $typeLabels[$type]['label'] ?? $type;
            $txn['type_color'] = $typeLabels[$type]['color'] ?? '#6B7280';
            $txn['type_icon'] = $typeLabels[$type]['icon'] ?? '📝';
        }

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
                'currency_symbol' => $royalty['currency_symbol'] ?? '🪙',
            ],
            'transactions' => $transactions,
        ]);
    }
}