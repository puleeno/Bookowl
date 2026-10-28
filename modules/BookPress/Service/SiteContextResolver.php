<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use Witals\Framework\Application;

/**
 * Resolve a BookPress sub-site + its owning store and expose the owner id
 * used for authorization (stores.owner_id → auth token user_id).
 *
 * Every owner-scoped BookPress API resolves its site through this class so
 * the tenant/ownership boundary is enforced in exactly one place.
 */
final class SiteContextResolver
{
    public function __construct(
        private Application $app,
        private RouteResolverInterface $resolver,
        private DatabaseInterface $db,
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
        $storeId = (string) ($subsite['store_id'] ?? '');

        $store = $storeId === '' ? null : $this->storeByInternalId($businessId, $storeId);
        if ($store === null) {
            return null;
        }

        return [
            'subsite' => $subsite,
            'store' => $store,
            'business_id' => $businessId,
            'store_id' => $storeId,
            'owner_id' => (string) ($store['owner_id'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $store
     */
    public function ownerId(array $store): string
    {
        return (string) ($store['owner_id'] ?? '');
    }

    /**
     * Subsites store the store's INTERNAL id in store_id, but StoreRepository::findById
     * looks up by external_id — query by internal id directly (same as SubsiteController).
     *
     * @return array<string, mixed>|null
     */
    private function storeByInternalId(string $businessId, string $storeId): ?array
    {
        $prefix = (string) ($this->app->config('bookpress.table_prefix', 'pw_') ?: 'pw_');

        $row = $this->db->select('*')
            ->from($prefix . 'bookpress_stores')
            ->where('business_id', $businessId)
            ->where('id', $storeId)
            ->run()
            ->fetch();

        return $row === false ? null : (array) $row;
    }
}
