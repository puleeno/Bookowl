<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;

/**
 * StorefrontUrl — internal /bookpress/{siteId} vs public clean URLs.
 *
 * No /bookpress/{siteId} prefix ever reaches the browser: tenant hosts use
 * clean root-relative paths (/cart, /api/cart, /dashboard, /wp-json/…) and
 * the main host emits absolute canonical tenant origins
 * (https://sachcugiare.vn/cart, https://cheephub.bookowl.org/cart).
 */
final class StorefrontUrlTest extends TestCase
{
    /** @return array<string, mixed> */
    private function cheephub(array $overrides = []): array
    {
        return array_merge([
            'subsite_id' => 'cheephub',
            'custom_domain' => 'sachcugiare.vn',
            'ssl_status' => 'active',
        ], $overrides);
    }

    public function test_normalize_domain_strips_scheme_port_and_path(): void
    {
        $this->assertSame('sachcugiare.vn', StorefrontUrl::normalizeDomain('https://SachCuGiaRe.vn/'));
        $this->assertSame('www.sachcugiare.vn', StorefrontUrl::normalizeDomain('www.sachcugiare.vn:443/cart'));
        $this->assertSame('sachcugiare.vn', StorefrontUrl::normalizeDomain(' sachcugiare.vn '));
        $this->assertNull(StorefrontUrl::normalizeDomain(''));
        $this->assertNull(StorefrontUrl::normalizeDomain(null));
        $this->assertSame('sachcugiare.vn', StorefrontUrl::canonicalHost('www.sachcugiare.vn'));
    }

    public function test_validate_domain_accepts_bare_host_and_full_url(): void
    {
        $this->assertSame('sachcugiare.vn', StorefrontUrl::validateDomain('sachcugiare.vn'));
        $this->assertSame('www.sachcugiare.vn', StorefrontUrl::validateDomain('https://www.sachcugiare.vn/'));
        $this->assertNull(StorefrontUrl::validateDomain(''));
        $this->assertNull(StorefrontUrl::validateDomain(null));
    }

    public function test_validate_domain_rejects_invalid_and_system_hosts(): void
    {
        foreach (['not a domain', 'nodot', '-bad-.com', 'cheephub.bookowl.org', 'localhost'] as $bad) {
            try {
                StorefrontUrl::validateDomain($bad);
                $this->fail('Expected InvalidArgumentException for ' . $bad);
            } catch (\InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_clean_host_matches_custom_domain_and_www_variant(): void
    {
        $subsite = $this->cheephub();

        $this->assertTrue(StorefrontUrl::isCleanHost($subsite, 'sachcugiare.vn'));
        $this->assertTrue(StorefrontUrl::isCleanHost($subsite, 'www.sachcugiare.vn'));
        $this->assertTrue(StorefrontUrl::isCleanHost($subsite, 'SachCuGiaRe.vn:443'));

        $wwwSubsite = $this->cheephub(['custom_domain' => 'www.sachcugiare.vn']);
        $this->assertTrue(StorefrontUrl::isCleanHost($wwwSubsite, 'sachcugiare.vn'));

        $this->assertFalse(StorefrontUrl::isCleanHost($subsite, 'bookowl.org'));
        $this->assertFalse(StorefrontUrl::isCleanHost($subsite, 'other.vn'));
        $this->assertFalse(StorefrontUrl::isCleanHost($subsite, null));
    }

    public function test_clean_host_matches_tenant_subdomain_and_domains_json(): void
    {
        $noCustom = $this->cheephub(['custom_domain' => null]);

        $this->assertTrue(StorefrontUrl::isCleanHost($noCustom, 'cheephub.bookowl.org'));
        $this->assertFalse(StorefrontUrl::isCleanHost($noCustom, 'other.bookowl.org'));
        $this->assertFalse(StorefrontUrl::isCleanHost($noCustom, 'sachcugiare.vn'));

        $map = ['sachcugiare.vn' => 'cheephub'];
        $this->assertTrue(StorefrontUrl::isCleanHost($noCustom, 'sachcugiare.vn', $map));
        $this->assertTrue(StorefrontUrl::isCleanHost($noCustom, 'www.sachcugiare.vn', $map));
        $this->assertFalse(StorefrontUrl::isCleanHost($noCustom, 'sachcugiare.vn', ['sachcugiare.vn' => 'other']));
    }

    public function test_path_is_clean_on_tenant_host_and_canonical_absolute_on_main_host(): void
    {
        $subsite = $this->cheephub();

        $this->assertSame('/cart', StorefrontUrl::path($subsite, 'cart', 'sachcugiare.vn'));
        $this->assertSame('/', StorefrontUrl::path($subsite, '', 'sachcugiare.vn'));
        $this->assertSame('/catalog', StorefrontUrl::path($subsite, '/catalog', 'sachcugiare.vn'));

        $this->assertSame('https://sachcugiare.vn/cart', StorefrontUrl::path($subsite, 'cart', 'bookowl.org'));
        $this->assertSame('https://sachcugiare.vn', StorefrontUrl::path($subsite, '', 'bookowl.org'));
        $this->assertSame('https://sachcugiare.vn/cart', StorefrontUrl::path($subsite, 'cart', null));

        $this->assertSame('', StorefrontUrl::basePath($subsite, 'cheephub.bookowl.org'));
        $this->assertSame('https://sachcugiare.vn', StorefrontUrl::basePath($subsite, 'bookowl.org'));
    }

    public function test_absolute_url_uses_custom_domain_regardless_of_host(): void
    {
        $subsite = $this->cheephub();

        $this->assertSame('https://sachcugiare.vn/cart', StorefrontUrl::absoluteUrl($subsite, 'cart', 'bookowl.org'));
        $this->assertSame('https://sachcugiare.vn/', StorefrontUrl::absoluteUrl($subsite, ''));
        $this->assertSame('https://sachcugiare.vn', StorefrontUrl::absoluteBase($subsite));

        $noCustom = $this->cheephub(['custom_domain' => null]);
        // No custom domain: canonical origin is the default tenant
        // subdomain every sub-site owns ({siteId}.bookowl.org).
        $this->assertSame('https://cheephub.bookowl.org/cart', StorefrontUrl::absoluteUrl($noCustom, 'cart', 'bookowl.org'));
        $this->assertSame('https://cheephub.bookowl.org/cart', StorefrontUrl::absoluteUrl($noCustom, 'cart', 'cheephub.bookowl.org'));
        $this->assertSame('https://cheephub.bookowl.org', StorefrontUrl::absoluteBase($noCustom));
    }

    public function test_rewrite_html_strips_prefix_on_custom_domain(): void
    {
        $html = '<a href="/bookpress/cheephub/cart">Giỏ</a>'
            . '<a href="/bookpress/cheephub">Trang chủ</a>'
            . '<form action="/bookpress/cheephub/catalog?sort=price"></form>'
            . '<a href="https://sachcugiare.vn/bookpress/cheephub/product/dune-1.html">Sách</a>'
            . '<a href="https://bookowl.org/bookpress/cheephub/calculator">Tính cọc</a>'
            . '<div data-cart-url="/bookpress/cheephub/cart"></div>';

        $rewritten = StorefrontUrl::rewriteHtml($html, $this->cheephub(), 'sachcugiare.vn');

        $this->assertStringContainsString('href="/cart"', $rewritten);
        $this->assertStringContainsString('href="/"', $rewritten);
        $this->assertStringContainsString('action="/catalog?sort=price"', $rewritten);
        // Absolute URLs baked into content lose both prefix AND wrong host.
        $this->assertStringContainsString('href="/product/dune-1.html"', $rewritten);
        $this->assertStringContainsString('href="/calculator"', $rewritten);
        $this->assertStringNotContainsString('bookowl.org/bookpress', $rewritten);
        $this->assertStringContainsString('data-cart-url="/cart"', $rewritten);
        $this->assertStringNotContainsString('/bookpress/cheephub/', $rewritten);
    }

    public function test_rewrite_html_cleans_api_editor_and_dashboard_paths(): void
    {
        $html = '<a href="/bookpress/cheephub/api/cart">api</a>'
            . '<a href="/bookpress/api/nhanh/oauth-callback">oauth</a>'
            . '<a href="/bookpress/cheephub/wp-json/wp/v2/pages">wp</a>'
            . '<a href="/bookpress/cheephub/site-editor/home">editor</a>'
            . '<a href="/bookpress/cheephub/dashboard">dash</a>'
            . '<a href="/bookpress/cheephub/cart">cart</a>';

        $rewritten = StorefrontUrl::rewriteHtml($html, $this->cheephub(), 'sachcugiare.vn');

        $this->assertStringContainsString('href="/api/cart"', $rewritten);
        $this->assertStringContainsString('href="/api/nhanh/oauth-callback"', $rewritten);
        $this->assertStringContainsString('href="/wp-json/wp/v2/pages"', $rewritten);
        $this->assertStringContainsString('href="/site-editor/home"', $rewritten);
        $this->assertStringContainsString('href="/dashboard"', $rewritten);
        $this->assertStringContainsString('href="/cart"', $rewritten);
        $this->assertStringNotContainsString('/bookpress/', $rewritten);
    }

    public function test_rewrite_html_absolute_clean_on_main_host_when_domain_configured(): void
    {
        // Once the custom domain is set, the /bookpress/{siteId} root path
        // disappears everywhere — even when the page is served from the
        // main host, links point at the clean custom-domain URLs.
        $html = '<a href="/bookpress/cheephub/cart">Giỏ</a>'
            . '<a href="/bookpress/cheephub">Trang chủ</a>'
            . '<a href="https://bookowl.org/bookpress/cheephub/product/dune-1.html">Sách</a>'
            . '<a href="/bookpress/cheephub/api/cart">api</a>'
            . '<a href="/bookpress/other/cart">Khác</a>';

        $rewritten = StorefrontUrl::rewriteHtml($html, $this->cheephub(), 'bookowl.org');

        $this->assertStringContainsString('href="https://sachcugiare.vn/cart"', $rewritten);
        $this->assertStringContainsString('href="https://sachcugiare.vn"', $rewritten);
        $this->assertStringContainsString('href="https://sachcugiare.vn/product/dune-1.html"', $rewritten);
        $this->assertStringContainsString('href="https://sachcugiare.vn/api/cart"', $rewritten);
        $this->assertStringContainsString('/bookpress/other/cart', $rewritten);
        $this->assertStringNotContainsString('/bookpress/cheephub/', $rewritten);

        // No custom domain: on the main host links go to the default
        // tenant subdomain; with no host (CLI/internal) or on localhost
        // the HTML is left untouched (internal system routing).
        $noDomain = $this->cheephub(['custom_domain' => null]);
        $defaultRewritten = StorefrontUrl::rewriteHtml($html, $noDomain, 'bookowl.org');
        $this->assertStringContainsString('href="https://cheephub.bookowl.org/cart"', $defaultRewritten);
        $this->assertStringContainsString('href="https://cheephub.bookowl.org/product/dune-1.html"', $defaultRewritten);
        $this->assertStringNotContainsString('/bookpress/cheephub/cart', $defaultRewritten);
        $this->assertSame($html, StorefrontUrl::rewriteHtml($html, $noDomain, null));
        $this->assertSame($html, StorefrontUrl::rewriteHtml($html, $noDomain, 'localhost:8080'));
    }

    public function test_rewrite_html_works_via_domains_json_before_db_config(): void
    {
        // Production state before the dashboard saves the domain into the
        // sub-site row: nginx + config/domains.json already map
        // sachcugiare.vn -> cheephub, so links must still be clean.
        $subsite = $this->cheephub(['custom_domain' => null]);
        $map = ['sachcugiare.vn' => 'cheephub'];

        $rewritten = StorefrontUrl::rewriteHtml(
            '<a href="/bookpress/cheephub/cart">Giỏ</a>',
            $subsite,
            'sachcugiare.vn',
            $map,
        );

        $this->assertStringContainsString('href="/cart"', $rewritten);
    }

    public function test_domain_map_from_file(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'bp-domains-');
        $this->assertNotFalse($path);

        file_put_contents($path, json_encode([
            'domains' => [
                ['domain' => 'bookowl.org', 'site_id' => 'main', 'ssl_enabled' => true],
                ['domain' => 'sachcugiare.vn', 'site_id' => 'cheephub', 'ssl_enabled' => true],
                ['domain' => 'www.chosachcu.com', 'site_id' => 'cheephub', 'ssl_enabled' => true],
            ],
        ]));

        try {
            $map = StorefrontUrl::domainMapFromFile($path);
            $this->assertSame('cheephub', $map['sachcugiare.vn'] ?? null);
            $this->assertSame('cheephub', $map['chosachcu.com'] ?? null);
            $this->assertArrayNotHasKey('bookowl.org', $map);
        } finally {
            unlink($path);
        }

        $this->assertSame([], StorefrontUrl::domainMapFromFile('/nonexistent/domains.json'));
    }

    public function test_internal_path_maps_clean_tenant_paths_back_to_prefixed_routes(): void
    {
        $this->assertSame('/bookpress/cheephub/cart', StorefrontUrl::internalPath('/cart', 'cheephub'));
        $this->assertSame('/bookpress/cheephub', StorefrontUrl::internalPath('/', 'cheephub'));
        $this->assertSame('/bookpress/cheephub/dashboard/bookpress-catalog?tab=1', StorefrontUrl::internalPath('/dashboard/bookpress-catalog?tab=1', 'cheephub'));
        $this->assertSame('/bookpress/cheephub/site-editor/home', StorefrontUrl::internalPath('/site-editor/home', 'cheephub'));
        $this->assertSame('/bookpress/cheephub/wp-json/wp/v2/pages', StorefrontUrl::internalPath('/wp-json/wp/v2/pages', 'cheephub'));
        $this->assertSame('/bookpress/cheephub/sso/callback?sso_ticket=abc', StorefrontUrl::internalPath('/sso/callback?sso_ticket=abc', 'cheephub'));

        // Account-scoped APIs have no siteId in their internal routes.
        $this->assertSame('/bookpress/api/nhanh/oauth-callback?accessCode=1', StorefrontUrl::internalPath('/api/nhanh/oauth-callback?accessCode=1', 'cheephub'));
        $this->assertSame('/bookpress/api/audit/products', StorefrontUrl::internalPath('/api/audit/products', 'cheephub'));
        $this->assertSame('/bookpress/api/facebook/oauth-callback', StorefrontUrl::internalPath('/api/facebook/oauth-callback', 'cheephub'));

        // Site-scoped APIs gain the host's siteId.
        $this->assertSame('/bookpress/api/cheephub/cart/items', StorefrontUrl::internalPath('/api/cart/items', 'cheephub'));
        $this->assertSame('/bookpress/api/cheephub/catalog/products?page=2', StorefrontUrl::internalPath('/api/catalog/products?page=2', 'cheephub'));
        $this->assertSame('/bookpress/api/cheephub/owlroyalty/dashboard', StorefrontUrl::internalPath('/api/owlroyalty/dashboard', 'cheephub'));

        // Global endpoints are left untouched.
        $this->assertNull(StorefrontUrl::internalPath('/api/admin/users', 'cheephub'));
        $this->assertNull(StorefrontUrl::internalPath('/api/pos/bookpress', 'cheephub'));
        $this->assertNull(StorefrontUrl::internalPath('/assets/dashboard/js/dashboard.js', 'cheephub'));
    }

    public function test_clean_internal_path_and_public_url(): void
    {
        $subsite = $this->cheephub();

        $this->assertSame('/api/nhanh/oauth-callback', StorefrontUrl::cleanInternalPath('/bookpress/api/nhanh/oauth-callback', 'cheephub'));
        $this->assertSame('/api/cart', StorefrontUrl::cleanInternalPath('/bookpress/api/cheephub/cart', 'cheephub'));
        $this->assertSame('/dashboard', StorefrontUrl::cleanInternalPath('/bookpress/cheephub/dashboard', 'cheephub'));
        $this->assertSame('/bookpress/other/cart', StorefrontUrl::cleanInternalPath('/bookpress/other/cart', 'cheephub'));

        $this->assertSame('/api/cart', StorefrontUrl::publicUrl('/bookpress/api/cheephub/cart', $subsite, 'sachcugiare.vn'));
        $this->assertSame('https://sachcugiare.vn/api/cart', StorefrontUrl::publicUrl('/bookpress/api/cheephub/cart', $subsite, 'bookowl.org'));
        $this->assertSame('https://cheephub.bookowl.org/dashboard', StorefrontUrl::publicUrl('/bookpress/cheephub/dashboard', $this->cheephub(['custom_domain' => null]), 'bookowl.org'));
    }

    public function test_clean_absolute_url_for_sso_redirects(): void
    {
        $this->assertSame(
            'https://sachcugiare.vn/dashboard',
            StorefrontUrl::cleanAbsoluteUrl('https://sachcugiare.vn/bookpress/cheephub/dashboard'),
        );
        $this->assertSame(
            'https://sachcugiare.vn/api/catalog/products?page=2',
            StorefrontUrl::cleanAbsoluteUrl('https://sachcugiare.vn/bookpress/api/cheephub/catalog/products?page=2'),
        );
        $this->assertSame(
            'https://sachcugiare.vn/api/nhanh/oauth-callback?accessCode=1',
            StorefrontUrl::cleanAbsoluteUrl('https://sachcugiare.vn/bookpress/api/nhanh/oauth-callback?accessCode=1'),
        );
        $this->assertSame(
            'https://sachcugiare.vn/dashboard',
            StorefrontUrl::cleanAbsoluteUrl('https://sachcugiare.vn/dashboard'),
        );
    }
}
