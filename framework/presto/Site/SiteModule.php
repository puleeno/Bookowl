<?php

declare(strict_types=1);

namespace PrestoWorld\Site;

use PrestoWorld\Site\Contracts\SiteContextInterface;
use Witals\Framework\Module\Module as WitalsModule;

/**
 * SiteModule — framework-level multi-site isolation.
 *
 * Registers the Site value object + SiteContext in the container. Modules
 * (BookPress) resolve the per-request site and set it on the SiteContext; the
 * framework then exposes it to any layer that needs to scope data by site.
 *
 * id = 0 is the global/primary site (bookowl). BookPress subsites use their
 * external subsite_id as the Site id.
 */
final class SiteModule extends WitalsModule
{
    public function register(): void
    {
        $this->app->singleton(SiteContextInterface::class, fn () => new NullSiteContext());
        $this->app->alias(SiteContextInterface::class, 'site.context');
        $this->app->alias(SiteContextInterface::class, SiteContextInterface::class);
    }
}