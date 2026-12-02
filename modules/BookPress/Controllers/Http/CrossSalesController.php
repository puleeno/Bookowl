<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesLinkRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\CrossSalesMappingRuleRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\CrossSalesStockSyncService;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Cross-sales link management + stock sync API.
 *
 * Scoped to a BookPress sub-site (via {siteId} in the path) which resolves
 * to a business_id. Links products between subsites of the same business so
 * stock is kept in sync when a sale happens on either side.
 *
 *   GET    /bookpress/api/{siteId}/cross-sales/links
 *   POST   /bookpress/api/{siteId}/cross-sales/links
 *   DELETE /bookpress/api/{siteId}/cross-sales/links/{id}
 *   PATCH  /bookpress/api/{siteId}/cross-sales/links/{id}/status
 *   POST   /bookpress/api/{siteId}/cross-sales/sync
 *   POST   /bookpress/api/{siteId}/cross-sales/reconcile
 *   GET    /bookpress/api/{siteId}/cross-sales/rules
 *   POST   /bookpress/api/{siteId}/cross-sales/rules
 *   DELETE /bookpress/api/{siteId}/cross-sales/rules/{id}
 *   PATCH  /bookpress/api/{siteId}/cross-sales/rules/{id}/status
 */
final class CrossSalesController extends AbstractSiteController
{
    public function __construct(
        SiteContextResolver $sites,
        private CrossSalesLinkRepositoryInterface $links,
        private CrossSalesMappingRuleRepositoryInterface $rules,
        private CrossSalesStockSyncService $sync,
        private ProductVariantRepositoryInterface $variants,
    ) {
        parent::__construct($sites);
    }

    public function handle(Request $request, string $siteId): Response
    {
        if (($denied = $this->authorize($request, $siteId)) !== null) {
            return $denied;
        }

        try {
            $method = strtoupper($request->method());
            $path = rtrim($request->path(), '/');
            $base = $this->base($siteId);
            $tail = substr($path, strlen($base));
            $tail = $tail === false ? '' : trim($tail, '/');

            if ($tail === 'links' || $tail === '') {
                return match ($method) {
                    'GET' => $this->listLinks($request),
                    'POST' => $this->createLink($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if (preg_match('#^links/(\d+)$#', $tail, $m) === 1) {
                $linkId = $m[1];
                if ($method === 'DELETE') {
                    return $this->deleteLink($linkId);
                }
                if (preg_match('#/status$#', $tail) === 1 && $method === 'PATCH') {
                    return $this->toggleStatus($request, $linkId);
                }
                return $this->error('Not found', 404);
            }

            if ($tail === 'rules') {
                return match ($method) {
                    'GET' => $this->listRules($request),
                    'POST' => $this->createRule($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if (preg_match('#^rules/(\d+)$#', $tail, $m) === 1) {
                $ruleId = $m[1];
                if ($method === 'DELETE') {
                    return $this->deleteRule($ruleId);
                }
                if (preg_match('#/status$#', $tail) === 1 && $method === 'PATCH') {
                    return $this->toggleRuleStatus($request, $ruleId);
                }
                return $this->error('Not found', 404);
            }

            if ($tail === 'sync' && $method === 'POST') {
                return $this->syncStock($request);
            }

            if ($tail === 'reconcile' && $method === 'POST') {
                return $this->reconcile($request);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 409);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    private function base(string $siteId): string
    {
        $prefix = rtrim((string) $this->appConfig('bookpress.route_prefix', '/bookpress'), '/');

        return $prefix . '/api/' . $siteId . '/cross-sales';
    }

    /**
     * @return array<string, mixed>
     */
    private function listLinks(Request $request): Response
    {
        $filters = [];
        $status = (string) $request->query('status', '');
        if ($status !== '') {
            $filters['status'] = $status;
        }
        $sourceSubsite = (string) $request->query('source_subsite_id', '');
        if ($sourceSubsite !== '') {
            $filters['source_subsite_id'] = $sourceSubsite;
        }
        $targetSubsite = (string) $request->query('target_subsite_id', '');
        if ($targetSubsite !== '') {
            $filters['target_subsite_id'] = $targetSubsite;
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 50)));

        $result = $this->links->search(
            $this->businessId(),
            $filters,
            ($page - 1) * $perPage,
            $perPage,
        );

        return $this->ok([
            'items' => array_map(fn (array $row): array => $this->presentLink($row), $result['items']),
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function createLink(Request $request): Response
    {
        $body = $this->body($request);

        $sourceSubsiteId = trim((string) ($body['source_subsite_id'] ?? ''));
        $sourceProductExternalId = trim((string) ($body['source_product_external_id'] ?? ''));
        $targetSubsiteId = trim((string) ($body['target_subsite_id'] ?? ''));
        $targetProductExternalId = trim((string) ($body['target_product_external_id'] ?? ''));
        $syncDirection = trim((string) ($body['sync_direction'] ?? 'both'));
        $notes = $body['notes'] ?? null;

        if ($sourceSubsiteId === '' || $sourceProductExternalId === '' || $targetSubsiteId === '' || $targetProductExternalId === '') {
            return $this->error('source_subsite_id, source_product_external_id, target_subsite_id and target_product_external_id are required.', 400);
        }

        if (!in_array($syncDirection, ['both', 'source_to_target', 'target_to_source'], true)) {
            return $this->error("Invalid sync_direction: $syncDirection", 400);
        }

        // Prevent linking a product to itself on the same subsite.
        if ($sourceSubsiteId === $targetSubsiteId && $sourceProductExternalId === $targetProductExternalId) {
            return $this->error('Cannot link a product to itself on the same subsite.', 400);
        }

        $existing = $this->links->findByProducts(
            $this->businessId(),
            $sourceSubsiteId,
            $sourceProductExternalId,
            $targetSubsiteId,
            $targetProductExternalId,
        );
        if ($existing !== null) {
            return $this->error('A link between these products already exists.', 409);
        }

        $saved = $this->links->save($this->businessId(), [
            'source_subsite_id' => $sourceSubsiteId,
            'source_product_external_id' => $sourceProductExternalId,
            'target_subsite_id' => $targetSubsiteId,
            'target_product_external_id' => $targetProductExternalId,
            'sync_direction' => $syncDirection,
            'status' => 'active',
            'notes' => $notes,
            'payload' => [],
        ]);

        return $this->ok(['link' => $this->presentLink($saved)], 201);
    }

    private function deleteLink(string $linkId): Response
    {
        $deleted = $this->links->delete($this->businessId(), $linkId);

        if (!$deleted) {
            return $this->error('Link not found.', 404);
        }

        return $this->ok(['deleted' => true]);
    }

    private function toggleStatus(Request $request, string $linkId): Response
    {
        $body = $this->body($request);
        $status = trim((string) ($body['status'] ?? 'active'));

        if (!in_array($status, ['active', 'inactive'], true)) {
            return $this->error("Invalid status: $status", 400);
        }

        $existing = $this->links->findById($this->businessId(), $linkId);
        if ($existing === null) {
            return $this->error('Link not found.', 404);
        }

        $updated = $this->links->updateStatus($this->businessId(), $linkId, $status);

        return $this->ok(['updated' => $updated, 'status' => $status]);
    }

    private function syncStock(Request $request): Response
    {
        $body = $this->body($request);

        $sourceSubsiteId = trim((string) ($body['source_subsite_id'] ?? ''));
        $sourceProductExternalId = trim((string) ($body['source_product_external_id'] ?? ''));
        $quantity = max(0, (int) ($body['quantity'] ?? 0));

        if ($sourceSubsiteId === '' || $sourceProductExternalId === '' || $quantity <= 0) {
            return $this->error('source_subsite_id, source_product_external_id and quantity (>0) are required.', 400);
        }

        $result = $this->sync->syncFromSource(
            $this->businessId(),
            $sourceSubsiteId,
            $sourceProductExternalId,
            $quantity,
        );

        return $this->ok($result);
    }

    private function reconcile(Request $request): Response
    {
        $result = $this->sync->reconcileAll($this->businessId());

        return $this->ok($result);
    }

    /**
     * @return array<string, mixed>
     */
    private function listRules(Request $request): Response
    {
        $filters = [];
        $status = (string) $request->query('status', '');
        if ($status !== '') {
            $filters['status'] = $status;
        }
        $sourceSubsite = (string) $request->query('source_subsite_id', '');
        if ($sourceSubsite !== '') {
            $filters['source_subsite_id'] = $sourceSubsite;
        }
        $targetSubsite = (string) $request->query('target_subsite_id', '');
        if ($targetSubsite !== '') {
            $filters['target_subsite_id'] = $targetSubsite;
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 50)));

        $result = $this->rules->search(
            $this->businessId(),
            $filters,
            ($page - 1) * $perPage,
            $perPage,
        );

        return $this->ok([
            'items' => array_map(fn (array $row): array => $this->presentRule($row), $result['items']),
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function createRule(Request $request): Response
    {
        $body = $this->body($request);

        $sourceSubsiteId = trim((string) ($body['source_subsite_id'] ?? ''));
        $targetSubsiteId = trim((string) ($body['target_subsite_id'] ?? ''));
        $sourceMatchField = trim((string) ($body['source_match_field'] ?? 'name'));
        $sourceMatchPattern = trim((string) ($body['source_match_pattern'] ?? ''));
        $sourceMatchOperator = trim((string) ($body['source_match_operator'] ?? 'contains'));
        $targetMatchField = trim((string) ($body['target_match_field'] ?? 'sku'));
        $syncDirection = trim((string) ($body['sync_direction'] ?? 'both'));
        $notes = $body['notes'] ?? null;

        if ($sourceSubsiteId === '' || $targetSubsiteId === '' || $sourceMatchPattern === '') {
            return $this->error('source_subsite_id, target_subsite_id and source_match_pattern are required.', 400);
        }

        if (!in_array($sourceMatchOperator, ['contains', 'equals', 'starts_with'], true)) {
            return $this->error("Invalid source_match_operator: $sourceMatchOperator", 400);
        }

        if (!in_array($syncDirection, ['both', 'source_to_target', 'target_to_source'], true)) {
            return $this->error("Invalid sync_direction: $syncDirection", 400);
        }

        if ($sourceSubsiteId === $targetSubsiteId) {
            return $this->error('Source and target subsites must be different.', 400);
        }

        $saved = $this->rules->save($this->businessId(), [
            'source_subsite_id' => $sourceSubsiteId,
            'target_subsite_id' => $targetSubsiteId,
            'source_match_field' => $sourceMatchField,
            'source_match_pattern' => $sourceMatchPattern,
            'source_match_operator' => $sourceMatchOperator,
            'target_match_field' => $targetMatchField,
            'sync_direction' => $syncDirection,
            'status' => 'active',
            'notes' => $notes,
            'payload' => [],
        ]);

        return $this->ok(['rule' => $this->presentRule($saved)], 201);
    }

    private function deleteRule(string $ruleId): Response
    {
        $deleted = $this->rules->delete($this->businessId(), $ruleId);

        if (!$deleted) {
            return $this->error('Rule not found.', 404);
        }

        return $this->ok(['deleted' => true]);
    }

    private function toggleRuleStatus(Request $request, string $ruleId): Response
    {
        $body = $this->body($request);
        $status = trim((string) ($body['status'] ?? 'active'));

        if (!in_array($status, ['active', 'inactive'], true)) {
            return $this->error("Invalid status: $status", 400);
        }

        $existing = $this->rules->findById($this->businessId(), $ruleId);
        if ($existing === null) {
            return $this->error('Rule not found.', 404);
        }

        $updated = $this->rules->updateStatus($this->businessId(), $ruleId, $status);

        return $this->ok(['updated' => $updated, 'status' => $status]);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function presentRule(array $row): array
    {
        $payload = $row['payload'] ?? null;
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : [];
        }

        return [
            'id' => $row['id'] ?? null,
            'business_id' => $row['business_id'] ?? '',
            'source_subsite_id' => $row['source_subsite_id'] ?? '',
            'target_subsite_id' => $row['target_subsite_id'] ?? '',
            'source_match_field' => $row['source_match_field'] ?? 'name',
            'source_match_pattern' => $row['source_match_pattern'] ?? '',
            'source_match_operator' => $row['source_match_operator'] ?? 'contains',
            'target_match_field' => $row['target_match_field'] ?? 'sku',
            'sync_direction' => $row['sync_direction'] ?? 'both',
            'status' => $row['status'] ?? 'active',
            'notes' => $row['notes'] ?? null,
            'payload' => $payload,
            'created_at' => (int) ($row['created_at'] ?? 0),
            'updated_at' => (int) ($row['updated_at'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function presentLink(array $row): array
    {
        $payload = $row['payload'] ?? null;
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : [];
        }

        return [
            'id' => $row['id'] ?? null,
            'external_id' => $row['external_id'] ?? '',
            'business_id' => $row['business_id'] ?? '',
            'source_subsite_id' => $row['source_subsite_id'] ?? '',
            'source_product_external_id' => $row['source_product_external_id'] ?? '',
            'target_subsite_id' => $row['target_subsite_id'] ?? '',
            'target_product_external_id' => $row['target_product_external_id'] ?? '',
            'sync_direction' => $row['sync_direction'] ?? 'both',
            'status' => $row['status'] ?? 'active',
            'notes' => $row['notes'] ?? null,
            'payload' => $payload,
            'created_at' => (int) ($row['created_at'] ?? 0),
            'updated_at' => (int) ($row['updated_at'] ?? 0),
        ];
    }

    /**
     * Resolve the route prefix from config, falling back to app()->config().
     */
    private function appConfig(string $key, string $default): string
    {
        $app = $this->app();
        if (method_exists($app, 'config')) {
            $val = $app->config($key, $default);
            if (is_string($val) && $val !== '') {
                return $val;
            }
        }

        return $default;
    }

    private function app(): \Witals\Framework\Application
    {
        return app();
    }
}
