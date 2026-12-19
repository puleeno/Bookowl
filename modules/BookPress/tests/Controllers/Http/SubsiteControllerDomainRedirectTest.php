<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Controllers\Http\SubsiteController;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * The /bookpress/{siteId}/… shape is internal system routing only: on
 * the main host it always 301s to the sub-site's canonical tenant
 * origin — its custom domain when configured with SSL active, otherwise
 * its default {siteId}.bookowl.org subdomain (every sub-site owns one
 * via the nginx wildcard tenant map). Requests already on a tenant host
 * (where the internal URI is prefixed after the nginx/Module rewrite)
 * must NOT redirect — that would loop.
 */
final class SubsiteControllerDomainRedirectTest extends TestCase
{
    private SubsiteController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $root = dirname(__DIR__, 5);
        $app = new class($root) extends Application {
            public function config(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'app.url' => 'https://bookowl.org',
                    'bookpress.route_prefix' => '/bookpress',
                    'bookpress.table_prefix' => 'pw_',
                    default => $default,
                };
            }
        };

        $this->controller = new SubsiteController($app);
    }

    /** @return array<string, mixed> */
    private function subsite(array $overrides = []): array
    {
        return array_merge([
            'subsite_id' => 'cheephub',
            'business_id' => 'biz-1',
            'store_id' => '1',
            'custom_domain' => 'sachcugiare.vn',
            'ssl_status' => 'active',
        ], $overrides);
    }

    private function redirect(?string $host, array $subsite, string $pageType = 'cart', string $slug = '', string $query = ''): ?Response
    {
        $request = new Request(
            method: 'GET',
            uri: '/bookpress/cheephub' . ($pageType !== '' && $pageType !== 'home' ? '/' . $pageType : '') . ($slug !== '' ? '/' . $slug : '') . $query,
            headers: $host !== null ? ['Host' => $host] : [],
        );

        $method = new \ReflectionMethod($this->controller, 'tenantOriginRedirect');
        $method->setAccessible(true);

        $result = $method->invoke($this->controller, $request, $subsite, $pageType, $slug);

        return $result instanceof Response ? $result : null;
    }

    public function test_main_host_prefixed_path_redirects_to_clean_custom_domain(): void
    {
        $res = $this->redirect('bookowl.org', $this->subsite(), 'cart');

        $this->assertNotNull($res);
        $this->assertSame(301, $res->getStatusCode());
        $this->assertSame('https://sachcugiare.vn/cart', $res->getHeader('Location'));
    }

    public function test_redirect_preserves_tail_slug_and_query(): void
    {
        $res = $this->redirect('bookowl.org', $this->subsite(), 'product', 'dune-1.html', '?sort=price_asc');

        $this->assertNotNull($res);
        $this->assertSame('https://sachcugiare.vn/product/dune-1.html?sort=price_asc', $res->getHeader('Location'));

        $home = $this->redirect('www.bookowl.org', $this->subsite(), 'home');
        $this->assertNotNull($home);
        $this->assertSame('https://sachcugiare.vn/', $home->getHeader('Location'));
    }

    public function test_redirects_to_default_subdomain_without_custom_domain_or_ssl(): void
    {
        // No custom domain at all → default tenant subdomain.
        $noDomain = $this->redirect('bookowl.org', $this->subsite(['custom_domain' => null]), 'cart');
        $this->assertNotNull($noDomain);
        $this->assertSame(301, $noDomain->getStatusCode());
        $this->assertSame('https://cheephub.bookowl.org/cart', $noDomain->getHeader('Location'));

        // Custom domain saved but SSL still pending → default subdomain
        // (safe canonical origin until the domain's cert/DNS are ready).
        $pending = $this->redirect('bookowl.org', $this->subsite(['ssl_status' => 'none']), 'cart');
        $this->assertNotNull($pending);
        $this->assertSame('https://cheephub.bookowl.org/cart', $pending->getHeader('Location'));
    }

    public function test_no_redirect_on_tenant_hosts(): void
    {
        // Internal URI is prefixed here after the nginx/Module rewrite —
        // redirecting would loop back through the same rewrite.
        $this->assertNull($this->redirect('sachcugiare.vn', $this->subsite(), 'cart'));
        $this->assertNull($this->redirect('www.sachcugiare.vn', $this->subsite(), 'cart'));
        $this->assertNull($this->redirect('cheephub.bookowl.org', $this->subsite(), 'cart'));
    }

    public function test_no_redirect_on_localhost_or_unknown_host(): void
    {
        $this->assertNull($this->redirect('localhost:8080', $this->subsite(), 'cart'));
        $this->assertNull($this->redirect('staging.example.vn', $this->subsite(), 'cart'));
        $this->assertNull($this->redirect(null, $this->subsite(), 'cart'));
    }
}
