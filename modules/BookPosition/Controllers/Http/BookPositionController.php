<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Controllers\Http;

use PrestoWorld\Modules\BookPosition\Contracts\BookCopyRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Contracts\PositionRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Contracts\TitleRepositoryInterface;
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
