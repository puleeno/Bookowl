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
        $credentials = $query['credentials'] ?? [];
        $accessToken = (string) ($credentials['accessToken'] ?? $query['accessToken'] ?? '');

        $body = [
            'filters' => is_array($query['filters'] ?? null) ? $query['filters'] : [],
            'paginator' => ['size' => max(1, min(100, (int) ($query['pageSize'] ?? $query['page_size'] ?? 50)))],
        ];

        if (isset($query['next']) && $query['next'] !== null && $query['next'] !== '') {
            $body['paginator']['next'] = $query['next'];
        }

        return $this->client->postWithAuth('pos', '/v3.0/product/list', $accessToken, [
            'appId' => (string) ($credentials['appId'] ?? $query['appId'] ?? ''),
            'businessId' => (string) ($credentials['businessId'] ?? $query['businessId'] ?? ''),
        ], $body)['body'] ?? [];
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
     * Categories: filters + paginator in body, credentials in query, Authorization header.
     *
     * @return array{code: int, data: array<string, mixed>, message?: string|array<string, mixed>}
     */
    private function categoryPage(string $path, array $query): array
    {
        $credentials = $query['credentials'] ?? [];
        $accessToken = (string) ($credentials['accessToken'] ?? $query['accessToken'] ?? '');

        $body = [
            'filters' => is_array($query['filters'] ?? null) ? $query['filters'] : [],
            'paginator' => ['size' => max(1, min(100, (int) ($query['pageSize'] ?? $query['page_size'] ?? 50)))],
        ];

        if (isset($query['next']) && $query['next'] !== null && $query['next'] !== '') {
            $body['paginator']['next'] = $query['next'];
        }

        return $this->client->postWithAuth('pos', $path, $accessToken, [
            'appId' => (string) ($credentials['appId'] ?? $query['appId'] ?? ''),
            'businessId' => (string) ($credentials['businessId'] ?? $query['businessId'] ?? ''),
        ], $body)['body'] ?? [];
    }
}
