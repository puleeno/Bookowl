<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Controller xử lý routing cho BookPress sub-sites.
 *
 * URL pattern: /bookpress/<site_id>/[page_type]/[slug]
 *
 * Controller này resolve site_id từ URL, tải store + subsite data,
 * sau đó render theme thông qua ContextLoader.
 */
final class SubsiteController
{
    public function __construct(
        private Application $app,
    ) {}

    public function handle(Request $request, string $siteId, string $pageType = 'home', string $slug = ''): Response
    {
        $subsite = $this->resolveSubsite($siteId);

        if ($subsite === null) {
            return Response::json(['error' => 'Subsite not found'], 404);
        }

        $store = $this->resolveStore($subsite['store_id'] ?? '');

        if ($store === null) {
            return Response::json(['error' => 'Store not found'], 404);
        }

        $pageData = $this->buildPageData($subsite, $store, $pageType, $slug);

        if ($pageType === 'catalog') {
            $pageData['products'] = $this->fetchCatalogProducts($store);
        }

        $html = $this->renderPage($request, $subsite, $store, $pageType, $pageData);

        return Response::html($html);
    }

    private function resolveSubsite(string $siteId): ?array
    {
        $resolver = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface::class);

        return $resolver->resolveBySiteId($siteId);
    }

    private function resolveStore(string $storeId): ?array
    {
        $repo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);

        return $repo->findById(
            (string) $this->app->config('bookpress.headless.business_id', ''),
            $storeId
        );
    }

    private function buildPageData(array $subsite, array $store, string $pageType, string $slug): array
    {
        $subsiteModel = \PrestoWorld\Modules\BookPress\Models\Subsite::fromArray($subsite);
        $storeModel = \PrestoWorld\Modules\BookPress\Models\Store::fromArray($store);

        return [
            'subsite' => $subsiteModel->toArray(),
            'store' => $storeModel->toArray(),
            'page_type' => $pageType,
            'slug' => $slug,
            'theme' => $store['theme'] ?? 'amber',
            'store_name' => $store['store_name'] ?? '',
            'store_slogan' => $store['slogan'] ?? '',
            'store_logo' => $store['logo'] ?? '',
            'store_banner' => $store['banner'] ?? '',
            'store_rating' => (float) ($store['rating'] ?? 0),
            'store_reviews' => (int) ($store['reviews_count'] ?? 0),
            'store_followers' => (int) ($store['followers_count'] ?? 0),
            'store_sales' => (int) ($store['sales_count'] ?? 0),
            'store_phone' => $store['phone'] ?? '',
            'store_email' => $store['email'] ?? '',
            'store_location' => $store['location'] ?? '',
            'subsite_id' => $subsite['subsite_id'] ?? '',
            'ssl_status' => $subsite['ssl_status'] ?? 'none',
            'is_custom_domain' => $subsite['custom_domain'] !== null && $subsite['custom_domain'] !== '',
            'store_domain' => $this->buildStoreDomain($subsite),
        ];
    }

    private function buildStoreDomain(array $subsite): string
    {
        $domainSuffix = (string) $this->app->config('bookpress.domain.suffix', 'bookpress.vn');

        if (!empty($subsite['custom_domain']) && $subsite['ssl_status'] === 'active') {
            return 'https://' . $subsite['custom_domain'];
        }

        return 'https://' . $subsite['subsite_id'] . '.' . $domainSuffix;
    }

    private function renderPage(
        Request $request,
        array $subsite,
        array $store,
        string $pageType,
        array $pageData
    ): string {
        $loader = $this->app->make(\PrestoWorld\Modules\ContextBuilder\ContextLoader::class);

        $contextType = new \PrestoWorld\Modules\ContextBuilder\ContextType(
            'bookpress',
            'BookPress Subsite',
            [
                'render_mode' => $subsite['theme'] ?? 'ssr',
                'regions' => ['header', 'content', 'sidebar', 'footer'],
            ]
        );

        $layoutPath = $loader->supports('bookpress/' . $pageType)
            ? 'bookpress/' . $pageType
            : 'bookpress/home';

        return $loader->renderTemplate($layoutPath, $pageData);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchCatalogProducts(array $store): array
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $ownerId = $store['owner_id'] ?? '';

        if ($ownerId === '' || !$this->app->has(\PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface::class)) {
            return [];
        }

        $repo = $this->app->make(\PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface::class);
        if (!$repo instanceof \PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface) {
            return [];
        }

        $result = $repo->search($businessId, ['owner_id' => $ownerId], 0, 12, ['created_at' => 'DESC']);

        return $result['items'];
    }
}
