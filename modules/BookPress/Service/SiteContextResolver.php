<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use Witals\Framework\Application;

/**
 * Resolve a BookPress sub-site + its owning account and expose the owner id
 * used for authorization (bookpress_owners.owner_id → auth token user_id).
 *
 * Subsites and owners are1:1: bow_bookpress_subsites.store_id points at
 * bow_bookpress_owners.id (migration010_split_bookpress_owners), so ownership
 * is a single indexed lookup. The two tables stay separate because a subsite
 * describes the site (theme, layout, custom domain) while an owner row
 * describes who runs it and how that account presents itself.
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

        $store = $storeId === '' ? null : $this->ownerRow($businessId, $storeId);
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
     * bow_bookpress_owners.id is the subsite's own id (1:1), so this is the
     * internal-id lookup — StoreRepository::findById() instead keys on
     * external_id and cannot be used here.
     *
     * @return array<string, mixed>|null
     */
    private function ownerRow(string $businessId, string $storeId): ?array
    {
        $prefix = (string) ($this->app->config('bookpress.table_prefix', 'pw_') ?: 'pw_');

        $row = $this->db->select('*')
            ->from($prefix . 'bookpress_owners')
            ->where('business_id', $businessId)
            ->where('id', $storeId)
            ->run()
            ->fetch();

        return $row === false ? null : (array) $row;
    }
}
