<?php

declare(strict_types=1);

namespace PrestoWorld\Site;

use PrestoWorld\Site\Contracts\SiteContextInterface;

/**
 * NullSiteContext — the default: the global/primary site (bookowl).
 *
 * Replaces the "no site set" failure mode with an explicit global identity so
 * every consumer can assume a site exists and fall back to global behaviour.
 */
final class NullSiteContext implements SiteContextInterface
{
    private Site $site;

    public function __construct()
    {
        $this->site = Site::global();
    }

    public function current(): Site
    {
        return $this->site;
    }

    public function set(Site $site): void
    {
        $this->site = $site;
    }

    public function reset(): void
    {
        $this->site = Site::global();
    }
}