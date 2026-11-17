<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Controllers\Http;

use PrestoWorld\Modules\OwlRoyalty\Service\ApiPath;
use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Service\GiftService;
use Witals\Framework\Application;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Controller for gift and redemption management.
 */
final class GiftController
{
    public function __construct(
        private Application $app,
        private GiftRepositoryInterface $giftRepository,
        private RedemptionRepositoryInterface $redemptionRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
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
        $pathParts = ApiPath::canonicalSegments($path);

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'gifts'])) {
            return $this->handleGifts($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'redemptions'])) {
            return $this->handleRedemptions($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'customer', 'gifts'])) {
            return $this->handleCustomerGifts($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'customer', 'redemptions'])) {
            return $this->handleCustomerRedemptions($request, $pathParts);
        }

        if ($this->matchPath($pathParts, ['owlroyalty', 'api', 'customer', 'redeem'])) {
            return $this->handleCustomerRedeem($request, $pathParts);
        }

        return Response::json(['error' => 'Not found'], 404);
    }

    private function handleGifts(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/gifts?royalty_external_id=xxx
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

            $result = $this->giftRepository->search($businessId, $royaltyExternalId, $filters, $offset, $size, $sort);
            return Response::json($result);
        }

        // POST /api/owlroyalty/gifts
        if ($method === 'POST' && count($pathParts) === 3) {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $gift = $this->giftRepository->save($businessId, $royaltyExternalId, $data);
            return Response::json($gift, 201);
        }

        // GET /api/owlroyalty/gifts/{externalId}?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $externalId = $pathParts[3];
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $gift = $this->giftRepository->findById($businessId, $royaltyExternalId, $externalId);

            if ($gift === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            return Response::json($gift);
        }

        // PUT /api/owlroyalty/gifts/{externalId}
        if (in_array($method, ['PUT', 'PATCH'], true) && count($pathParts) === 4) {
            $externalId = $pathParts[3];
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $data['external_id'] = $externalId;
            $gift = $this->giftRepository->save($businessId, $royaltyExternalId, $data);

            return Response::json($gift);
        }

        // DELETE /api/owlroyalty/gifts/{externalId}?royalty_external_id=xxx
        if ($method === 'DELETE' && count($pathParts) === 4) {
            $externalId = $pathParts[3];
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $this->giftRepository->delete($businessId, $royaltyExternalId, $externalId);

            return Response::json(['success' => true]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleRedemptions(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/redemptions?royalty_external_id=xxx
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

            $result = $this->redemptionRepository->search($businessId, $royaltyExternalId, $filters, $offset, $size, $sort);

            // Add pending count
            $result['pending_count'] = $this->giftService->getPendingCount($businessId, $royaltyExternalId);

            return Response::json($result);
        }

        // GET /api/owlroyalty/redemptions/{id}
        if ($method === 'GET' && count($pathParts) === 4) {
            $id = $pathParts[3];
            $royaltyExternalId = (string) $request->query('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $redemption = $this->redemptionRepository->findById($businessId, $id);

            if ($redemption === null) {
                return Response::json(['error' => 'Not found'], 404);
            }

            return Response::json($redemption);
        }

        // POST /api/owlroyalty/redemptions/{id}/process
        if ($method === 'POST' && count($pathParts) === 5 && $pathParts[4] === 'process') {
            $id = $pathParts[3];
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');

            // Check manage permission
            if (!$this->contextResolver->canManageRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $newStatus = (string) ($data['status'] ?? '');
            $meta = $data['meta'] ?? [];

            if ($newStatus === '') {
                return Response::json(['error' => 'status required'], 400);
            }

            $redemption = $this->giftService->processRedemption(
                $businessId,
                $royaltyExternalId,
                $id,
                $newStatus,
                $userId,
                $meta
            );

            return Response::json($redemption);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleCustomerGifts(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // GET /api/owlroyalty/customer/gifts?royalty_external_id=xxx
        // royalty_external_id accepts the storefront slug or the external id.
        if ($method === 'GET' && count($pathParts) === 4) {
            $identifier = trim((string) $request->query('royalty_external_id', ''));

            if ($identifier === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            $context = $this->resolveContext($identifier);
            if ($context === null) {
                return Response::json(['error' => 'Royalty not found'], 404);
            }

            if (!($context['royalty']['is_active'] ?? false)) {
                return Response::json(['error' => 'Royalty is not active'], 403);
            }

            $royalty = $context['royalty'];
            $royaltyExternalId = (string) ($royalty['external_id'] ?? '');

            // The storefront has no auth of its own: the customer is derived
            // from the platform cookie. Guests can still browse the catalog —
            // their gifts simply come back with can_redeem = false. A logged-in
            // customer without a points record yet is a zero-balance member,
            // not a guest (otherwise the page shows the login CTA to them).
            $customerExternalId = $this->getUserId($request);
            $customerPoints = $customerExternalId !== ''
                ? $this->customerPointsRepository->getCustomerBalanceOrZero($businessId, $royaltyExternalId, $customerExternalId)
                : null;

            $gifts = $this->giftRepository->findByRoyalty($businessId, $royaltyExternalId, true);

            foreach ($gifts as &$gift) {
                $cost = (int) ($gift['points_cost'] ?? 0);
                $balance = $customerPoints !== null ? (int) $customerPoints['current_points'] : 0;

                $gift['can_redeem'] = $customerPoints !== null && $balance >= $cost;
                $gift['points_shortfall'] = $customerPoints === null ? $cost : max(0, $cost - $balance);
            }
            unset($gift);

            return Response::json([
                'royalty' => $this->royaltySummary($royalty),
                'customer_points' => $customerPoints,
                'gifts' => $gifts,
            ]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleCustomerRedemptions(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // GET /api/owlroyalty/customer/redemptions?royalty_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $identifier = trim((string) $request->query('royalty_external_id', ''));

            if ($identifier === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            $context = $this->resolveContext($identifier);
            if ($context === null) {
                return Response::json(['error' => 'Royalty not found'], 404);
            }

            if (!($context['royalty']['is_active'] ?? false)) {
                return Response::json(['error' => 'Royalty is not active'], 403);
            }

            // Own redemptions only, derived from the auth cookie.
            $customerExternalId = $this->getUserId($request);
            if ($customerExternalId === '') {
                return Response::json(['error' => 'Authentication required'], 401);
            }

            $royalty = $context['royalty'];
            $redemptions = $this->giftService->getCustomerRedemptions(
                $businessId,
                (string) ($royalty['external_id'] ?? ''),
                $customerExternalId,
            );

            return Response::json([
                'royalty' => $this->royaltySummary($royalty),
                'redemptions' => $redemptions,
            ]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleCustomerRedeem(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // POST /api/owlroyalty/customer/redeem
        if ($method === 'POST' && count($pathParts) === 4) {
            // Identity comes from the auth cookie — check it before anything
            // else so a guest always gets 401 (never a confusing 400).
            $customerExternalId = $this->getUserId($request);
            if ($customerExternalId === '') {
                return Response::json(['error' => 'Authentication required'], 401);
            }

            $data = $request->getJson() ?? [];
            $identifier = trim((string) ($data['royalty_external_id'] ?? ''));
            $giftExternalId = (string) ($data['gift_external_id'] ?? '');
            $quantity = (int) ($data['quantity'] ?? 1);
            $shippingInfo = is_array($data['shipping_info'] ?? null) ? $data['shipping_info'] : [];

            if ($identifier === '' || $giftExternalId === '') {
                return Response::json(['error' => 'royalty_external_id and gift_external_id required'], 400);
            }

            $context = $this->resolveContext($identifier);
            if ($context === null) {
                return Response::json(['error' => 'Royalty not found'], 404);
            }

            if (!($context['royalty']['is_active'] ?? false)) {
                return Response::json(['error' => 'Royalty is not active'], 403);
            }

            if ($quantity < 1) {
                return Response::json(['error' => 'quantity must be at least 1'], 400);
            }

            try {
                $redemption = $this->giftService->createRedemption(
                    $businessId,
                    (string) ($context['royalty']['external_id'] ?? ''),
                    $customerExternalId,
                    $giftExternalId,
                    $quantity,
                    $shippingInfo
                );

                return Response::json($redemption, 201);
            } catch (\RuntimeException $e) {
                return Response::json(['error' => $e->getMessage()], 400);
            }
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    /**
     * Resolve a royalty by slug first (storefront URLs), then by external id.
     *
     * @return array{royalty: array<string, mixed>, subsite: array<string, mixed>, store: array<string, mixed>, business_id: string, subsite_id: string, store_id: string, owner_id: string}|null
     */
    private function resolveContext(string $identifier): ?array
    {
        $context = $this->contextResolver->resolveBySlug($identifier);
        if ($context === null) {
            $context = $this->contextResolver->resolveByRoyaltyId($identifier);
        }

        return $context;
    }

    /**
     * @param array<string, mixed> $royalty
     * @return array{title: string, currency_label: string, currency_symbol: string}
     */
    private function royaltySummary(array $royalty): array
    {
        return [
            'title' => (string) ($royalty['title'] ?? ''),
            'currency_label' => (string) ($royalty['currency_label'] ?? 'xu'),
            'currency_symbol' => (string) ($royalty['currency_symbol'] ?? '🪙'),
        ];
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
}