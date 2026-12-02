<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookCatalog\Contracts\ChannelProductRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Channel publish API for a single BookPress sub-site.
 *
 * Endpoints (scoped to one siteId — the specific Bookpress this integration
 * targets):
 *
 *   GET  /bookpress/api/{siteId}/channel/pending?platform=oreka
 *     → danh sách sách chưa đăng lên nền tảng `$platform` (bắt buộc).
 *     Truy xuất từ `channel_products` (channel = $platform, publish_status != 'published')
 *     hoặc sách mastery chưa có bản ghi channel_product cho kênh đó.
 *
 *   POST /bookpress/api/{siteId}/channel/published
 *     → đánh dấu một sách đã đăng lên nền tảng thành công (publish_status = 'published',
 *     published_at = now(), channel_product_id nếu có). Tuyco gọi sau khi upload
 *     thành công để loại sách ra khỏi danh sách pending các lần sau.
 */
final class ChannelPublishController extends AbstractSiteController
{
    public function __construct(
        SiteContextResolver $sites,
        private ChannelProductRepositoryInterface $channelProducts,
        private ProductMasterRepositoryInterface $productMasters,
        private ProductRepositoryInterface $products,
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
            $base = $this->channelBase($siteId);
            $tail = substr($path, strlen($base));
            $tail = $tail === false ? '' : trim($tail, '/');

            if ($tail === 'pending') {
                return $method === 'GET'
                    ? $this->listPending($request, $siteId)
                    : $this->error('Method not allowed', 405);
            }

            if ($tail === 'published') {
                return $method === 'POST'
                    ? $this->markPublished($request, $siteId)
                    : $this->error('Method not allowed', 405);
            }

            return $this->error('Not found', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Danh sách sách chưa đăng lên nền tảng `$platform`.
     *
     * @return Response
     */
    private function listPending(Request $request, string $siteId): Response
    {
        $platform = trim((string) $request->query('platform', ''));
        if ($platform === '') {
            throw new \InvalidArgumentException('Tham số `platform` là bắt buộc (ví dụ: oreka, shopee).');
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 50)));

        // Lấy channel_products của kênh này chưa published.
        $channelResult = $this->channelProducts->findByChannel(
            $this->businessId(),
            $platform,
            [],
            0,
            1000,
            []
        );

        $publishedExternalIds = [];
        foreach ($channelResult['items'] as $cp) {
            if ((string) ($cp['publish_status'] ?? '') === 'published') {
                $publishedExternalIds[] = (string) ($cp['external_id'] ?? '');
            }
        }

        // Lấy sách từ bookpress catalog (bow_products qua ProductRepository)
        // trừ những external_id đã published trên kênh này.
        $result = $this->products->search(
            $this->businessId(),
            [
                'subsite_id' => $this->subsiteId(),
                'keyword' => (string) $request->query('keyword', ''),
            ],
            ($page - 1) * $perPage,
            $perPage,
        );

        $items = [];
        foreach ($result['items'] as $product) {
            $externalId = (string) ($product['external_id'] ?? '');
            if (in_array($externalId, $publishedExternalIds, true)) {
                continue;
            }

            // Lấy thông tin chi tiết từ product_masters (cover_image, authors, …)
            $master = $this->productMasters->find($this->businessId(), $externalId);

            $items[] = array_merge($product, [
                'master' => $master,
                'platform' => $platform,
                'not_published_on' => $platform,
            ]);
        }

        return $this->ok([
            'platform' => $platform,
            'site_id' => $siteId,
            'business_id' => $this->businessId(),
            'subsite_id' => $this->subsiteId(),
            'items' => array_values($items),
            'total' => count($items),
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * Đánh dấu sách đã đăng lên nền tảng thành công.
     *
     * Body:
     *   {
     *     "external_id": "sách-external-id",
     *     "platform": "oreka",
     *     "channel_product_id": "oreka-product-id-123",
     *     "channel_url": "https://oreka.com/products/123"
     *   }
     *
     * @return Response
     */
    private function markPublished(Request $request, string $siteId): Response
    {
        $body = $this->body($request);
        $externalId = trim((string) ($body['external_id'] ?? ''));
        $platform = trim((string) ($body['platform'] ?? ''));
        $channelProductId = (string) ($body['channel_product_id'] ?? '');
        $channelUrl = (string) ($body['channel_url'] ?? '');

        if ($externalId === '') {
            throw new \InvalidArgumentException('Tham số `external_id` là bắt buộc.');
        }
        if ($platform === '') {
            throw new \InvalidArgumentException('Tham số `platform` là bắt buộc.');
        }

        // Tìm hoặc tạo channel_product bản ghi, rồi set published.
        $existing = $this->channelProducts->find($this->businessId(), $externalId);

        $data = [
            'external_id' => $externalId,
            'channel' => $platform,
            'business_id' => $this->businessId(),
            'variant_id' => 0,
            'master_id' => 0,
            'sku' => (string) ($body['sku'] ?? ''),
            'status' => 'active',
            'publish_status' => 'published',
            'published_at' => time(),
            'channel_product_id' => $channelProductId,
            'channel_url' => $channelUrl,
            'payload' => ['marked_by' => 'tuyco', 'marked_at' => time()],
        ];

        if ($existing !== null) {
            $data['id'] = $existing['id'] ?? null;
        }

        $this->channelProducts->save($this->businessId(), $data);

        return $this->ok([
            'external_id' => $externalId,
            'platform' => $platform,
            'publish_status' => 'published',
            'published_at' => $data['published_at'],
        ]);
    }

    private function channelBase(string $siteId): string
    {
        $prefix = rtrim((string) app()->config('bookpress.route_prefix', '/bookpress'), '/');

        return $prefix . '/api/' . $siteId . '/channel';
    }
}
