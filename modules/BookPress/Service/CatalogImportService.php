<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\NhanhSync\Nhanh\NhanhSettings;
use PrestoWorld\Modules\Ecommerce\Services\NhanhClient;
use Witals\Framework\Application;

/**
 * Import products from Nhanh.vn into a BookPress sub-site's OWN catalog.
 *
 * The pull is performed with the store owner's scoped Nhanh credentials
 * (NhanhSettings::forScope — fails fast when the owner has not connected
 * Nhanh.vn, and never falls back to site-wide credentials). Imported rows are
 * written into pw_bookpress_products with source='nhanh' and
 * external_ref = the Nhanh product id, so a re-import upserts instead of
 * duplicating.
 */
final class CatalogImportService
{
    public function __construct(
        private NhanhClient $client,
        private ProductRepositoryInterface $products,
        private Application $app,
    ) {
    }

    /**
     * Pull Nhanh.vn products for the owner and upsert them into the catalog.
     *
     * @param array{max_pages?: int, page_size?: int, updated_at_from?: int} $options
     *
     * @return array{created: int, updated: int, total: int}
     */
    public function importProducts(
        SyncScope $scope,
        string $businessId,
        string $storeId,
        string $subsiteId,
        array $options = [],
    ): array {
        // Throws RuntimeException('Chưa kết nối Nhanh.vn cho tài khoản này.')
        // when this owner has no scoped connection — no site-wide fallback.
        $settings = $this->app->make(NhanhSettings::class)->forScope($scope);

        $credentials = $settings->credentials();
        $pageSize = max(1, min(100, (int) ($options['page_size'] ?? $settings->pageSize())));
        $maxPages = max(1, (int) ($options['max_pages'] ?? 20));

        $filters = [];
        if (isset($options['updated_at_from'])) {
            $filters['updatedAtFrom'] = (int) $options['updated_at_from'];
        }

        $created = 0;
        $updated = 0;
        $page = 1;

        do {
            $query = [
                'appId' => $credentials['appId'],
                'businessId' => $credentials['businessId'],
                'accessToken' => $credentials['accessToken'],
                'page' => $page,
                'pageSize' => $pageSize,
            ];

            $result = $this->client->post('pos', '/v3.0/product/list', $query, ['filters' => $filters]);
            $body = $result['body'];

            if (($body['code'] ?? 0) !== 1) {
                $message = $body['messages'] ?? $body['message'] ?? 'Nhanh API returned an error.';
                if (is_array($message)) {
                    $message = json_encode($message, JSON_UNESCAPED_UNICODE);
                }

                throw new \RuntimeException('Nhanh.vn: ' . (string) $message);
            }

            $data = is_array($body['data'] ?? null) ? $body['data'] : [];
            $items = $this->itemsFrom($data);

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $externalRef = (string) ($item['id'] ?? '');
                if ($externalRef === '') {
                    continue;
                }

                $existing = $this->products->findByExternalRef($businessId, $subsiteId, $externalRef);

                $this->products->save($businessId, array_merge(
                    $this->mapItem($item, $storeId, $subsiteId, $externalRef),
                    $existing !== null ? ['external_id' => $existing['external_id']] : [],
                ));

                $existing === null ? $created++ : $updated++;
            }

            $paginator = is_array($body['paginator'] ?? null) ? $body['paginator'] : [];
            $hasMore = isset($paginator['next']) && $paginator['next'] !== '' && $paginator['next'] !== null;
            $count = count($items);

            if ($count === 0 || (!$hasMore && $count < $pageSize)) {
                break;
            }

            $page++;
        } while ($page <= $maxPages);

        return ['created' => $created, 'updated' => $updated, 'total' => $created + $updated];
    }

    /**
     * Map a raw Nhanh.vn product item onto a BookPress catalog product.
     *
     * @param array<string, mixed> $item
     *
     * @return array<string, mixed>
     */
    private function mapItem(array $item, string $storeId, string $subsiteId, string $externalRef): array
    {
        $prices = is_array($item['prices'] ?? null) ? $item['prices'] : [];
        $inventory = is_array($item['inventory'] ?? null) ? $item['inventory'] : [];

        $images = [];
        if (!empty($item['image']) && is_string($item['image'])) {
            $images[] = $item['image'];
        }
        if (!empty($item['images']) && is_array($item['images'])) {
            $images = array_merge($images, array_values(array_filter($item['images'], 'is_string')));
        }

        return [
            'store_id' => $storeId,
            'subsite_id' => $subsiteId,
            'source' => 'nhanh',
            'external_ref' => $externalRef,
            'name' => (string) ($item['name'] ?? ''),
            'sku' => (string) ($item['code'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'price' => (int) ($prices['retail'] ?? 0),
            'sale_price' => isset($prices['sale']) ? (int) $prices['sale'] : null,
            'stock' => (int) ($inventory['remain'] ?? $inventory['available'] ?? 0),
            'image' => (string) ($item['image'] ?? ''),
            'images' => array_values(array_unique($images)),
            'is_active' => (bool) ($item['active'] ?? true),
            'payload' => $item,
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<array<string, mixed>>
     */
    private function itemsFrom(array $data): array
    {
        if (isset($data['items']) && is_array($data['items'])) {
            return $data['items'];
        }

        foreach ($data as $value) {
            if (is_array($value) && $value !== [] && array_is_list($value)) {
                return $value;
            }
        }

        return array_is_list($data) ? $data : [];
    }
}
