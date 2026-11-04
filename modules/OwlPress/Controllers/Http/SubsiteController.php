<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Controllers\Http;

use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Controller xử lý routing cho OwlPress sub-sites.
 *
 * URL pattern: /owlpress/<site_id>/[page_type]/[slug]
 *
 * Controller này resolve site_id từ URL, tải store + subsite data,
 * sau đó render theme thông qua ContextLoader.
 */
final class SubsiteController
{
    public function __construct(
        private Application $app,
    ) {}

    public function handle(Request $request, string $pageType = 'home', string $slug = ''): Response
    {
        // Single-instance OwlPress - root owned
        $siteId = 'owlpress';

        // Set the framework-level multi-site context for this request
        $this->setSiteContext($siteId);

        $subsite = $this->resolveSubsite($siteId);

        if ($subsite === null) {
            // Try to create/get default subsite
            $subsite = [
                'subsite_id' => 'owlpress',
                'business_id' => (string) $this->app->config('owlpress.headless.business_id', ''),
                'store_id' => '',
                'custom_domain' => null,
                'ssl_status' => 'none',
            ];
        }

        $store = $this->resolveStore($siteId, $subsite);

        if ($store === null) {
            $businessId = (string) $this->app->config('owlpress.headless.business_id', '');
            if ($businessId === '') {
                $businessId = (string) $this->app->config('book-catalog.headless.business_id', '');
            }
            $store = [
                'id' => 'default',
                'store_id' => 'default',
                'owner_id' => '',
                'business_id' => $businessId,
                'store_name' => 'OwlPress',
                'slogan' => 'Phân phối đa kênh',
                'theme' => $this->app->config('owlpress.theme.default', 'timeless'),
                'logo' => '',
                'banner' => '',
            ];
        }

        $pageData = $this->buildPageData($subsite, $store, $pageType, $slug);

        if ($pageType === 'catalog' || $pageType === '' || $pageType === 'home') {
            $pageData['products'] = $this->fetchCatalogProducts($store);
        }

        $html = $this->renderPage($request, $subsite, $store, $pageType === '' ? 'home' : $pageType, $pageData);

        return Response::html($html);
    }

    /**
     * Serve static sub-site assets referenced by rendered pages
     * (/owlpress/assets/index.js|css from modules/OwlPress/public).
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
        $ctx->set(new \PrestoWorld\Site\Site(0, $siteId, (string) ($this->app->config('owlpress.headless.business_id', ''))));
    }

    private function resolveSubsite(string $siteId): ?array
    {
        $resolver = $this->app->make(\PrestoWorld\Modules\OwlPress\Contracts\RouteResolverInterface::class);

        return $resolver->resolveBySiteId($siteId);
    }

    private function resolveStore(string $siteId, array $subsite): ?array
    {
        $storeId = $subsite['store_id'] ?? '';
        if ($storeId === '') {
            return null;
        }

        $repo = $this->app->make(\PrestoWorld\Modules\OwlPress\Contracts\StoreRepositoryInterface::class);

        // Use the subsite's own business_id (multi-tenancy: each store owner
        // has their own business scope), falling back to config headless id.
        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('owlpress.headless.business_id', ''));

        // StoreRepository::findById() looks up by external_id, but subsite
        // stores the store's internal id in store_id. Query by internal id.
        $row = $this->app->make(\Cycle\Database\DatabaseInterface::class)
            ->select('*')
            ->from($this->table('owlpress_stores'))
            ->where('business_id', $businessId)
            ->where('id', $storeId)
            ->run()
            ->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Resolve the prefixed table name for OwlPress tables.
     */
    private function table(string $name): string
    {
        $prefix = (string) $this->app->config('owlpress.table_prefix', 'pw_');

        return $prefix . $name;
    }

    private function buildPageData(array $subsite, array $store, string $pageType, string $slug): array
    {
        $subsiteModel = \PrestoWorld\Modules\OwlPress\Models\Subsite::fromArray($subsite);
        $storeModel = \PrestoWorld\Modules\OwlPress\Models\Store::fromArray($store);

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
        $domainSuffix = (string) $this->app->config('owlpress.domain.suffix', 'owlpress.vn');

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
        $loader = $this->app->make(\PrestoWorld\Modules\OwlPress\ContextLoader\OwlPressContextLoader::class);

        return $loader->renderSubsite(
            $subsite['subsite_id'] ?? '',
            $pageType,
            $pageData
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchCatalogProducts(array $store): array
    {
        $businessId = (string) $this->app->config('owlpress.headless.business_id', '');
        if ($businessId === '') {
            $businessId = (string) $this->app->config('book-catalog.headless.business_id', '');
        }

        if (!$this->app->has(\PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface::class)) {
            return [];
        }

        $repo = $this->app->make(\PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface::class);
        if (!$repo instanceof \PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface) {
            return [];
        }

        $result = $repo->search($businessId, [], 0, 50, ['created_at' => 'DESC']);

        return $result['items'];
    }
}
