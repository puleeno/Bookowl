<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\Url;

use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;

/**
 * MainHostStrategy — main host (bookowl.org).
 *
 * Storefront pages are served under /bookpress/{siteId}/… so paths must
 * be rewritten to that shape. Login lives at /bookpress/{siteId}/login.
 * Storefront origin falls back to the default {siteId}.bookowl.org subdomain.
 */
final class MainHostStrategy implements UrlRewriteStrategy
{
    public function name(): string
    {
        return 'main-host';
    }

    public function shouldRewrite(string $path): bool
    {
        return true;
    }

    public function rewritePath(string $path, string $siteId): string
    {
        if ($path === '/') {
            return '/bookpress/' . $siteId;
        }

        return '/bookpress/' . $siteId . $path;
    }

    public function loginUrl(string $siteId): string
    {
        return '/bookpress/' . $siteId . '/login';
    }

    public function storefrontOrigin(string $siteId, ?string $customDomain): string
    {
        return 'https://' . strtolower($siteId) . '.' . StorefrontUrl::DEFAULT_SUBDOMAIN_SUFFIX;
    }
}
