<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\Url;

/**
 * UrlRewriteStrategy — Strategy interface for BookPress URL canonicalization.
 *
 * Encapsulates the host-dependent decision of:
 *   - whether a request path should be rewritten to /bookpress/{siteId}/…
 *   - what the clean login URL should be for this host
 *   - how redirects should target the storefront origin
 *
 * Concrete strategies vary by host type:
 *   - CleanHostStrategy  → tenant host (custom domain / subdomain), clean paths
 *   - MainHostStrategy   → main bookowl.org host, prefixed /bookpress/{id} paths
 *   - InternalHostStrategy → localhost / 127.0.0.1, no rewriting (dev serving)
 */
interface UrlRewriteStrategy
{
    /** Human-readable strategy name (for logging/debugging). */
    public function name(): string;

    /**
     * Whether the given path on this host should be rewritten to the
     * /bookpress/{siteId}/… internal shape.
     */
    public function shouldRewrite(string $path): bool;

    /**
     * Rewrite $path to the internal /bookpress/{siteId}/… shape, or return
     * $path unchanged when no rewrite applies.
     */
    public function rewritePath(string $path, string $siteId): string;

    /**
     * Build the clean login URL for this host: /login on clean hosts,
     * /bookpress/{siteId}/login on the main host.
     */
    public function loginUrl(string $siteId): string;

    /**
     * Build the clean storefront origin URL for this host.
     * Null when no absolute origin can be determined (localhost/dev).
     */
    public function storefrontOrigin(string $siteId, ?string $customDomain): ?string;
}
