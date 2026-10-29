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
}
