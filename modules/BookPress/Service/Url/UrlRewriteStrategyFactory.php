<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\Url;

use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;

/**
 * UrlRewriteStrategyFactory — Factory for UrlRewriteStrategy instances.
 *
 * Selects the strategy based on the request host and sub-site context:
 *
 *   - localhost / 127.0.0.1                      → InternalHostStrategy
 *   - host matches a tenant (custom domain / subdomain / domains.json) → CleanHostStrategy
 *   - host is the main host (bookowl.org)        → MainHostStrategy
 *
 * The factory encapsulates the host-classification logic so callers don't
 * need to branch on host type themselves — they just ask the strategy
 * what to do.
 */
final class UrlRewriteStrategyFactory
{
    /**
     * @param array<string, mixed> $subsite
     * @param array<string, string> $domainMap canonical host => site_id
     */
    public function __construct(
        private array $subsite,
        private ?string $host,
        private array $domainMap = [],
        private string $mainHost = StorefrontUrl::MAIN_HOST,
    ) {}

    public function make(): UrlRewriteStrategy
    {
        $canonical = StorefrontUrl::canonicalHost($this->host);
        if ($canonical === null || $canonical === 'localhost' || $canonical === '127.0.0.1') {
            return new InternalHostStrategy();
        }

        if (StorefrontUrl::isCleanHost($this->subsite, $this->host, $this->domainMap)) {
            return new CleanHostStrategy();
        }

        if ($canonical === $this->mainHost) {
            return new MainHostStrategy();
        }

        // Unknown host not belonging to this sub-site — treat as clean
        // so no /bookpress/{siteId} prefix leaks onto it.
        return new CleanHostStrategy();
    }
}
