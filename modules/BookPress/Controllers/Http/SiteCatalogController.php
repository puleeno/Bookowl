<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\CatalogImportService;
use PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension;
use PrestoWorld\Modules\BookPress\Service\OrderCustomer\OrderCustomerTransformerResolver;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * BookPress sub-site catalog API — the sub-site's OWN products / categories /
 * tags (independent from Ecommerce). Also exposes the Nhanh.vn import that
 * writes into this catalog through the owner's scoped connection.
 *
 *   GET    /bookpress/api/{siteId}/catalog/products
 *   POST   /bookpress/api/{siteId}/catalog/products
 *   GET    /bookpress/api/{siteId}/catalog/products/{id}
 *   PUT    /bookpress/api/{siteId}/catalog/products/{id}
 *   DELETE /bookpress/api/{siteId}/catalog/products/{id}
 *   GET    /bookpress/api/{siteId}/catalog/categories
 *   GET    /bookpress/api/{siteId}/catalog/categories/tree
 *   POST   /bookpress/api/{siteId}/catalog/categories
 *   PUT    /bookpress/api/{siteId}/catalog/categories/{id}
 *   DELETE /bookpress/api/{siteId}/catalog/categories/{id}
 *   GET    /bookpress/api/{siteId}/catalog/tags
 *   POST   /bookpress/api/{siteId}/catalog/tags
 *   PUT    /bookpress/api/{siteId}/catalog/tags/{id}
 *   DELETE /bookpress/api/{siteId}/catalog/tags/{id}
 *   POST   /bookpress/api/{siteId}/catalog/import
 *   GET|PUT /bookpress/api/{siteId}/catalog/import-settings
 */
final class SiteCatalogController extends AbstractSiteController
{
    public function __construct(
        SiteContextResolver $sites,
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private TagRepositoryInterface $tags,
        private CatalogImportService $importer,
        private \Cycle\Database\DatabaseInterface $db,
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

            // Strip the "/catalog" segment so the resource router sees
            // "products", "categories", "tags" or "import".
            if ($tail !== '' && str_starts_with($tail, 'catalog')) {
                $tail = ltrim(substr($tail, strlen('catalog')), '/');
            }

            if ($tail === 'import') {
                return $method === 'POST'
                    ? $this->import($request)
                    : $this->error('Method not allowed', 405);
            }

            if ($tail === 'preview') {
                return $method === 'POST'
                    ? $this->preview($request)
                    : $this->error('Method not allowed', 405);
            }

            if ($tail === 'import-settings') {
                return match ($method) {
                    'GET' => $this->showImportSettings(),
                    'PUT', 'POST' => $this->saveImportSettings($request),
                    default => $this->error('Method not allowed', 405),
                };
            }

            if ($tail === 'product-links') {
                return $method === 'GET'
                    ? $this->productLinks($request)
                    : $this->error('Method not allowed', 405);
            }

            if ($tail === 'orders' || str_starts_with($tail, 'orders/')) {
                return $this->orders($request, $method, $tail);
            }

            if ($tail === 'logs') {
                return $method === 'GET'
                    ? $this->logs($request)
                    : ($method === 'DELETE' ? $this->clearLogs() : $this->error('Method not allowed', 405));
            }

            if ($tail === 'customers' || str_starts_with($tail, 'customers/')) {
                return $method === 'GET'
                    ? $this->customers($request)
                    : $this->error('Method not allowed', 405);
            }

            if ($tail === 'products' || str_starts_with($tail, 'products/')) {
                return $this->products($request, $method, $tail);
            }

            if ($tail === 'categories/tree') {
                return $method === 'GET'
                    ? $this->ok(['items' => $this->categories->tree($this->businessId(), $this->subsiteId())])
                    : $this->error('Method not allowed', 405);
            }

            if ($tail === 'categories' || str_starts_with($tail, 'categories/')) {
                return $this->categories($request, $method, $tail);
            }

            if ($tail === 'tags' || str_starts_with($tail, 'tags/')) {
                return $this->tags($request, $method, $tail);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\RuntimeException $e) {
            // e.g. "Chưa kết nối Nhanh.vn cho tài khoản này."
            return $this->error($e->getMessage(), 409);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    private function products(Request $request, string $method, string $tail): Response
    {
        $id = $this->segmentAfter($tail, 'products');

        if ($id === '') {
            return match ($method) {
                'GET' => $this->listProducts($request),
                'POST' => $this->createProduct($request),
                default => $this->error('Method not allowed', 405),
            };
        }

        return match ($method) {
            'GET' => $this->showProduct($id),
            'PUT', 'POST' => $this->updateProduct($request, $id),
            'DELETE' => $this->deleteProduct($id),
            default => $this->error('Method not allowed', 405),
        };
    }

    private function listProducts(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $result = $this->products->search($this->businessId(), [
            'subsite_id' => $this->subsiteId(),
            'keyword' => (string) $request->query('keyword', ''),
            'source' => (string) $request->query('source', ''),
            'category_id' => (string) $request->query('category_id', ''),
            'tag_id' => (string) $request->query('tag_id', ''),
        ], ($page - 1) * $perPage, $perPage);

        return $this->ok([
            'items' => array_map(fn (array $p): array => $this->withRelations($p), $result['items']),
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    private function showProduct(string $id): Response
    {
        $product = $this->products->findById($this->businessId(), $id);
        if ($product === null) {
            return $this->error('Sản phẩm không tồn tại.', 404);
        }

        return $this->ok(['product' => $this->withRelations($product)]);
    }

    private function createProduct(Request $request): Response
    {
        $body = $this->body($request);
        $body['store_id'] = $this->storeId();
        $body['subsite_id'] = $this->subsiteId();
        $body['source'] = 'manual';

        $product = $this->products->save($this->businessId(), $body);
        $this->syncProductRelations($product['external_id'], $body);

        return $this->ok(['product' => $this->withRelations($product)], 201);
    }

    private function updateProduct(Request $request, string $id): Response
    {
        $existing = $this->products->findById($this->businessId(), $id);
        if ($existing === null) {
            return $this->error('Sản phẩm không tồn tại.', 404);
        }

        $body = array_merge($existing, $this->body($request));
        $body['external_id'] = $id;
        $body['store_id'] = $this->storeId();
        $body['subsite_id'] = $this->subsiteId();

        $product = $this->products->save($this->businessId(), $body);
        $this->syncProductRelations($id, $this->body($request));

        return $this->ok(['product' => $this->withRelations($product)]);
    }

    private function deleteProduct(string $id): Response
    {
        return $this->ok(['deleted' => $this->products->delete($this->businessId(), $id)]);
    }

    private function categories(Request $request, string $method, string $tail): Response
    {
        $id = $this->segmentAfter($tail, 'categories');

        if ($id === '') {
            return match ($method) {
                'GET' => $this->listCategories($request),
                'POST' => $this->saveCategory($request, ''),
                default => $this->error('Method not allowed', 405),
            };
        }

        return match ($method) {
            'GET' => $this->showCategory($id),
            'PUT', 'POST' => $this->saveCategory($request, $id),
            'DELETE' => $this->deleteCategory($id),
            default => $this->error('Method not allowed', 405),
        };
    }

    private function listCategories(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(200, (int) $request->query('per_page', 100)));

        $result = $this->categories->search($this->businessId(), [
            'subsite_id' => $this->subsiteId(),
            'keyword' => (string) $request->query('keyword', ''),
        ], ($page - 1) * $perPage, $perPage, ['sort_order' => 'asc']);

        return $this->ok([
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    private function showCategory(string $id): Response
    {
        $category = $this->categories->findById($this->businessId(), $id);
        if ($category === null) {
            return $this->error('Danh mục không tồn tại.', 404);
        }

        return $this->ok(['category' => $category]);
    }

    private function saveCategory(Request $request, string $id): Response
    {
        $body = $this->body($request);
        if (trim((string) ($body['name'] ?? '')) === '') {
            throw new \InvalidArgumentException('Vui lòng nhập tên danh mục.');
        }

        $body['store_id'] = $this->storeId();
        $body['subsite_id'] = $this->subsiteId();
        if ($id !== '') {
            $body['external_id'] = $id;
        }

        return $this->ok(['category' => $this->categories->save($this->businessId(), $body)], $id === '' ? 201 : 200);
    }

    private function deleteCategory(string $id): Response
    {
        return $this->ok(['deleted' => $this->categories->delete($this->businessId(), $id)]);
    }

    private function tags(Request $request, string $method, string $tail): Response
    {
        $id = $this->segmentAfter($tail, 'tags');

        if ($id === '') {
            return match ($method) {
                'GET' => $this->listTags($request),
                'POST' => $this->saveTag($request, ''),
                default => $this->error('Method not allowed', 405),
            };
        }

        return match ($method) {
            'GET' => $this->showTag($id),
            'PUT', 'POST' => $this->saveTag($request, $id),
            'DELETE' => $this->deleteTag($id),
            default => $this->error('Method not allowed', 405),
        };
    }

    private function listTags(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(200, (int) $request->query('per_page', 100)));

        $result = $this->tags->search($this->businessId(), [
            'subsite_id' => $this->subsiteId(),
            'keyword' => (string) $request->query('keyword', ''),
        ], ($page - 1) * $perPage, $perPage);

        return $this->ok([
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    private function showTag(string $id): Response
    {
        $tag = $this->tags->findById($this->businessId(), $id);
        if ($tag === null) {
            return $this->error('Tag không tồn tại.', 404);
        }

        return $this->ok(['tag' => $tag]);
    }

    private function saveTag(Request $request, string $id): Response
    {
        $body = $this->body($request);
        if (trim((string) ($body['name'] ?? '')) === '') {
            throw new \InvalidArgumentException('Vui lòng nhập tên tag.');
        }

        $body['store_id'] = $this->storeId();
        $body['subsite_id'] = $this->subsiteId();
        if ($id !== '') {
            $body['external_id'] = $id;
        }

        return $this->ok(['tag' => $this->tags->save($this->businessId(), $body)], $id === '' ? 201 : 200);
    }

    private function deleteTag(string $id): Response
    {
        return $this->ok(['deleted' => $this->tags->delete($this->businessId(), $id)]);
    }

    /**
     * Enqueue a Nhanh catalog sync job via the queue (single import path).
     * The actual import runs in bookowl-queue (SyncEngine -> RunSyncJob).
     */
    private function import(Request $request): Response
    {
        $body = $this->body($request);
        $options = is_array($body['options'] ?? null) ? $body['options'] : [];
        $resource = trim((string) ($body['resource'] ?? $options['resource'] ?? 'products'));
        if ($resource === '') {
            $resource = 'products';
        }

        $options['subsite_id'] = $this->subsiteId();
        $options['store_id'] = $this->storeId();

        $service = $this->nhanhConnectionService();
        if ($service === null) {
            return $this->error('Dịch vụ đồng bộ Nhanh.vn chưa sẵn sàng.', 503);
        }

        $jobs = $service->startSync(SyncScope::account($this->userId), [$resource], $options);
        $ids = array_map(static fn ($job): int => (int) $job->id, $jobs);

        return $this->ok([
            'queued' => true,
            'resource' => $resource,
            'job_ids' => $ids,
            'message' => 'Đã đưa vào queue đồng bộ. Worker bookowl-queue sẽ xử lý.',
        ], 202);
    }

    private function preview(Request $request): Response
    {
        $body = $this->body($request);
        $options = is_array($body['options'] ?? null) ? $body['options'] : [];

        $result = $this->importer->previewImport(
            SyncScope::account($this->userId),
            $this->businessId(),
            $this->storeId(),
            $this->subsiteId(),
            $options,
        );

        return $this->ok($result, 200);
    }

    /**
     * Nhanh product-import scope for this sub-site: import everything,
     * only categories enabled (is_active) in BookPress, or an explicit
     * selection. The slice lives in the owner's Nhanh sync settings
     * (extensions.bookpress_product_import) and is mirrored to this
     * sub-site's config (nhanh_import) so the BookPress catalog import
     * path resolves the same state without a Nhanh settings lookup.
     */
    private function showImportSettings(): Response
    {
        return $this->ok($this->importSettingsPayload());
    }

    private function saveImportSettings(Request $request): Response
    {
        $body = $this->body($request);
        $extension = $this->importExtension();
        $context = $this->importSettingsContext();

        $slice = $extension->validateSettings([
            'mode' => $body['mode'] ?? 'all',
            'category_refs' => $body['category_refs'] ?? [],
        ], $context);

        $this->storeImportSettings($slice, $context);

        return $this->ok($this->importSettingsPayload());
    }

    /**
     * @return array<string, mixed>
     */
    private function importSettingsPayload(): array
    {
        $extension = $this->importExtension();
        $context = $this->importSettingsContext();
        $state = $extension->validateSettings($this->loadImportSettings($context), $context);

        return [
            'mode' => $state['mode'],
            'category_refs' => $state['category_refs'],
            'enabled_category_refs' => $extension->enabledCategoryRefs($context),
            'categories' => $extension->categories($context),
            'schema' => $extension->schemaGroups($context),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function importSettingsContext(): array
    {
        return [
            'scope' => SyncScope::account($this->userId),
            'business_id' => $this->businessId(),
            'store_id' => $this->storeId(),
            'subsite_id' => $this->subsiteId(),
        ];
    }

    private function importExtension(): BookPressProductImportExtension
    {
        $app = function_exists('app') ? app() : null;
        if ($app !== null && $app->has(BookPressProductImportExtension::class)) {
            $resolved = $app->make(BookPressProductImportExtension::class);
            if ($resolved instanceof BookPressProductImportExtension) {
                return $resolved;
            }
        }

        return new BookPressProductImportExtension($this->categories, $app);
    }

    /**
     * Sub-site config mirror (config.nhanh_import) wins when present —
     * it is the per-sub-site source the BookPress screens edit; otherwise
     * fall back to the owner's Nhanh sync settings slice.
     *
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function loadImportSettings(array $context): array
    {
        $mirror = $this->subsiteImportMirror();
        if ($mirror !== null) {
            return $mirror;
        }

        $service = $this->nhanhConnectionService();
        if ($service !== null) {
            try {
                return $service->extensionSettings(
                    SyncScope::account($this->userId),
                    BookPressProductImportExtension::KEY,
                    $context,
                );
            } catch (\Throwable) {
                // sync_settings not migrated yet — defaults apply.
            }
        }

        return $this->importExtension()->defaults($context);
    }

    /**
     * @param array<string, mixed> $slice validated extension slice
     * @param array<string, mixed> $context
     */
    private function storeImportSettings(array $slice, array $context): void
    {
        $this->storeSubsiteImportMirror($slice);

        $service = $this->nhanhConnectionService();
        if ($service !== null) {
            try {
                $service->saveExtensionSettings(
                    SyncScope::account($this->userId),
                    BookPressProductImportExtension::KEY,
                    $slice,
                    $context,
                );
            } catch (\Throwable) {
                // The mirror alone keeps the BookPress import path working.
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function subsiteImportMirror(): ?array
    {
        $repo = $this->subsiteRepository();
        if ($repo === null) {
            return null;
        }

        try {
            $result = $repo->search($this->businessId(), ['subsite_id' => $this->subsiteId()], 0, 1);
            $row = $result['items'][0] ?? null;
            $slice = is_array($row) ? ($row['config']['nhanh_import'] ?? null) : null;

            return is_array($slice) ? $slice : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $slice
     */
    private function storeSubsiteImportMirror(array $slice): void
    {
        $repo = $this->subsiteRepository();
        if ($repo === null) {
            return;
        }

        try {
            $result = $repo->search($this->businessId(), ['subsite_id' => $this->subsiteId()], 0, 1);
            $row = $result['items'][0] ?? null;
            if (!is_array($row)) {
                return;
            }
            $config = is_array($row['config'] ?? null) ? $row['config'] : [];
            $config['nhanh_import'] = $slice;
            $row['config'] = $config;
            $repo->save($this->businessId(), $row);
        } catch (\Throwable) {
            // Best-effort mirror; the Nhanh sync settings slice is primary.
        }
    }

    private function subsiteRepository(): ?\PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface
    {
        $app = function_exists('app') ? app() : null;
        $class = \PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface::class;
        if ($app === null || !$app->has($class)) {
            return null;
        }
        $resolved = $app->make($class);

        return $resolved instanceof $class ? $resolved : null;
    }

    private function nhanhConnectionService(): ?\PrestoWorld\Modules\NhanhSync\Service\NhanhConnectionService
    {
        $app = function_exists('app') ? app() : null;
        $class = 'PrestoWorld\\Modules\\NhanhSync\\Service\\NhanhConnectionService';
        if ($app === null || !$app->has($class)) {
            return null;
        }
        try {
            $resolved = $app->make($class);
        } catch (\Throwable) {
            return null;
        }

        return $resolved instanceof \PrestoWorld\Modules\NhanhSync\Service\NhanhConnectionService ? $resolved : null;
    }

    /**
     * Product link mapping: BookOwl local id ↔ Nhanh external_id, with
     * conflict detection (duplicate external_ids, products missing a Nhanh
     * link). Used by the POS "Liên kết Sản phẩm" screen to keep the two
     * systems in sync without id clashes.
     */
    private function productLinks(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(200, (int) $request->query('per_page', 50)));
        $keyword = trim((string) $request->query('keyword', ''));

        $result = $this->products->search($this->businessId(), [
            'subsite_id' => $this->subsiteId(),
            'keyword' => $keyword,
        ], ($page - 1) * $perPage, $perPage);

        // Detect duplicate Nhanh ids across the whole subsite so the UI can
        // flag rows that would clash on the next sync.
        $duplicates = method_exists($this->products, 'duplicateExternalIds')
            ? $this->products->duplicateExternalIds($this->subsiteId())
            : [];

        $items = array_map(static function (array $p) use ($duplicates): array {
            $externalId = (string) ($p['external_id'] ?? '');
            $conflict = $externalId !== '' && isset($duplicates[$externalId]);

            return [
                'local_id' => (string) ($p['id'] ?? ''),
                'external_id' => $externalId,
                'name' => (string) ($p['name'] ?? ''),
                'sku' => (string) ($p['sku'] ?? ''),
                'linked' => $externalId !== '',
                'conflict' => $conflict,
                'conflict_count' => $conflict ? ($duplicates[$externalId] ?? 0) : 0,
            ];
        }, $result['items']);

        return $this->ok([
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
            'conflicts' => count($duplicates),
        ]);
    }

    /**
     * Orders synced from Nhanh.vn for this subsite. Read-only list with
     * search, status filter and pagination.
     */
    private function orders(Request $request, string $method, string $tail): Response
    {
        if ($method !== 'GET') {
            return $this->error('Method not allowed', 405);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(200, (int) $request->query('per_page', 50)));
        $keyword = trim((string) $request->query('keyword', ''));
        $status = trim((string) $request->query('status', ''));

        $db = $this->db;
        $prefix = (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
        $table = $prefix . 'orders';

        if (!$db->hasTable($table)) {
            return $this->ok(['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage]);
        }

        $baseQuery = fn () => (function () use ($db, $table, $keyword, $status) {
            $q = $db->select('*')->from($table)->where('subsite_id', $this->subsiteId());
            if ($keyword !== '') {
                $like = '%' . $keyword . '%';
                $q->where(function ($w) use ($like) {
                    $w->where('code', 'LIKE', $like)->orWhere('customer_name', 'LIKE', $like);
                });
            }
            if ($status !== '') {
                $q->where('status', $status);
            }
            return $q;
        })();

        $total = (int) $baseQuery()->count();

        $rows = $baseQuery()
            ->orderBy('created_at', 'DESC')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->run()
            ->fetchAll();

        $resolver = new OrderCustomerTransformerResolver();
        $config = is_array($this->context['subsite']['config'] ?? null) ? $this->context['subsite']['config'] : [];

        $items = array_map(function ($row) use ($resolver, $config): array {
            $row = (array) $row;
            $payload = $row['payload'] ?? null;
            $itemCount = 0;
            $lineItems = [];
            $decoded = null;
            $products = null;
            if (is_string($payload) && $payload !== '') {
                $decoded = json_decode($payload, true);
                $products = $decoded['products'] ?? $decoded['items'] ?? null;
            }
            if (!is_array($products) && is_string($row['items'] ?? null) && $row['items'] !== '') {
                $products = json_decode((string) $row['items'], true);
            }
            if (is_array($products)) {
                $itemCount = count($products);
                foreach ($products as $product) {
                    if (!is_array($product)) {
                        continue;
                    }
                    $lineItems[] = [
                        'id' => (string) ($product['id'] ?? $product['product_id'] ?? $product['productId'] ?? ''),
                        'name' => (string) ($product['name'] ?? $product['title'] ?? ''),
                        'price' => (int) ($product['price'] ?? $product['displaySalePrice'] ?? $product['totalAmount'] ?? 0),
                        'quantity' => (int) ($product['quantity'] ?? $product['qty'] ?? 1),
                        'image' => (string) ($product['image'] ?? $product['cover'] ?? ''),
                    ];
                }
            }

            $customer = $resolver->transform($row, is_array($decoded) ? $decoded : null, $config);
            $payment = is_array($decoded['payment'] ?? null) ? $decoded['payment'] : [];
            $carrier = is_array($decoded['carrier'] ?? null) ? $decoded['carrier'] : [];
            $info = is_array($decoded['info'] ?? null) ? $decoded['info'] : [];

            $code = (string) ($row['code'] ?? '');
            $displayId = $code !== '' && $code !== (string) ($row['id'] ?? '')
                ? $code
                : $this->generateDisplayId((int) ($row['id'] ?? 0), (int) ($row['created_at'] ?? 0));

            return [
                'id' => (string) ($row['id'] ?? ''),
                'display_id' => $displayId,
                'external_id' => (string) ($row['external_id'] ?? ''),
                'code' => $code,
                'status' => (string) ($row['status'] ?? ''),
                'source' => (string) ($row['source'] ?? ''),
                'customer_name' => $customer['customer_name'],
                'customer_mobile' => $customer['customer_mobile'],
                'customer_email' => $customer['customer_email'],
                'customer_address' => $customer['customer_address'],
                'recipient_name' => $customer['recipient_name'],
                'recipient_mobile' => $customer['recipient_mobile'],
                'recipient_email' => $customer['recipient_email'],
                'recipient_address' => $customer['recipient_address'],
                'source_customer_name' => $customer['source_customer_name'],
                'source_customer_phone' => $customer['source_customer_phone'],
                'shipping_code' => (string) ($info['trackingCode'] ?? $row['shipping_code'] ?? ''),
                'shipping_carrier' => (string) ($carrier['name'] ?? ''),
                'payment_method' => (string) ($payment['method'] ?? ''),
                'notes' => (string) ($info['description'] ?? ''),
                'total_amount' => (int) ($row['total_amount'] ?? 0),
                'item_count' => $itemCount,
                'items' => $lineItems,
                'created_at' => (int) ($row['created_at'] ?? 0),
            ];
        }, $rows);

        return $this->ok([
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * Generate a human-friendly, stable display id for an order row.
     * Format: ORD-<ymd>-<random alnum>. Derived from row id + created_at so
     * it never changes between requests.
     */
    private function generateDisplayId(int $rowId, int $createdAt): string
    {
        $date = $createdAt > 0 ? date('ymd', $createdAt) : date('ymd');
        $hash = strtoupper(substr(md5($rowId . ':' . $createdAt), 0, 6));

        return 'ORD-' . $date . '-' . $hash;
    }

    /**
     * Sync activity log: system / batch / item events from bow_sync_logs.
     * Read-only, filterable by level, category and resource.
     */
    private function logs(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(200, (int) $request->query('per_page', 50)));
        $level = trim((string) $request->query('level', ''));
        $category = trim((string) $request->query('category', ''));
        $resource = trim((string) $request->query('resource', ''));
        $keyword = trim((string) $request->query('keyword', ''));

        $db = $this->db;
        $prefix = (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
        $table = $prefix . 'sync_logs';

        if (!$db->hasTable($table)) {
            return $this->ok(['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage]);
        }

        $buildQuery = function () use ($db, $table, $level, $category, $resource, $keyword) {
            $q = $db->select('*')->from($table);
            if ($level !== '') {
                $q->where('level', $level);
            }
            if ($category !== '') {
                $q->where('category', $category);
            }
            if ($resource !== '') {
                $q->where('resource', $resource);
            }
            if ($keyword !== '') {
                $q->where('message', 'LIKE', '%' . $keyword . '%');
            }
            return $q;
        };

        $countQuery = function () use ($db, $table, $level, $category, $resource, $keyword) {
            $q = $db->select('COUNT(*)')->from($table);
            if ($level !== '') {
                $q->where('level', $level);
            }
            if ($category !== '') {
                $q->where('category', $category);
            }
            if ($resource !== '') {
                $q->where('resource', $resource);
            }
            if ($keyword !== '') {
                $q->where('message', 'LIKE', '%' . $keyword . '%');
            }
            return $q;
        };

        $totalRow = $countQuery()->run()->fetch();
        $total = is_array($totalRow) ? (int) ($totalRow['COUNT(*)'] ?? $totalRow[0] ?? 0) : (int) $totalRow;

        $rows = $buildQuery()
            ->orderBy('id', 'DESC')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->run()
            ->fetchAll();

        $items = array_map(static function ($row): array {
            $row = (array) $row;
            return [
                'id' => (string) ($row['id'] ?? ''),
                'level' => (string) ($row['level'] ?? 'info'),
                'category' => (string) ($row['category'] ?? 'system'),
                'platform' => (string) ($row['platform'] ?? ''),
                'resource' => (string) ($row['resource'] ?? ''),
                'message' => (string) ($row['message'] ?? ''),
                'created_at' => (int) ($row['created_at'] ?? 0),
            ];
        }, $rows);

        return $this->ok([
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * Truncate the sync log table. Reclaims space and gives a clean slate.
     */
    private function clearLogs(): Response
    {
        $db = $this->db;
        $prefix = (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
        $table = $prefix . 'sync_logs';

        if (!$db->hasTable($table)) {
            return $this->ok(['deleted' => 0]);
        }

        $countRow = $db->select('COUNT(*)')->from($table)->run()->fetch();
        $deleted = is_array($countRow) ? (int) ($countRow['COUNT(*)'] ?? $countRow[0] ?? 0) : (int) $countRow;

        $db->execute('DELETE FROM ' . $table);

        return $this->ok(['deleted' => $deleted]);
    }

    /**
     * Customers synced from Nhanh.vn for this subsite. Read-only list with
     * search and pagination.
     */
    private function customers(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(200, (int) $request->query('per_page', 50)));
        $keyword = trim((string) $request->query('keyword', ''));

        $db = $this->db;
        $prefix = (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
        $table = $prefix . 'customers';

        if (!$db->hasTable($table)) {
            return $this->ok(['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage]);
        }

        $buildQuery = function () use ($db, $table, $keyword) {
            $q = $db->select('*')->from($table)->where('subsite_id', $this->subsiteId());
            if ($keyword !== '') {
                $like = '%' . $keyword . '%';
                $q->where(function ($w) use ($like) {
                    $w->where('name', 'LIKE', $like)
                        ->orWhere('mobile', 'LIKE', $like)
                        ->orWhere('email', 'LIKE', $like)
                        ->orWhere('code', 'LIKE', $like);
                });
            }
            return $q;
        };

        $totalRow = $db->select('COUNT(*)')->from($table)->where('subsite_id', $this->subsiteId())->run()->fetch();
        $total = is_array($totalRow) ? (int) ($totalRow['COUNT(*)'] ?? $totalRow[0] ?? 0) : (int) $totalRow;

        $rows = $buildQuery()
            ->orderBy('updated_at', 'DESC')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->run()
            ->fetchAll();

        $items = array_map(static function ($row): array {
            $row = (array) $row;
            return [
                'id' => (string) ($row['id'] ?? ''),
                'external_id' => (string) ($row['external_id'] ?? ''),
                'code' => (string) ($row['code'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'mobile' => (string) ($row['mobile'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'updated_at' => (int) ($row['updated_at'] ?? 0),
            ];
        }, $rows);

        return $this->ok([
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * @param array<string, mixed> $product
     *
     * @return array<string, mixed>
     */
    private function withRelations(array $product): array
    {
        $id = (string) ($product['external_id'] ?? '');
        $product['categories'] = $this->products->categoriesOf($this->businessId(), $id);
        $product['tags'] = $this->products->tagsOf($this->businessId(), $id);

        return $product;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function syncProductRelations(string $productId, array $body): void
    {
        if (array_key_exists('category_ids', $body)) {
            $this->products->syncCategories($this->businessId(), $productId, (array) $body['category_ids']);
        }

        if (array_key_exists('tag_ids', $body)) {
            $this->products->syncTags($this->businessId(), $productId, (array) $body['tag_ids']);
        }
    }

    private function segmentAfter(string $tail, string $resource): string
    {
        if ($tail === $resource) {
            return '';
        }

        if (str_starts_with($tail, $resource . '/')) {
            return substr($tail, strlen($resource) + 1);
        }

        return '';
    }

    private function base(string $siteId): string
    {
        $prefix = rtrim((string) app()->config('bookpress.route_prefix', '/bookpress'), '/');

        return $prefix . '/api/' . $siteId . '/catalog';
    }
}
