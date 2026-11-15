<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Controllers\Http;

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
        $pathParts = array_filter(explode('/', trim($path, '/')));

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
            $royaltyExternalId = (string) $request->query->get('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $offset = (int) ($request->query->get('offset', 0));
            $size = (int) ($request->query->get('size', 20));
            $filters = $this->parseFilters($request->query->get('filters', '{}'));
            $sort = $this->parseSort($request->query->get('sort', '[]'));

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
            $royaltyExternalId = (string) $request->query->get('royalty_external_id', '');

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
            $royaltyExternalId = (string) $request->query->get('royalty_external_id', '');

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
            $royaltyExternalId = (string) $request->query->get('royalty_external_id', '');

            if ($royaltyExternalId === '') {
                return Response::json(['error' => 'royalty_external_id required'], 400);
            }

            // Check view permission
            if (!$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $offset = (int) ($request->query->get('offset', 0));
            $size = (int) ($request->query->get('size', 20));
            $filters = $this->parseFilters($request->query->get('filters', '{}'));
            $sort = $this->parseSort($request->query->get('sort', '[]'));

            $result = $this->redemptionRepository->search($businessId, $royaltyExternalId, $filters, $offset, $size, $sort);

            // Add pending count
            $result['pending_count'] = $this->giftService->getPendingCount($businessId, $royaltyExternalId);

            return Response::json($result);
        }

        // GET /api/owlroyalty/redemptions/{id}
        if ($method === 'GET' && count($pathParts) === 4) {
            $id = $pathParts[3];
            $royaltyExternalId = (string) $request->query->get('royalty_external_id', '');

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
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/customer/gifts?royalty_external_id=xxx&customer_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $royaltyExternalId = (string) $request->query->get('royalty_external_id', '');
            $customerExternalId = (string) $request->query->get('customer_external_id', '');

            if ($royaltyExternalId === '' || $customerExternalId === '') {
                return Response::json(['error' => 'royalty_external_id and customer_external_id required'], 400);
            }

            // Check if customer can access this royalty (they must be logged in and match customer_external_id)
            // For customer-facing API, we verify the logged-in user matches the customer
            // In a real implementation, this would check authentication token
            // For now, we allow access if user_id matches customer_external_id or has view permission
            if ($userId !== $customerExternalId && !$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $gifts = $this->giftService->getAvailableGifts($businessId, $royaltyExternalId, $customerExternalId);

            // Get customer points
            $customerPoints = $this->customerPointsRepository->getCustomerBalance($businessId, $royaltyExternalId, $customerExternalId);

            return Response::json([
                'gifts' => $gifts,
                'customer_points' => $customerPoints,
            ]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleCustomerRedemptions(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // GET /api/owlroyalty/customer/redemptions?royalty_external_id=xxx&customer_external_id=xxx
        if ($method === 'GET' && count($pathParts) === 4) {
            $royaltyExternalId = (string) $request->query->get('royalty_external_id', '');
            $customerExternalId = (string) $request->query->get('customer_external_id', '');

            if ($royaltyExternalId === '' || $customerExternalId === '') {
                return Response::json(['error' => 'royalty_external_id and customer_external_id required'], 400);
            }

            // Check access
            if ($userId !== $customerExternalId && !$this->contextResolver->canViewRoyalty($userId, $royaltyExternalId)) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            $redemptions = $this->giftService->getCustomerRedemptions($businessId, $royaltyExternalId, $customerExternalId);

            return Response::json(['redemptions' => $redemptions]);
        }

        return Response::json(['error' => 'Method not allowed'], 405);
    }

    private function handleCustomerRedeem(Request $request, array $pathParts): Response
    {
        $method = $request->method();
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $userId = $this->getUserId($request);

        // POST /api/owlroyalty/customer/redeem
        if ($method === 'POST' && count($pathParts) === 4) {
            $data = $request->getJson() ?? [];
            $royaltyExternalId = (string) ($data['royalty_external_id'] ?? '');
            $customerExternalId = (string) ($data['customer_external_id'] ?? '');
            $giftExternalId = (string) ($data['gift_external_id'] ?? '');
            $quantity = (int) ($data['quantity'] ?? 1);
            $shippingInfo = $data['shipping_info'] ?? [];

            if ($royaltyExternalId === '' || $customerExternalId === '' || $giftExternalId === '') {
                return Response::json(['error' => 'royalty_external_id, customer_external_id, and gift_external_id required'], 400);
            }

            // Check access - customer can only redeem for themselves
            if ($userId !== $customerExternalId) {
                return Response::json(['error' => 'Forbidden'], 403);
            }

            try {
                $redemption = $this->giftService->createRedemption(
                    $businessId,
                    $royaltyExternalId,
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