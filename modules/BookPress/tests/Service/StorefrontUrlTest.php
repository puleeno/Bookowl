<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;

/**
 * StorefrontUrl — clean (custom-domain) vs prefixed (main host) routing.
 *
 * Regression context: sachcugiare.vn is mapped by nginx to the `cheephub`
 * BookPress sub-site, but storefront links were generated as
 * /bookpress/cheephub/cart instead of the clean /cart shape.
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

    public function test_path_is_clean_on_custom_domain_and_prefixed_on_main_host(): void
    {
        $subsite = $this->cheephub();

        $this->assertSame('/cart', StorefrontUrl::path($subsite, 'cart', 'sachcugiare.vn'));
        $this->assertSame('/', StorefrontUrl::path($subsite, '', 'sachcugiare.vn'));
        $this->assertSame('/catalog', StorefrontUrl::path($subsite, '/catalog', 'sachcugiare.vn'));

        $this->assertSame('/bookpress/cheephub/cart', StorefrontUrl::path($subsite, 'cart', 'bookowl.org'));
        $this->assertSame('/bookpress/cheephub', StorefrontUrl::path($subsite, '', 'bookowl.org'));
        $this->assertSame('/bookpress/cheephub/cart', StorefrontUrl::path($subsite, 'cart', null));

        $this->assertSame('', StorefrontUrl::basePath($subsite, 'cheephub.bookowl.org'));
        $this->assertSame('/bookpress/cheephub', StorefrontUrl::basePath($subsite, 'bookowl.org'));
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

    public function test_rewrite_html_keeps_reserved_segments_prefixed(): void
    {
        $html = '<a href="/bookpress/cheephub/api/cart">api</a>'
            . '<a href="/bookpress/cheephub/wp-json/wp/v2/pages">wp</a>'
            . '<a href="/bookpress/cheephub/site-editor/home">editor</a>'
            . '<a href="/bookpress/cheephub/dashboard">dash</a>'
            . '<a href="/bookpress/cheephub/cart">cart</a>';

        $rewritten = StorefrontUrl::rewriteHtml($html, $this->cheephub(), 'sachcugiare.vn');

        $this->assertStringContainsString('/bookpress/cheephub/api/cart', $rewritten);
        $this->assertStringContainsString('/bookpress/cheephub/wp-json/wp/v2/pages', $rewritten);
        $this->assertStringContainsString('/bookpress/cheephub/site-editor/home', $rewritten);
        $this->assertStringContainsString('/bookpress/cheephub/dashboard', $rewritten);
        $this->assertStringContainsString('href="/cart"', $rewritten);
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
        $this->assertStringContainsString('/bookpress/cheephub/api/cart', $rewritten);
        $this->assertStringContainsString('/bookpress/other/cart', $rewritten);
        $this->assertStringNotContainsString('/bookpress/cheephub/cart', $rewritten);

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
}
