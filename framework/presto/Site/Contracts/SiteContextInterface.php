<?php

declare(strict_types=1);

namespace PrestoWorld\Site\Contracts;

use PrestoWorld\Site\Site;

/**
 * SiteContext — the current tenant/site for the in-flight request.
 *
 * The framework itself never resolves a site; a module (BookPress) sets one
 * on the container during boot. Consumers read it to scope data. When no site
 * has been set, a NullSiteContext (the global site) is returned so callers can
 * always assume a site exists.
 */
interface SiteContextInterface
{
    public function current(): Site;

    public function set(Site $site): void;

    public function reset(): void;
}