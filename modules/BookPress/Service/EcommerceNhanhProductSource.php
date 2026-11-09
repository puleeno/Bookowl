<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use PrestoWorld\Modules\BookPress\Contracts\NhanhProductSourceInterface;
use PrestoWorld\Modules\Ecommerce\Services\NhanhClient;

/**
 * Production implementation of NhanhProductSourceInterface backed by the
 * Ecommerce NhanhClient (real HTTP to Nhanh.vn).
 */
final class EcommerceNhanhProductSource implements NhanhProductSourceInterface
{
    public function __construct(
        private NhanhClient $client,
    ) {
    }

    /**
     * @return array{code: int, data: array<string, mixed>, message?: string|array<string, mixed>}
     */
    public function fetchProducts(array $query): array
    {
        return $this->client->post('pos', '/v3.0/product/list', $query, ['filters' => $query['filters'] ?? []])['body'] ?? [];
    }

    /**
     * @return array{code: int, data: array<string, mixed>, message?: string|array<string, mixed>}
     */
    public function fetchProductCategories(array $query): array
    {
        return $this->categoryPage('/v3.0/product/category', $query);
    }

    /**
     * @return array{code: int, data: array<string, mixed>, message?: string|array<string, mixed>}
     */
    public function fetchInternalCategories(array $query): array
    {
        return $this->categoryPage('/v3.0/product/internalcategory', $query);
    }

    /**
     * Categories are fetched with filters + paginator in the body (per the
     * Nhanh spec), credentials/page in the query string.
     *
     * @return array{code: int, data: array<string, mixed>, message?: string|array<string, mixed>}
     */
    private function categoryPage(string $path, array $query): array
    {
        $body = [
            'filters' => is_array($query['filters'] ?? null) ? $query['filters'] : [],
            'paginator' => ['size' => max(1, min(100, (int) ($query['pageSize'] ?? 50)))],
        ];

        return $this->client->post('pos', $path, $query, $body)['body'] ?? [];
    }
}
