<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Controllers\Http;

use PrestoWorld\Modules\OwlRoyalty\Service\ApiPath;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\ProductCreditsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Service\PointsCalculator;
use PrestoWorld\Modules\OwlRoyalty\Service\TierThresholds;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookPress\Support\BookPressAccess;
use Witals\Framework\Application;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * API Controller for OwlRoyalty module.
 * Handles royalty management, linked sites, product credits, and customer points.
 */
final class RoyaltyController
{
    public function __construct(
        private Application $app,
        private RoyaltyRepositoryInterface $royaltyRepository,
        private LinkedSiteRepositoryInterface $linkedSiteRepository,
        private ProductCreditsRepositoryInterface $productCreditsRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private RoyaltyContextResolver $contextResolver,
        private PointsCalculator $pointsCalculator,
        private SiteContextResolver $siteContextResolver,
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

        // Parse path to determine action
        $pathParts = ApiPath::canonicalSegments($path);

        // /api/owlroyalty/royalties
        // /api/owlroyalty/royalties/{id}
        // /api/owlroyalty/royalties/{id}/linked-sites
        // /api/owlroyalty/royalties/{id}/product-credits
        // /api/owlroyalty/royalties/{id}/customers
        // /api/owlroyalty/royalties/{id}/transactions

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'royalties'])) {
            return $this->handleRoyalties($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'linked-sites'])) {
            return $this->handleLinkedSites($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'product-credits'])) {
            return $this->handleProductCredits($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'customers'])) {
            return $this->handleCustomers($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'transactions'])) {
            return $this->handleTransactions($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'context'])) {
            return $this->handleContext($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'context', 'site'])) {
            return $this->handleContextBySite($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'points', 'calculate'])) {
            return $this->handleCalculatePoints($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'points', 'award'])) {
            return $this->handleAwardPoints($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'tier-thresholds'])) {
            return $this->handleTierThresholds($request);
        }

        return Response::json(['error' => 'Not found'], 404);
    }

    /**
     * GET  /api/owlroyalty/tier-thresholds?royalty_external_id=…  (view)
     * PUT  /api/owlroyalty/tier-thresholds                        (manage)
     *
     * Thresholds live in the royalty's config JSON; saving them also
     * recalculates every existing customer's stored tier.
     */
    private function handleTierThresholds(Request $request): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        if ($method === 'GET') {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
            if ($royalty === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            $thresholds = TierThresholds::fromConfig($royalty['config'] ?? null);

            return Response::json([
                'thresholds' => $thresholds,
                'tiers' => $this->tierList($thresholds),
            ]);
        }

        if (in_array($method, ['PUT', 'PATCH'], true)) {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
            if ($royalty === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            try {
                $thresholds = TierThresholds::normalize(is_array($data['thresholds'] ?? null) ? $data['thresholds'] : []);
            } catch (\InvalidArgumentException $e) {
                return Response::json(['error' => $e->getMessage()], 422);
            }

            $config = is_array($royalty['config'] ?? null) ? $royalty['config'] : [];
            $config['tier_thresholds'] = $thresholds;
            $royalty['config'] = $config;
            $this->royaltyRepository->save($businessId, $royalty);

            $recalculated = $this->customerPointsRepository->recalculateTiers($businessId, $royaltyExternalId);

            return Response::json([
                'thresholds' => $thresholds,
                'tiers' => $this->tierList($thresholds),
                'recalculated_customers' => $recalculated,
            ]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    /**
     * The 5 tiers with their fixed presentation metadata and current
     * minimum-points threshold.
     *
     * @param array<string, int> $thresholds
     *
     * @return list<array{key: string, label: string, color: string, icon: string, min_points: int}>
     */
    private function tierList(array $thresholds): array
    {
        $meta = TierThresholds::meta();

        $list = [];
        foreach (TierThresholds::ORDER as $key) {
            $list[] = [
                'key' => $key,
                'label' => $meta[$key]['label'],
                'color' => $meta[$key]['color'],
                'icon' => $meta[$key]['icon'],
                'min_points' => $thresholds[$key],
            ];
        }

        return $list;
    }

    private function handleRoyalties(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/royalties
        if ($method === 'GET' && count($pathParts) === 3) {
            $offset = (int) ($request->query('offset', 0));
            $size = (int) ($request->query('size', 20));
            $filters = $this->parseFilters($request->query('filters', '{}'));
            $sort = $this->parseSort($request->query('sort', '[]'));

            $result = $this->royaltyRepository->search($businessId, $filters, $offset, $size, $sort);
            return Response::json($result);
        }

        // POST /api/owlroyalty/royalties
        if ($method === 'POST' && count($pathParts) === 3) {
            // Check permission
            $access = $this->app->make(\PrestoWorld\AccessControl\AccessControlManager::class);
            $result = $access->canModule($userId, 'owlroyalty', 'create');
            if (!($result['allowed'] ?? false)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $data = $request->getJson() ?? [];

            // A royalty always belongs to the BookPress site that hosts it: the
            // owner is the site's STORE owner — not whoever created the row
            // (root may create on behalf of the store owner).
            $siteId = trim((string) ($data['subsite_id'] ?? ''));
            if ($siteId === '') {
                return Response::json(['error' => 'subsite_id is required'], 422);
            }

            $site = $this->siteContextResolver->resolve($siteId);
            if ($site === null) {
                return Response::json(['error' => 'Subsite not found'], 404);
            }

            $siteOwnerId = trim((string) ($site['owner_id'] ?? ''));
            $isRoot = BookPressAccess::isRootUser(['user_id' => $userId]);
            if ($siteOwnerId === '' || (!$isRoot && $siteOwnerId !== $userId)) {
                // Only the BookPress owner — or root — may create its royalty.
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $data['owner_id'] = $siteOwnerId;
            $data['store_id'] = (string) ($site['store_id'] ?? $data['store_id'] ?? '');
            $data['business_id'] = $businessId;

            // Generate slug from title if not provided
            if (empty($data['slug']) && !empty($data['title'])) {
                $data['slug'] = $this->generateSlug((string) $data['title']);
            }

            $royalty = $this->royaltyRepository->save($businessId, $data);

            // Auto-create linked site for the owner's subsite
            $this->linkedSiteRepository->save($businessId, [
                'royalty_external_id' => $royalty['external_id'],
                'bookpress_subsite_id' => $siteId,
                'bookpress_store_id' => (string) ($site['store_id'] ?? ''),
                'role' => 'owner',
                'status' => 'active',
                'invited_by' => $userId,
                'accepted_at' => time(),
            ]);

            return Response::json($royalty, 201);
        }

        // GET /api/owlroyalty/royalties/{id}
        if ($method === 'GET' && count($pathParts) === 4) {
            $id = $pathParts[3];
            $royalty = $this->royaltyRepository->findById($businessId, $id);

            if ($royalty === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $id)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            return Response::json($royalty);
        }

        // PUT /api/owlroyalty/royalties/{id}
        if (in_array($method, ['PUT', 'PATCH'], true) && count($pathParts) === 4) {
            $id = $pathParts[3];

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $id)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $data = $request->getJson() ?? [];
            $data['external_id'] = $id;
            $royalty = $this->royaltyRepository->save($businessId, $data);

            return Response::json($royalty);
        }

        // DELETE /api/owlroyalty/royalties/{id}
        if ($method === 'DELETE' && count($pathParts) === 4) {
            $id = $pathParts[3];

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $id)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $this->royaltyRepository->delete($businessId, $id);

            return Response::json(['success' => true]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleLinkedSites(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/linked-sites?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 3) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $offset = (int) ($request->query('offset', 0));
            $size = (int) ($request->query('size', 20));
            $filters = $this->parseFilters($request->query('filters', '{}'));
            $sort = $this->parseSort($request->query('sort', '[]'));

            $filters['royalty_external_id'] = $royaltyExternalId;

            $result = $this->linkedSiteRepository->search($businessId, $filters, $offset, $size, $sort);
            return Response::json($result);
        }

        // POST /api/owlroyalty/linked-sites (invite a BookPress site)
        if ($method === 'POST' && count($pathParts) === 3) {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $data['invited_by'] = $userId;
            $data['invited_at'] = time();
            $data['status'] = 'pending';

            $linkedSite = $this->linkedSiteRepository->save($businessId, $data);

            return Response::json($linkedSite, 201);
        }

        // PUT /api/owlroyalty/linked-sites/{id} (accept invite, update status)
        if (in_array($method, ['PUT', 'PATCH'], true) && count($pathParts) === 4) {
            $id = $pathParts[3];
            $data = $request->getJson() ?? [];

            $linkedSite = $this->linkedSiteRepository->findById($businessId, $id);
            if ($linkedSite === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            $royaltyExternalId = (string) ($linkedSite['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            if (isset($data['status']) && $data['status'] === 'active') {
                $this->linkedSiteRepository->updateStatus($businessId, $id, 'active');
            }

            $updated = $this->linkedSiteRepository->save($businessId, array_merge($linkedSite, $data));
            return Response::json($updated);
        }

        // DELETE /api/owlroyalty/linked-sites/{id}
        if ($method === 'DELETE' && count($pathParts) === 4) {
            $id = $pathParts[3];

            $linkedSite = $this->linkedSiteRepository->findById($businessId, $id);
            if ($linkedSite === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            $royaltyExternalId = (string) ($linkedSite['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $this->linkedSiteRepository->delete($businessId, $id);

            return Response::json(['success' => true]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleProductCredits(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/product-credits?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 3) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $offset = (int) ($request->query('offset', 0));
            $size = (int) ($request->query('size', 50));
            $filters = $this->parseFilters($request->query('filters', '{}'));
            $sort = $this->parseSort($request->query('sort', '[]'));

            $result = $this->productCreditsRepository->search($businessId, $royaltyExternalId, $filters, $offset, $size, $sort);
            return Response::json($result);
        }

        // POST /api/owlroyalty/product-credits
        if ($method === 'POST' && count($pathParts) === 3) {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $credits = $this->productCreditsRepository->save($businessId, $royaltyExternalId, $data);
            return Response::json($credits, 201);
        }

        // PUT /api/owlroyalty/product-credits/bulk
        if ($method === 'PUT' && count($pathParts) === 4 && $pathParts[3] === 'bulk') {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $items = $data['items'] ?? [];
            $results = $this->productCreditsRepository->bulkSave($businessId, $royaltyExternalId, $items);

            return Response::json(['items' => $results]);
        }

        // PUT /api/owlroyalty/product-credits/{productExternalId}
        if (in_array($method, ['PUT', 'PATCH'], true) && count($pathParts) === 4) {
            $productExternalId = $pathParts[3];
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $data['product_external_id'] = $productExternalId;
            $credits = $this->productCreditsRepository->save($businessId, $royaltyExternalId, $data);

            return Response::json($credits);
        }

        // DELETE /api/owlroyalty/product-credits/{productExternalId}?royalty_external_id=xxx
        if ($method === 'DELETE' && count($pathParts) === 4) {
            $productExternalId = $pathParts[3];
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $this->productCreditsRepository->delete($businessId, $royaltyExternalId, $productExternalId);

            return Response::json(['success' => true]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleCustomers(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/customers?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 3) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $offset = (int) ($request->query('offset', 0));
            $size = (int) ($request->query('size', 20));
            $filters = $this->parseFilters($request->query('filters', '{}'));
            $sort = $this->parseSort($request->query('sort', '[]'));

            $result = $this->customerPointsRepository->search($businessId, $royaltyExternalId, $filters, $offset, $size, $sort);
            return Response::json($result);
        }

        // GET /api/owlroyalty/customers/{customerExternalId}?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $customerExternalId = $pathParts[3];
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $customer = $this->customerPointsRepository->getCustomerBalance($businessId, $royaltyExternalId, $customerExternalId);

            if ($customer === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            // Get recent transactions
            $transactions = $this->transactionRepository->findByCustomer($businessId, $royaltyExternalId, $customerExternalId, 0, 20);

            return Response::json([
                'customer' => $customer,
                'recent_transactions' => $transactions['items'],
            ]);
        }

        // POST /api/owlroyalty/customers/{customerExternalId}/adjust?royalty_external_id=xxx
        if ($method === 'POST' && count($pathParts) === 5 && $pathParts[4] === 'adjust') {
            $customerExternalId = $pathParts[3];
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');
            $data = $request->getJson() ?? [];

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $points = (int) ($data['points'] ?? 0);
            $reason = (string) ($data['reason'] ?? 'Manual adjustment');

            if ($points === 0) {
                return Response::json(['error' => 'Points cannot be zero'], 400);
            }

            $customer = $this->pointsCalculator->adjustPoints(
                $businessId,
                $royaltyExternalId,
                $customerExternalId,
                $points,
                $reason,
                $userId
            );

            return Response::json($customer);
        }

        // GET /api/owlroyalty/customers/leaderboard?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 4 && $pathParts[3] === 'leaderboard') {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');
            $limit = (int) ($request->query('limit', 10));

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $leaderboard = $this->customerPointsRepository->getLeaderboard($businessId, $royaltyExternalId, $limit);

            return Response::json(['leaderboard' => $leaderboard]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleTransactions(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/transactions?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 3) {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $offset = (int) ($request->query('offset', 0));
            $size = (int) ($request->query('size', 50));
            $filters = $this->parseFilters($request->query('filters', '{}'));
            $sort = $this->parseSort($request->query('sort', '[]'));

            $result = $this->transactionRepository->search($businessId, $royaltyExternalId, $filters, $offset, $size, $sort);
            return Response::json($result);
        }

        // GET /api/owlroyalty/transactions/summary?royalty_external_id=xxx&from=xxx&to=xxx
        if ($method === 'GET' && count($pathParts) === 4 && $pathParts[3] === 'summary') {
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');
            $from = (int) ($request->query('from', 0));
            $to = (int) ($request->query('to', time()));

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $summary = $this->transactionRepository->getSummary($businessId, $royaltyExternalId, $from, $to);

            return Response::json($summary);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleContext(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/context/{slug}
        if ($method === 'GET' && count($pathParts) === 4) {
            $slug = $pathParts[3];
            $context = $this->contextResolver->resolveBySlug($slug);

            if ($context === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            // Check view permission
            $royaltyExternalId = (string) ($context['royalty']['external_id'] ?? '');
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            return Response::json($context);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleContextBySite(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/context/site/{siteId}
        if ($method === 'GET' && count($pathParts) === 5) {
            $siteId = $pathParts[4];
            $context = $this->contextResolver->resolveBySubsiteId($siteId);

            if ($context === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            // Check view permission
            $royaltyExternalId = (string) ($context['royalty']['external_id'] ?? '');
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            return Response::json($context);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleCalculatePoints(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // POST /api/owlroyalty/points/calculate
        if ($method === 'POST' && count($pathParts) === 4) {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');
            $productExternalId = (string) ($data['product_external_id'] ?? '');
            $orderItem = $data['order_item'] ?? [];

            if ($royaltyExternalId === '' || $productExternalId === '') {
                return Response::json(['error' => 'royalty_external_id and product_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
            if ($royalty === null) {
                return Response::json(['error' => 'Royalty not found'], 404);
            }

            $productCredits = $this->productCreditsRepository->getCreditsForProduct(
                $businessId,
                $royaltyExternalId,
                $productExternalId
            );

            if ($productCredits === null) {
                return Response::json(['error' => 'Product credits not configured'], 404);
            }

            $result = $this->pointsCalculator->calculatePurchasePoints($royalty, $productCredits, $orderItem);

            return Response::json($result);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleAwardPoints(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // POST /api/owlroyalty/points/award
        if ($method === 'POST' && count($pathParts) === 4) {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');
            $order = $data['order'] ?? [];
            $orderItems = $data['order_items'] ?? [];
            $customerExternalId = (string) ($data['customer_external_id'] ?? '');
            $customerName = (string) ($data['customer_name'] ?? '');
            $customerMobile = (string) ($data['customer_mobile'] ?? '');
            $customerEmail = (string) ($data['customer_email'] ?? '');

            if ($royaltyExternalId === '' || $customerExternalId === '') {
                return Response::json(['error' => 'royalty_external_id and customer_external_id required'], 400);
            }

            // Check manage permission (system/internal call)
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
            if ($royalty === null) {
                return Response::json(['error' => 'Royalty not found'], 404);
            }

            $result = $this->pointsCalculator->awardPurchasePoints(
                $royalty,
                $order,
                $orderItems,
                $customerExternalId,
                $customerName,
                $customerMobile,
                $customerEmail
            );

            return Response::json($result);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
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

    private function parseFilters(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function parseSort(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function generateSlug(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
        $slug = substr($slug, 0, 200);

        // Ensure uniqueness by appending random suffix
        return $slug . '-' . bin2hex(random_bytes(4));
    }
}