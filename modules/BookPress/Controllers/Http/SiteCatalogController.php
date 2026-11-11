<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\CatalogImportService;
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
 */
final class SiteCatalogController extends AbstractSiteController
{
    public function __construct(
        SiteContextResolver $sites,
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private TagRepositoryInterface $tags,
        private CatalogImportService $importer,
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

    private function import(Request $request): Response
    {
        $body = $this->body($request);
        $options = is_array($body['options'] ?? null) ? $body['options'] : [];

        $summary = $this->importer->importProducts(
            SyncScope::account($this->userId),
            $this->businessId(),
            $this->storeId(),
            $this->subsiteId(),
            $options,
        );

        return $this->ok($summary, 201);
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
