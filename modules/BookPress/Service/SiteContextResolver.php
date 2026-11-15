<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use Witals\Framework\Application;

/**
 * Resolve a BookPress sub-site and expose the owner id used for authorization
 * (subsites.owner_id → auth token user_id).
 *
 * A subsite IS its store: since 009_merge_stores_into_subsites one
 * bow_bookpress_subsites row carries both the site config and the store/owner
 * columns, so ownership resolves in a single lookup instead of a join.
 *
 * Every owner-scoped BookPress API resolves its site through this class so
 * the tenant/ownership boundary is enforced in exactly one place.
 */
final class SiteContextResolver
{
    public function __construct(
        private Application $app,
        private RouteResolverInterface $resolver,
    ) {
    }

    /**
     * @return array{subsite: array<string, mixed>, store: array<string, mixed>, business_id: string, store_id: string, owner_id: string}|null
     */
    public function resolve(string $siteId): ?array
    {
        $subsite = $this->resolver->resolveBySiteId($siteId);
        if ($subsite === null) {
            return null;
        }

        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));

        // The subsite row is also the store row, and subsites.id is the tenant
        // key that products/categories/vouchers/... keep in their store_id column.
        $storeId = (string) ($subsite['id'] ?? '');

        return [
            'subsite' => $subsite,
            'store' => $subsite,
            'business_id' => $businessId,
            'store_id' => $storeId,
            'owner_id' => (string) ($subsite['owner_id'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $store
     */
    public function ownerId(array $store): string
    {
        return (string) ($store['owner_id'] ?? '');
    }
}
