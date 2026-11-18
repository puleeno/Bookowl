<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Controllers\Http;

use PrestoWorld\Modules\OwlRoyalty\Service\ApiPath;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\ProductCreditsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Service\GiftService;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Application;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Dashboard controller for OwlRoyalty admin interface.
 * Provides aggregated data for the dashboard SPA.
 */
final class RoyaltyDashboardController
{
    public function __construct(
        private Application $app,
        private RoyaltyRepositoryInterface $royaltyRepository,
        private GiftRepositoryInterface $giftRepository,
        private LinkedSiteRepositoryInterface $linkedSiteRepository,
        private ProductCreditsRepositoryInterface $productCreditsRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
        private RedemptionRepositoryInterface $redemptionRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private RoyaltyContextResolver $contextResolver,
        private GiftService $giftService,
        private SubsiteRepositoryInterface $subsiteRepository,
        private StoreRepositoryInterface $storeRepository,
        private SiteContextResolver $siteContextResolver,
        private ?AuthContextInterface $auth = null,
    ) {
    }

    private function getUserId(Request $request): string
    {
        $payload = $this->resolvePayload($request);

        return trim((string) ($payload['user_id'] ?? ''));
    }

    /**
     * ModuleRouter::dispatch() bypasses AuthMiddleware, so AuthContext holds no
     * token — and the request 'payload' attribute is never set — even when the
     * auth cookie is present. Fall back to loading the cookie directly (same as
     * AbstractSiteController::authorize()).
     *
     * @return array<string, mixed>
     */
    private function resolvePayload(Request $request): array
    {
        $payload = $this->auth?->getToken()?->getPayload();
        $payload = is_array($payload) ? $payload : [];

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

        return $payload;
    }

    public function handle(Request $request, ?string $siteId = null): Response
    {
        $method = $request->method();
        $path = $request->path();
        $pathParts = ApiPath::canonicalSegments($path);

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'dashboard', 'site'])) {
            return $this->handleSiteDashboard($request, $pathParts, $siteId);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'dashboard', 'stats'])) {
            return $this->handleStats($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'dashboard', 'royalties'])) {
            return $this->handleDashboardRoyalties($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'dashboard', 'available-subsites'])) {
            return $this->handleAvailableSubsites($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'dashboard', 'available-products'])) {
            return $this->handleAvailableProducts($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'dashboard'])) {
            return $this->handleDashboard($request, $pathParts);
        }

        return Response::json(['error' => 'Not found'], 404);
    }

    private function handleDashboard(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/dashboard
        if ($method === 'GET' && count($pathParts) === 3) {
            $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

            // Get royalties owned by user
            $royalties = $this->royaltyRepository->findByOwnerId($businessId, $userId);

            $result = [
                'royalties' => [],
                'summary' => [
                    'total_royalties' => 0,
                    'active_royalties' => 0,
                    'total_linked_sites' => 0,
                    'total_customers' => 0,
                    'total_points_issued' => 0,
                    'total_points_redeemed' => 0,
                    'pending_redemptions' => 0,
                ],
            ];

            if ($royalties === null) {
                return Response::json($result);
            }

            $royalties = [$royalties];
            $result['summary']['total_royalties'] = count($royalties);

            foreach ($royalties as $royalty) {
                $royaltyExternalId = (string) ($royalty['external_id'] ?? '');
                $isActive = (bool) ($royalty['is_active'] ?? false);

                if ($isActive) {
                    $result['summary']['active_royalties']++;
                }

                // Linked sites
                $linkedSites = $this->linkedSiteRepository->getActiveLinkedSites($businessId, $royaltyExternalId);
                $result['summary']['total_linked_sites'] += count($linkedSites);

                // Customers and points summary
                $customerResult = $this->customerPointsRepository->search($businessId, $royaltyExternalId, [], 0, 1);
                $result['summary']['total_customers'] += $customerResult['total'];

                $txnSummary = $this->transactionRepository->getSummary($businessId, $royaltyExternalId, 0, time());
                $result['summary']['total_points_issued'] += $txnSummary['earned'] ?? 0;
                $result['summary']['total_points_redeemed'] += $txnSummary['redeemed'] ?? 0;

                $pendingCount = $this->redemptionRepository->getPendingCount($businessId, $royaltyExternalId);
                $result['summary']['pending_redemptions'] += $pendingCount;

                $result['royalties'][] = array_merge($royalty, [
                    'linked_sites_count' => count($linkedSites),
                    'customers_count' => $customerResult['total'],
                    'points_issued' => $txnSummary['earned'] ?? 0,
                    'points_redeemed' => $txnSummary['redeemed'] ?? 0,
                    'pending_redemptions' => $pendingCount,
                ]);
            }

            return Response::json($result);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleStats(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/dashboard/stats?royalty_external_id=xxx&from=xxx&to=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');
            $from = (int) ($request->query('from', strtotime('-30 days')));
            $to = (int) ($request->query('to', time()));

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
            if ($royalty === null) {
                return Response::json(['error' => 'Royalty not found'], 404);
            }

            // Transaction summary
            $txnSummary = $this->transactionRepository->getSummary($businessId, $royaltyExternalId, $from, $to);

            // Redemption stats
            $redemptionStats = $this->getRedemptionStats($businessId, $royaltyExternalId, $from, $to);

            // Top customers
            $leaderboard = $this->customerPointsRepository->getLeaderboard($businessId, $royaltyExternalId, 10);

            // Linked sites stats
            $linkedSites = $this->linkedSiteRepository->getActiveLinkedSites($businessId, $royaltyExternalId);

            // Points trend (daily for the period)
            $pointsTrend = $this->getPointsTrend($businessId, $royaltyExternalId, $from, $to);

            // All-time summary for the console overview widget (the period
            // figures above are window-scoped, the widget shows lifetime state).
            $customers = $this->customerPointsRepository->search($businessId, $royaltyExternalId, [], 0, 1);
            $allTime = $this->transactionRepository->getSummary($businessId, $royaltyExternalId, 0, time());

            return Response::json([
                'royalty' => $royalty,
                'period' => ['from' => $from, 'to' => $to],
                'summary' => [
                    'customers' => (int) ($customers['total'] ?? 0),
                    'points_issued' => (int) ($allTime['earned'] ?? 0),
                    'points_redeemed' => (int) ($allTime['redeemed'] ?? 0),
                    'pending_redemptions' => $this->redemptionRepository->getPendingCount($businessId, $royaltyExternalId),
                    'linked_sites' => count($linkedSites),
                ],
                'transactions' => $txnSummary,
                'redemptions' => $redemptionStats,
                'top_customers' => $leaderboard,
                'linked_sites' => $linkedSites,
                'points_trend' => $pointsTrend,
            ]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleDashboardRoyalties(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // GET /api/owlroyalty/dashboard/royalties
        if ($method === 'GET' && count($pathParts) === 4) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
            if ($royalty === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            // Get linked sites with subsite details
            $linkedSites = $this->linkedSiteRepository->findByRoyalty($businessId, $royaltyExternalId);
            $linkedSitesWithDetails = [];

            foreach ($linkedSites as $linkedSite) {
                $subsiteId = (string) ($linkedSite['bookpress_subsite_id'] ?? '');
                $subsite = $this->subsiteRepository->findBySiteId($businessId, $subsiteId);

                $linkedSitesWithDetails[] = array_merge($linkedSite, [
                    'subsite' => $subsite,
                ]);
            }

            // Get gifts
            $gifts = $this->giftRepository->findByRoyalty($businessId, $royaltyExternalId);

            // Get product credits
            $productCredits = $this->productCreditsRepository->findByRoyalty($businessId, $royaltyExternalId);

            // Get recent redemptions
            $redemptions = $this->redemptionRepository->findByRoyalty($businessId, $royaltyExternalId, 0, 20);

            return Response::json([
                'royalty' => $royalty,
                'linked_sites' => $linkedSitesWithDetails,
                'gifts' => $gifts,
                'product_credits' => $productCredits,
                'recent_redemptions' => $redemptions['items'],
            ]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleAvailableSubsites(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // GET /api/owlroyalty/dashboard/available-subsites?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            // Get already linked subsites
            $linkedSites = $this->linkedSiteRepository->findByRoyalty($businessId, $royaltyExternalId);
            $linkedSubsiteIds = array_column($linkedSites, 'bookpress_subsite_id');

            // Get user's stores
            $stores = $this->storeRepository->search($businessId, ['owner_id' => $userId], 0, 100);
            $storeIds = array_column($stores['items'], 'external_id');

            // Get subsites for user's stores that are not yet linked
            $allSubsites = [];
            foreach ($storeIds as $storeId) {
                $subsites = $this->subsiteRepository->search($businessId, ['store_id' => $storeId], 0, 100);
                foreach ($subsites['items'] as $subsite) {
                    $subsiteId = (string) ($subsite['subsite_id'] ?? '');
                    if (!in_array($subsiteId, $linkedSubsiteIds, true)) {
                        $allSubsites[] = $subsite;
                    }
                }
            }

            return Response::json(['subsites' => $allSubsites]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleAvailableProducts(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // GET /api/owlroyalty/dashboard/available-products?royalty_external_id=xxx&subsite_id=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');
            $subsiteId = (string) $request->query('subsite_id', '');

            if ($royaltyExternalId === '' || $subsiteId === '') {
                return Response::json(['error' => 'royalty_external_id and subsite_id required'], 400);
            }

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            // Get already configured products
            $existingCredits = $this->productCreditsRepository->findBySubsite($businessId, $royaltyExternalId, $subsiteId);
            $existingProductIds = array_column($existingCredits, 'product_external_id');

            // Get products from the subsite's store
            $subsite = $this->subsiteRepository->findBySiteId($businessId, $subsiteId);
            if ($subsite === null) {
                return Response::json(['error' => 'Subsite not found'], 404);
            }

            $storeId = (string) ($subsite['store_id'] ?? '');
            $store = $this->storeRepository->findById($businessId, $storeId);
            if ($store === null) {
                return Response::json(['error' => 'Store not found'], 404);
            }

            // Get products from BookPress product repository
            // This would typically use the ProductRepositoryInterface
            // For now, return empty - the frontend can fetch products separately
            // and we just return the existing credits config
            return Response::json([
                'existing_credits' => $existingCredits,
                'store' => $store,
                'subsite' => $subsite,
            ]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function getRedemptionStats(string $businessId, string $royaltyExternalId, int $from, int $to): array
    {
        $filters = [
            'from_date' => $from,
            'to_date' => $to,
        ];

        $pending = $this->redemptionRepository->search($businessId, $royaltyExternalId, array_merge($filters, ['status' => 'pending']), 0, 1);
        $confirmed = $this->redemptionRepository->search($businessId, $royaltyExternalId, array_merge($filters, ['status' => 'confirmed']), 0, 1);
        $shipped = $this->redemptionRepository->search($businessId, $royaltyExternalId, array_merge($filters, ['status' => 'shipped']), 0, 1);
        $delivered = $this->redemptionRepository->search($businessId, $royaltyExternalId, array_merge($filters, ['status' => 'delivered']), 0, 1);
        $cancelled = $this->redemptionRepository->search($businessId, $royaltyExternalId, array_merge($filters, ['status' => 'cancelled']), 0, 1);
        $rejected = $this->redemptionRepository->search($businessId, $royaltyExternalId, array_merge($filters, ['status' => 'rejected']), 0, 1);

        $totalPointsSpent = $this->redemptionRepository->search($businessId, $royaltyExternalId, $filters, 0, 1000);
        $pointsSpent = 0;
        foreach ($totalPointsSpent['items'] as $redemption) {
            $pointsSpent += (int) ($redemption['points_spent'] ?? 0);
        }

        return [
            'by_status' => [
                'pending' => $pending['total'],
                'confirmed' => $confirmed['total'],
                'shipped' => $shipped['total'],
                'delivered' => $delivered['total'],
                'cancelled' => $cancelled['total'],
                'rejected' => $rejected['total'],
            ],
            'total_redemptions' => $pending['total'] + $confirmed['total'] + $shipped['total'] + $delivered['total'] + $cancelled['total'] + $rejected['total'],
            'total_points_spent' => $pointsSpent,
        ];
    }

    private function getPointsTrend(string $businessId, string $royaltyExternalId, int $from, int $to): array
    {
        // Get daily points earned/redeemed for the period
        // This is a simplified version - in production you'd want a proper time-series query
        $days = max(1, (int) ceil(($to - $from) / 86400));
        $trend = [];

        for ($i = 0; $i < $days; $i++) {
            $dayStart = $from + ($i * 86400);
            $dayEnd = min($dayStart + 86400 - 1, $to);

            $summary = $this->transactionRepository->getSummary($businessId, $royaltyExternalId, $dayStart, $dayEnd);

            $trend[] = [
                'date' => $dayStart,
                'earned' => $summary['earned'] ?? 0,
                'redeemed' => $summary['redeemed'] ?? 0,
                'net' => ($summary['earned'] ?? 0) - ($summary['redeemed'] ?? 0),
            ];
        }

        return $trend;
    }

    private function handleSiteDashboard(Request $request, array $pathParts, ?string $siteId = null): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // GET /api/owlroyalty/dashboard/site/{siteId}
        // Use route parameter if available, otherwise extract from path
        if ($siteId === null && count($pathParts) === 5) {
            $siteId = $pathParts[4];
        }

        if ($siteId === null) {
            return Response::json(['error' => 'Site ID required'], 400);
        }

        if ($method !== 'GET') {
            return Response::json(['error' => 'Method not allowed'], 405);
        }

        // Resolve the sub-site through the shared BookPress context resolver:
        // it looks the row up without a business_id filter (the config value
        // may be empty while rows carry their own), then reads business_id and
        // the store from the row itself.
        $context = $this->siteContextResolver->resolve($siteId);
        if ($context === null) {
            return Response::json(['error' => 'Subsite not found'], 404);
        }

        $subsite = $context['subsite'];
        $store = $context['store'];

        // Check if user owns the store or has root/admin access
        $isOwner = (string) ($store['owner_id'] ?? '') === $userId;
        $isRoot = \PrestoWorld\Modules\BookPress\Support\BookPressAccess::isRootUser($this->resolvePayload($request));

        if (!$isOwner && !$isRoot) {
            // Also check if user has owlroyalty view permission for the linked royalty
            $linkedSite = $this->linkedSiteRepository->findBySubsite($businessId, $siteId);
            if ($linkedSite === null) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $royaltyExternalId = (string) ($linkedSite['royalty_external_id'] ?? '');
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }
        }

        // Get linked site and royalty
        $linkedSite = $this->linkedSiteRepository->findBySubsite($businessId, $siteId);
        if ($linkedSite === null || ($linkedSite['status'] ?? 'pending') !== 'active') {
            return Response::json(['error' => 'No active royalty linked to this subsite'], 404);
        }

        $royaltyExternalId = (string) ($linkedSite['royalty_external_id'] ?? '');
        $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
        if ($royalty === null) {
            return Response::json(['error' => 'Royalty not found'], 404);
        }

        // Get gifts
        $gifts = $this->giftRepository->findByRoyalty($businessId, $royaltyExternalId, true);

        // Get customers
        $customers = $this->customerPointsRepository->search($businessId, $royaltyExternalId, [], 0, 100);

        // Get pending redemptions count
        $pendingRedemptions = $this->redemptionRepository->getPendingCount($businessId, $royaltyExternalId);

        // Get points stats
        $pointsStats = $this->transactionRepository->getSummary($businessId, $royaltyExternalId, 0, time());

        return Response::json([
            'royalty' => $royalty,
            'subsite' => $subsite,
            'store' => $store,
            'gifts_count' => count($gifts),
            'customers_count' => $customers['total'] ?? 0,
            'pending_redemptions' => $pendingRedemptions,
            'points_issued' => $pointsStats['total_earned'] ?? 0,
            'points_redeemed' => $pointsStats['total_redeemed'] ?? 0,
        ]);
    }

    private function matchPath(array $pathParts, array $expected): bool
    {
        if (count($pathParts) < count($expected)) {
            return false;
        }

        foreach ($expected as $i => $part) {
            if ($pathParts[$i] !== $part) {
                return false;
            }
        }

        return true;
    }
}