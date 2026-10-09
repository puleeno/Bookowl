<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Controller API cho BookPress — quản lý store, subsite, domain, voucher, theme.
 * Dùng cho admin UI hoặc frontend SPA.
 */
final class BookPressController
{
    public function __construct(
        private Application $app,
    ) {}

    public function index(Request $request): Response
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        $storeRepo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);
        $subsiteRepo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface::class);

        $storeResult = $storeRepo->search($businessId, [], 0, 10, ['created_at' => 'DESC']);
        $subsiteResult = $subsiteRepo->search($businessId, [], 0, 10, ['created_at' => 'DESC']);

        return Response::json([
            'stores' => $storeResult['items'],
            'subsites' => $subsiteResult['items'],
        ]);
    }

    public function store(Request $request): Response
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        $data = $request->input();

        $storeRepo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);

        $result = $storeRepo->save($businessId, $data);

        return Response::json($result, 201);
    }

    public function show(Request $request, string $id): Response
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        $storeRepo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);

        $store = $storeRepo->findById($businessId, $id);

        if ($store === null) {
            return Response::json(['error' => 'Store not found'], 404);
        }

        return Response::json($store);
    }

    public function update(Request $request, string $id): Response
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        $data = $request->input();
        $data['external_id'] = $id;

        $storeRepo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);

        $result = $storeRepo->save($businessId, $data);

        return Response::json($result);
    }

    public function delete(Request $request, string $id): Response
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        $storeRepo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);

        $deleted = $storeRepo->delete($businessId, $id);

        return Response::json(['success' => $deleted]);
    }
}
