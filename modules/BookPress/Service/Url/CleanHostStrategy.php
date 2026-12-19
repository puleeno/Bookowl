<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\Url;

use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;

/**
 * CleanHostStrategy — tenant host (custom domain or {siteId}.bookowl.org).
 *
 * Visitors never see /bookpress/{siteId} on these hosts; nginx rewrites
 * clean paths back internally. Paths arriving here already carry the
 * prefixed URI (from the Module before-request rewrite), so no further
 * rewrite is needed. Login lives at the clean /login URL.
 */
final class CleanHostStrategy implements UrlRewriteStrategy
{
    public function name(): string
    {
        return 'clean-host';
    }

    public function shouldRewrite(string $path): bool
    {
        return false;
    }

    public function rewritePath(string $path, string $siteId): string
    {
        return $path;
    }

    public function loginUrl(string $siteId): string
    {
        return '/login';
    }

    public function storefrontOrigin(string $siteId, ?string $customDomain): string
    {
        if ($customDomain !== null && $customDomain !== '') {
            return 'https://' . $customDomain;
        }

        return 'https://' . strtolower($siteId) . '.' . StorefrontUrl::DEFAULT_SUBDOMAIN_SUFFIX;
    }
}
