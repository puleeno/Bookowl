<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use PrestoWorld\Modules\Ecommerce\Domain\Inventory\Contracts\StockDriverInterface;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public Inventory API — real-time stock query for connected channels.
 *
 * Routes:
 *   GET  /api/inventory/stock/{variantExternalId}  stock for one variant
 *   GET  /api/inventory/stock                      list stock (search/filter/pagination)
 *
 * This is the channel-facing inventory API described in the inventory API
 * documentation: e-commerce platforms, POS, and other systems query current
 * stock levels to avoid oversell and keep listings in sync.
 */
final class InventoryController
{
    public function __construct(
        protected Application $app,
        protected StockDriverInterface $stock,
    ) {
    }

    public function handle(Request $request, ?string $variantExternalId = null): Response
    {
        $method = strtoupper($request->method());
        $path = rtrim($request->path(), '/');

        if ($method !== 'GET') {
            return $this->error('Method not allowed', 405);
        }

        if ($variantExternalId !== null && $variantExternalId !== '') {
            return $this->getStock((string) $variantExternalId);
        }

        if ($path === '/api/inventory/stock') {
            return $this->listStock($request);
        }

        return $this->error('Not found', 404);
    }

    private function getStock(string $variantExternalId): Response
    {
        $stock = $this->stock->getStock($variantExternalId);

        return Response::json([
            'success' => true,
            'data' => $stock,
        ]);
    }

    private function listStock(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(1, min(200, $perPage));

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'sort' => (string) $request->query('sort', 'title'),
            'order' => (string) $request->query('order', 'asc'),
        ];

        $result = $this->stock->listItems($filters, $page, $perPage);

        return Response::json([
            'success' => true,
            'data' => $result,
        ]);
    }

    private function error(string $message, int $status): Response
    {
        return Response::json(['success' => false, 'error' => $message], $status);
    }
}
