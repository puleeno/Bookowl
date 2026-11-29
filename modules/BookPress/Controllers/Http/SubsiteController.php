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
        // Set the framework-level multi-site context for this request so every
        // layer that scopes data by site (layouts, caches, context names) can
        // resolve it from the container instead of reaching into BookPress.
        $this->setSiteContext($siteId);

        $subsite = $this->resolveSubsite($siteId);

        if ($subsite === null) {
            return Response::json(['error' => 'Subsite not found'], 404);
        }

        $store = $this->resolveStore($siteId, $subsite);

        if ($store === null) {
            return Response::json(['error' => 'Store not found'], 404);
        }

        $pageData = $this->buildPageData($subsite, $store, $pageType, $slug);

        // Storefront product listing: replace the theme's hardcoded demo
        // products / categories / sort with the sub-site's real catalog.
        if ($pageType === 'catalog' || $pageType === 'home') {
            $pageData = array_merge($pageData, $this->catalogData($subsite, $pageType, $request));
        }

        // Product detail page: fetch the product by slug (external id),
        // scoped to the sub-site. Unknown / inactive products → 404.
        if ($pageType === 'product') {
            $productData = $this->productData($subsite, $slug);

            if (($productData['not_found'] ?? false) === true) {
                return Response::json(['error' => 'Product not found'], 404);
            }

            $pageData = array_merge($pageData, $productData);
        }

        $html = $this->renderPage($request, $subsite, $store, $pageType, $pageData);

        return Response::html($html);
    }

    /**
     * Build the SSR product detail data for a single product page.
     *
     * @param array<string, mixed> $subsite
     *
     * @return array<string, mixed>
     */
    private function productData(array $subsite, string $slug): array
    {
        $providerClass = \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider::class;
        if (!$this->app->has($providerClass)) {
            return ['not_found' => true];
        }

        /** @var \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider $provider */
        $provider = $this->app->make($providerClass);

        $subsiteId  = (string) ($subsite['subsite_id'] ?? '');
        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));

        return $provider->productDetail($subsiteId, $businessId, $slug);
    }

    /**
     * Build the SSR catalog fragments (product grid, category filter, sort,
     * search, pagination) for the home / catalog storefront pages.
     *
     * @param array<string, mixed> $subsite
     *
     * @return array<string, mixed>
     */
    private function catalogData(array $subsite, string $pageType, Request $request): array
    {
        $providerClass = \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider::class;
        if (!$this->app->has($providerClass)) {
            return [];
        }

        /** @var \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider $provider */
        $provider = $this->app->make($providerClass);

        $subsiteId = (string) ($subsite['subsite_id'] ?? '');
        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));

        if ($pageType === 'catalog') {
            return $provider->catalog($subsiteId, $businessId, $request->query());
        }

        return $provider->home($subsiteId, $businessId);
    }

    /**
     * Serve static sub-site assets referenced by rendered pages
     * (/bookpress/assets/index.js|css from modules/BookPress/public).
     */
    public function asset(Request $request, string $path): Response
    {
        // Reject path traversal — only basename files under public/.
        $safe = basename($path);
        $file = dirname(__DIR__, 2) . '/public/' . $safe;

        if ($safe === '' || !is_file($file)) {
            return Response::json(['error' => 'Asset not found'], 404);
        }

        $type = str_ends_with($safe, '.css') ? 'text/css' : (str_ends_with($safe, '.js') ? 'application/javascript' : 'application/octet-stream');

        return Response::html((string) file_get_contents($file), 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

private function setSiteContext(string $siteId): void
    {
        if ($siteId === '') {
            return;
        }

        $contextClass = \PrestoWorld\Site\Contracts\SiteContextInterface::class;
        if (!$this->app->has($contextClass)) {
            return;
        }

        /** @var \PrestoWorld\Site\Contracts\SiteContextInterface $ctx */
        $ctx = $this->app->make($contextClass);
        $ctx->set(new \PrestoWorld\Site\Site(0, $siteId, (string) ($this->app->config('bookpress.headless.business_id', ''))));
    }

    private function resolveSubsite(string $siteId): ?array
    {
        $resolver = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface::class);

        return $resolver->resolveBySiteId($siteId);
    }

    private function resolveStore(string $siteId, array $subsite): ?array
    {
        $storeId = $subsite['store_id'] ?? '';
        if ($storeId === '') {
            return null;
        }

        $repo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);

        // Use the subsite's own business_id (multi-tenancy: each store owner
        // has their own business scope), falling back to config headless id.
        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));

        // StoreRepository::findById() looks up by external_id, but the subsite
        // keeps the owner row's internal id in store_id (1:1, migration010).
        // Query bow_bookpress_owners by that internal id.
        $row = $this->app->make(\Cycle\Database\DatabaseInterface::class)
            ->select('*')
            ->from($this->table('bookpress_owners'))
            ->where('business_id', $businessId)
            ->where('id', $storeId)
            ->run()
            ->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Resolve the prefixed table name for BookPress tables.
     */
    private function table(string $name): string
    {
        $prefix = (string) $this->app->config('bookpress.table_prefix', 'pw_');

        return $prefix . $name;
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
            'catalog_url' => '/bookpress/' . rawurlencode((string) ($subsite['subsite_id'] ?? '')) . '/catalog',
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
        $loader = $this->app->make(\PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader::class);

        return $loader->renderSubsite(
            $subsite['subsite_id'] ?? '',
            $pageType,
            $pageData
        );
    }
}
