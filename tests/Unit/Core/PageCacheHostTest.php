<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Core\Cache\PageCache;
use Witals\Framework\Http\Request;

/**
 * PageCache must never mix hosts or cache BookPress storefront pages.
 *
 * Regression: sachcugiare.vn/cart is internally rewritten to
 * /bookpress/cheephub/cart — the same internal URI as the main-host
 * prefixed URL. With a host-less cache key, the main-host HTML (with
 * /bookpress/cheephub/ links) was replayed on the custom domain.
 */
final class PageCacheHostTest extends TestCase
{
    private function request(string $host, string $uri): Request
    {
        return new Request(
            method: 'GET',
            uri: $uri,
            headers: ['Host' => $host],
        );
    }

    public function test_cache_key_differs_by_host_for_same_internal_uri(): void
    {
        $main = $this->request('bookowl.org', '/bookpress/cheephub/cart');
        $custom = $this->request('sachcugiare.vn', '/bookpress/cheephub/cart');

        $this->assertNotSame(PageCache::cacheKey($main), PageCache::cacheKey($custom));
    }

    public function test_cache_key_stable_for_same_host_and_uri(): void
    {
        $a = $this->request('sachcugiare.vn', '/bookpress/cheephub/cart');
        $b = $this->request('sachcugiare.vn', '/bookpress/cheephub/cart');

        $this->assertSame(PageCache::cacheKey($a), PageCache::cacheKey($b));
    }

    public function test_bookpress_paths_are_never_cache_eligible(): void
    {
        $this->assertFalse(PageCache::eligible($this->request('bookowl.org', '/bookpress/cheephub/cart')));
        $this->assertFalse(PageCache::eligible($this->request('bookowl.org', '/bookpress/cheephub')));
        $this->assertFalse(PageCache::eligible($this->request('sachcugiare.vn', '/bookpress/cheephub/catalog')));
    }
}
