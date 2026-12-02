<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Controllers\Http;

use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Contracts\BookCopyRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Contracts\PositionRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Contracts\TitleRepositoryInterface;
use PrestoWorld\Modules\Ecommerce\Domain\Inventory\Contracts\LocationRepositoryInterface;
use PrestoWorld\Modules\Ecommerce\Domain\Inventory\Contracts\StockRepositoryInterface;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

final class BookPositionController
{
    public function __construct(protected Application $app) {}

    /* =================================================================== */
    /* Positions (ô kệ)                                                    */
    /* =================================================================== */

    public function positions(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);

            return Response::json($repo->search($businessId, $this->filters($request, ['code', 'shelf', 'warehouse', 'status']), $this->offset($request), $this->limit($request)));
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy danh sách ô kệ: ' . $e->getMessage()], 500);
        }
    }

    public function savePosition(Request $request, string $code = null): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $data = $request->getJson() ?? [];
            if ($code !== null && $code !== '') {
                $data['code'] = $code;
            }

            $existing = $repo->findByCode($businessId, $data['code'] ?? '');
            $saved = $repo->save($businessId, $data);

            return Response::json($saved, $existing === null ? 201 : 200);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lưu ô kệ: ' . $e->getMessage()], 500);
        }
    }

    public function getPosition(Request $request, string $code): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $item = $repo->findByCode($businessId, $code);
            if ($item === null) {
                return Response::json(['error' => 'Không tìm thấy ô kệ.'], 404);
            }

            return Response::json($item);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy ô kệ: ' . $e->getMessage()], 500);
        }
    }

    public function deletePosition(Request $request, string $code): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $deleted = $repo->delete($businessId, $code);

            return Response::json(['deleted' => $deleted], $deleted ? 200 : 404);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi xóa ô kệ: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Titles (đầu sách)                                                   */
    /* =================================================================== */

    public function titles(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(TitleRepositoryInterface::class);

            return Response::json($repo->search($businessId, $this->filters($request, ['title', 'author', 'publisher', 'position_code', 'status']), $this->offset($request), $this->limit($request)));
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy danh sách đầu sách: ' . $e->getMessage()], 500);
        }
    }

    public function searchProduct(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->app->make(ProductRepositoryInterface::class);

            $keyword = (string) $request->query('keyword', '');
            $status = (string) $request->query('status', '');
            $publisher = (string) $request->query('publisher', '');
            $subsiteId = (string) $request->query('subsite_id', '');

            $filters = [];
            if ($keyword !== '') {
                $filters['keyword'] = $keyword;
            }
            if ($status !== '') {
                $filters['is_active'] = $status === 'active' ? true : ($status === 'inactive' ? false : null);
                if ($filters['is_active'] === null) { unset($filters['is_active']); }
            }
            if ($publisher !== '') {
                $filters['brand_id'] = $publisher; // reuse publisher field as brand filter
            }
            if ($subsiteId !== '') {
                $filters['subsite_id'] = $subsiteId;
            }

            $result = $repo->search($businessId, $filters, $this->offset($request), $this->limit($request));

            // Chuẩn hóa lại dữ liệu trả về cho React component.
            $items = [];
            foreach ((array) ($result['items'] ?? []) as $row) {
                $items[] = [
                    'external_id' => $row['external_id'] ?? '',
                    'sku' => $row['sku'] ?? '',
                    'title' => $row['name'] ?? $row['title'] ?? '',
                    'authors' => $row['authors'] ?? [],
                    'publisher' => $row['publisher'] ?? '',
                    'publication_year' => $row['publication_year'] ?? null,
                    'isbn_13' => $row['isbn_13'] ?? '',
                    'status' => $row['status'] ?? 'active',
                ];
            }

            return Response::json(['items' => $items, 'total' => (int) ($result['total'] ?? 0)]);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi tìm sản phẩm BookPress: ' . $e->getMessage()], 500);
        }
    }

    public function saveTitle(Request $request, string $id = null): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(TitleRepositoryInterface::class);
            $data = $request->getJson() ?? [];
            if ($id !== null && $id !== '') {
                $data['id'] = $id;
            }

            $existing = $id !== null ? $repo->findById($businessId, $id) : null;
            $saved = $repo->save($businessId, $data);

            return Response::json($saved, $existing === null ? 201 : 200);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lưu đầu sách: ' . $e->getMessage()], 500);
        }
    }

    public function getTitle(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(TitleRepositoryInterface::class);
            $item = $repo->findById($businessId, $id);
            if ($item === null) {
                return Response::json(['error' => 'Không tìm thấy đầu sách.'], 404);
            }

            return Response::json($item);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy đầu sách: ' . $e->getMessage()], 500);
        }
    }

    public function titleByKey(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(TitleRepositoryInterface::class);

            $title = (string) $request->query('title', '');
            $author = (string) $request->query('author', '');
            $publisher = (string) $request->query('publisher', '');
            $yearQuery = $request->query('publication_year', null);
            $publicationYear = $yearQuery === null || $yearQuery === '' ? null : (int) $yearQuery;

            if ($title === '' || $author === '' || $publisher === '') {
                return Response::json(['error' => 'title, author, publisher là bắt buộc.'], 422);
            }

            $item = $repo->findByKey($businessId, $title, $author, $publisher, $publicationYear);
            if ($item === null) {
                return Response::json(['error' => 'Không tìm thấy đầu sách theo khóa này.'], 404);
            }

            return Response::json($item);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi tìm đầu sách theo khóa: ' . $e->getMessage()], 500);
        }
    }

    public function deleteTitle(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(TitleRepositoryInterface::class);
            $deleted = $repo->delete($businessId, $id);

            return Response::json(['deleted' => $deleted], $deleted ? 200 : 404);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi xóa đầu sách: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Book copies (quyển sách/lô sách)                                    */
    /* =================================================================== */

    public function copies(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(BookCopyRepositoryInterface::class);

            return Response::json($repo->search($businessId, $this->filters($request, ['title_id', 'copy_code', 'condition', 'status']), $this->offset($request), $this->limit($request)));
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy danh sách quyển sách: ' . $e->getMessage()], 500);
        }
    }

    public function saveCopy(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(BookCopyRepositoryInterface::class);
            $data = $request->getJson() ?? [];

            $existing = $repo->findByCopyCode($businessId, $data['copy_code'] ?? '');
            $saved = $repo->save($businessId, $data);

            return Response::json($saved, $existing === null ? 201 : 200);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lưu quyển sách: ' . $e->getMessage()], 500);
        }
    }

    public function getCopy(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(BookCopyRepositoryInterface::class);
            $item = $repo->findById($businessId, $id);
            if ($item === null) {
                return Response::json(['error' => 'Không tìm thấy quyển sách.'], 404);
            }

            return Response::json($item);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy quyển sách: ' . $e->getMessage()], 500);
        }
    }

    public function deleteCopy(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(BookCopyRepositoryInterface::class);
            $deleted = $repo->delete($businessId, $id);

            return Response::json(['deleted' => $deleted], $deleted ? 200 : 404);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi xóa quyển sách: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Quyển sách theo vị trí (ô kệ)                                       */
    /* =================================================================== */

    public function copiesByPosition(Request $request, string $code): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(BookCopyRepositoryInterface::class);

            $items = $repo->copiesByPosition($businessId, $code);

            return Response::json(['items' => $items, 'total' => count($items)]);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy quyển theo vị trí: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Tồn kho (tích hợp với module Inventory)                             */
    /* =================================================================== */

    public function positionStock(Request $request, string $code): Response
    {
        try {
            $businessId = $this->businessId($request);
            $positionRepo = $this->repo(PositionRepositoryInterface::class);
            $position = $positionRepo->findByCode($businessId, $code);
            if ($position === null) {
                return Response::json(['error' => 'Không tìm thấy ô kệ.'], 404);
            }

            $stockRepo = $this->stockRepo();
            $locationId = (string) ($position['inventory_location_id'] ?? '');

            if ($locationId === '') {
                return Response::json([
                    'position_code' => $code,
                    'inventory_location_id' => null,
                    'message' => 'Ô kệ chưa liên kết với kho Inventory. Vui lòng chọn ô lưu kho trong module Inventory.',
                    'items' => [],
                    'total' => 0,
                ]);
            }

            $items = $stockRepo->findByLocation($businessId, $locationId);

            return Response::json([
                'position_code' => $code,
                'inventory_location_id' => $locationId,
                'items' => $items,
                'total' => count($items),
            ]);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy tồn kho tại ô: ' . $e->getMessage()], 500);
        }
    }

    public function searchStock(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $keyword = (string) $request->query('keyword', '');
            if ($keyword === '') {
                return Response::json(['error' => 'keyword là bắt buộc.'], 422);
            }

            // Tìm sản phẩm BookPress qua keyword để lấy external_id, sau đó tìm variants và stock.
            $productRepo = $this->productRepo();
            $products = $productRepo->search($businessId, ['keyword' => $keyword], 0, 20);

            $masterItems = [];
            foreach ((array) ($products['items'] ?? []) as $p) {
                $externalId = (string) ($p['external_id'] ?? '');
                if (!$externalId) {
                    continue;
                }

                $stockRepo = $this->stockRepo();
                $stocks = $stockRepo->findByVariantOption($businessId, $externalId);

                $masterItems[] = [
                    'product_external_id' => $externalId,
                    'title' => $p['name'] ?? $p['title'] ?? '',
                    'sku' => $p['sku'] ?? '',
                    'stocks' => $stocks,
                ];
            }

            return Response::json(['items' => $masterItems, 'total' => count($masterItems)]);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi tìm tồn kho: ' . $e->getMessage()], 500);
        }
    }

    public function adjustStock(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $copyRepo = $this->repo(BookCopyRepositoryInterface::class);
            $copy = $copyRepo->findById($businessId, $id);
            if ($copy === null) {
                return Response::json(['error' => 'Không tìm thấy quyển sách.'], 404);
            }

            $data = (array) ($request->getJson() ?? []);

            $operation = (string) ($data['operation'] ?? 'add'); // add | subtract | set
            $quantity = (int) ($data['quantity'] ?? 0);
            $reason = (string) ($data['reason'] ?? 'manual');
            $referenceId = $data['reference_id'] ?? null;

            if (!in_array($operation, ['add', 'subtract', 'set'], true)) {
                return Response::json(['error' => 'operation phải là add, subtract hoặc set.'], 422);
            }

            $stockRepo = $this->stockRepo();

            // Tìm stock item qua copy_code (barcode) -> variant_option_external_id.
            // copy_code là barcode, không trực tiếp là variant_option_external_id.
            // Tìm qua product_external_id của title liên kết (bow_products).
            $titleRepo = $this->repo(TitleRepositoryInterface::class);
            $title = $titleRepo->findById($businessId, (string) ($copy['title_id'] ?? ''));
            $productExternalId = (string) ($title['product_external_id'] ?? '');

            if ($productExternalId === '') {
                return Response::json([
                    'error' => 'Quyển sách chưa liên kết với sản phẩm BookPress. Không thể điều chỉnh tồn kho Inventory.',
                ], 422);
            }

            $stocks = $stockRepo->findByVariantOption($businessId, $productExternalId);
            if (empty($stocks)) {
                return Response::json([
                    'error' => 'Không tìm thấy tồn kho Inventory cho sản phẩm BookPress này.',
                ], 422);
            }

            // Điều chỉnh trên stock item đầu tiên tại location liên kết với ô kệ (nếu có).
            $stockItem = $stocks[0];
            $stockExternalId = $stockItem['external_id'] ?? null;

            if (!$stockExternalId) {
                return Response::json(['error' => 'Stock item không có external_id.'], 500);
            }

            $result = $stockRepo->adjustStock(
                $businessId,
                $stockExternalId,
                $quantity,
                $operation,
                $reason,
                $referenceId,
            );

            return Response::json([
                'copy_id' => $id,
                'copy_code' => $copy['copy_code'] ?? '',
                'product_external_id' => $productExternalId,
                'result' => $result,
            ]);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi điều chỉnh tồn kho: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Warehouses (kho vật lý - cấp cao nhất trong cây vị trí)             */
    /* =================================================================== */

    public function searchWarehouses(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);

            return Response::json($repo->searchWarehouses($businessId, $this->filters($request, ['code', 'name', 'type', 'is_active', 'is_default']), $this->offset($request), $this->limit($request)));
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy danh sách kho: ' . $e->getMessage()], 500);
        }
    }

    public function saveWarehouse(Request $request, string $id = null): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $data = (array) ($request->getJson() ?? []);

            if ($id !== null && $id !== '') {
                $data['id'] = $id;
            }

            $saved = $repo->saveWarehouse($businessId, $data);

            return Response::json($saved, 200);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lưu kho: ' . $e->getMessage()], 500);
        }
    }

    public function getWarehouse(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $item = $repo->findWarehouseById($businessId, $id);
            if ($item === null) {
                return Response::json(['error' => 'Không tìm thấy kho.'], 404);
            }

            return Response::json($item);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy kho: ' . $e->getMessage()], 500);
        }
    }

    public function deleteWarehouse(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $deleted = $repo->deleteWarehouse($businessId, $id);

            return Response::json(['deleted' => $deleted], $deleted ? 200 : 404);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi xóa kho: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Shelves (kệ - cấp giữa trong cây vị trí)                            */
    /* =================================================================== */

    public function searchShelves(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);

            return Response::json($repo->searchShelves($businessId, $this->filters($request, ['warehouse_id', 'code', 'name', 'is_active']), $this->offset($request), $this->limit($request)));
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy danh sách kệ: ' . $e->getMessage()], 500);
        }
    }

    public function saveShelf(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $data = (array) ($request->getJson() ?? []);

            $saved = $repo->saveShelf($businessId, $data);

            return Response::json($saved, 200);
        } catch (\InvalidArgumentException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lưu kệ: ' . $e->getMessage()], 500);
        }
    }

    public function getShelf(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $item = $repo->findShelfById($businessId, $id);
            if ($item === null) {
                return Response::json(['error' => 'Không tìm thấy kệ.'], 404);
            }

            return Response::json($item);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy kệ: ' . $e->getMessage()], 500);
        }
    }

    public function deleteShelf(Request $request, string $id): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);
            $deleted = $repo->deleteShelf($businessId, $id);

            return Response::json(['deleted' => $deleted], $deleted ? 200 : 404);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi xóa kệ: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Cây kho đa cấp (Composite Pattern)                                  */
    /* =================================================================== */

    public function getTree(Request $request): Response
    {
        try {
            $businessId = $this->businessId($request);
            $repo = $this->repo(PositionRepositoryInterface::class);

            $tree = $repo->getTree($businessId);

            return Response::json(['items' => $tree, 'total' => count($tree)]);
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Lỗi lấy cây kho: ' . $e->getMessage()], 500);
        }
    }

    /* =================================================================== */
    /* Helpers                                                              */
    /* =================================================================== */

    /**
     * @template T of object
     * @param class-string<T> $interface
     * @return T
     */
    private function repo(string $interface): object
    {
        $obj = $this->app->make($interface);
        assert($obj instanceof $interface);

        return $obj;
    }

    private function stockRepo(): StockRepositoryInterface
    {
        $obj = $this->app->make(StockRepositoryInterface::class);
        assert($obj instanceof StockRepositoryInterface);

        return $obj;
    }

    private function productRepo(): ProductRepositoryInterface
    {
        $obj = $this->app->make(ProductRepositoryInterface::class);
        assert($obj instanceof ProductRepositoryInterface);

        return $obj;
    }

    private function businessId(Request $request): string
    {
        $value = (string) ($request->query('business_id', '') ?: (($request->getJson() ?? [])['business_id'] ?? ''));
        if ($value === '') {
            $value = (string) ($this->app->config('book-position.business_id', '') ?: '');
        }

        return $value;
    }

    /**
     * @param list<string> $keys
     * @return array<string, string>
     */
    private function filters(Request $request, array $keys): array
    {
        $filters = [];
        foreach ($keys as $key) {
            $value = $request->query($key);
            if ($value !== null && $value !== '') {
                $filters[$key] = (string) $value;
            }
        }

        return $filters;
    }

    private function offset(Request $request): int
    {
        $page = max(1, (int) $request->query('page', 1));
        $limit = $this->limit($request);

        return ($page - 1) * $limit;
    }

    private function limit(Request $request): int
    {
        $default = (int) ($this->app->config('book-position.per_page_default', 50) ?: 50);
        $max = (int) ($this->app->config('book-position.per_page_max', 200) ?: 200);

        return max(1, min($max, (int) $request->query('per_page', $default)));
    }
}
