<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Controllers\Http;

use PrestoWorld\Modules\OwlPress\ContextLoader\OwlPressContextLoader;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

final class SubsiteController
{
    public function __construct(
        private Application $app,
    ) {}

    public function handle(Request $request, string $pageType = 'home', string $slug = ''): Response
    {
        $siteId = 'owlpress';
        $this->setSiteContext($siteId);

        $subsite = $this->resolveSubsite($siteId);
        if ($subsite === null) {
            $businessId = (string) $this->app->config('owlpress.headless.business_id', '');
            if ($businessId === '') {
                $businessId = (string) $this->app->config('book-catalog.headless.business_id', '');
            }
            $subsite = [
                'subsite_id' => 'owlpress',
                'business_id' => $businessId,
                'store_id' => 'default',
                'custom_domain' => null,
                'ssl_status' => 'none',
                'is_active' => true,
            ];
        }

        $store = $this->resolveStore($siteId, $subsite);
        if ($store === null) {
            $businessId = (string) ($subsite['business_id'] ?? $this->app->config('owlpress.headless.business_id', ''));
            if ($businessId === '') {
                $businessId = (string) $this->app->config('book-catalog.headless.business_id', '');
            }
            $store = [
                'id' => null,
                'store_id' => 'default',
                'owner_id' => '',
                'business_id' => $businessId,
                'store_name' => 'OwlPress',
                'slug' => 'owlpress',
                'slogan' => '',
                'description' => '',
                'logo' => '',
                'banner' => '',
                'theme' => (string) $this->app->config('owlpress.theme.default', 'timeless'),
                'rating' => 0,
                'reviews_count' => 0,
                'followers_count' => 0,
                'sales_count' => 0,
                'location' => null,
                'phone' => null,
                'email' => null,
                'status' => 'active',
                'verified_at' => null,
                'payload' => [],
                'created_at' => 0,
                'updated_at' => 0,
            ];
        }

        $pageType = $pageType === '' ? 'home' : $pageType;
        $pageData = $this->buildPageData($subsite, $store, $pageType, $slug);

        if ($pageType === 'catalog' || $pageType === 'home') {
            $pageData['products'] = $this->fetchCatalogProducts($store);
        }

        $html = $this->renderPage($request, $subsite, $store, $pageType, $pageData);

        return Response::html($html);
    }

    public function asset(Request $request, string $path): Response
    {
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

        $ctx = $this->app->make($contextClass);
        $businessId = (string) $this->app->config('owlpress.headless.business_id', '');
        if ($businessId === '') {
            $businessId = (string) $this->app->config('book-catalog.headless.business_id', '');
        }
        $ctx->set(new \PrestoWorld\Site\Site(0, $siteId, $businessId));
    }

    private function resolveSubsite(string $siteId): ?array
    {
        try {
            $resolver = $this->app->make(\PrestoWorld\Modules\OwlPress\Contracts\RouteResolverInterface::class);
            return $resolver->resolveBySiteId($siteId);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function resolveStore(string $siteId, array $subsite): ?array
    {
        return null;
    }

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
            'store_name' => $store['store_name'] ?? 'OwlPress',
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
            'subsite_id' => $subsite['subsite_id'] ?? 'owlpress',
            'ssl_status' => $subsite['ssl_status'] ?? 'none',
            'is_custom_domain' => $subsite['custom_domain'] !== null && $subsite['custom_domain'] !== '',
            'store_domain' => $this->buildStoreDomain($subsite),
        ];
    }

    private function buildStoreDomain(array $subsite): string
    {
        $domainSuffix = (string) $this->app->config('owlpress.domain.suffix', 'owlpress.vn');
        if (!empty($subsite['custom_domain']) && ($subsite['ssl_status'] ?? '') === 'active') {
            return 'https://' . $subsite['custom_domain'];
        }
        return 'https://' . $subsite['subsite_id'] . '.' . $domainSuffix;
    }

    private function renderPage(Request $request, array $subsite, array $store, string $pageType, array $pageData): string
    {
        $loader = $this->app->make(OwlPressContextLoader::class);
        if (method_exists($loader, 'renderSubsite')) {
            return $loader->renderSubsite($subsite['subsite_id'] ?? 'owlpress', $pageType, $pageData);
        }
        if (method_exists($loader, 'renderPage')) {
            return $loader->renderPage($pageType, $pageData);
        }
        return '';
    }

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

        try {
            $result = $repo->search($businessId, [], 0, 50, ['created_at' => 'DESC']);
            return $result['items'] ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
