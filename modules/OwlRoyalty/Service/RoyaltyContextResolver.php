<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Service;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use Witals\Framework\Application;

/**
     * Resolve an OwlRoyalty instance + its owning BookPress subsite and store
     * and expose the owner id used for authorization.
     */
    class RoyaltyContextResolver
    {
        public function __construct(
            private Application $app,
            private RouteResolverInterface $routeResolver,
            private RoyaltyRepositoryInterface $royaltyRepository,
            private LinkedSiteRepositoryInterface $linkedSiteRepository,
            private DatabaseInterface $db,
        ) {
        }

    /**
     * @return array{royalty: array<string, mixed>, subsite: array<string, mixed>, store: array<string, mixed>, business_id: string, subsite_id: string, store_id: string, owner_id: string}|null
     */
    public function resolveBySlug(string $slug): ?array
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        $royalty = $this->royaltyRepository->findBySlug($businessId, $slug);
        if ($royalty === null) {
            return null;
        }

        $subsiteId = (string) ($royalty['subsite_id'] ?? '');

        // Resolve the BookPress subsite
        $subsite = $this->routeResolver->resolveBySiteId($subsiteId);
        if ($subsite === null) {
            return null;
        }

        $businessId = (string) ($subsite['business_id'] ?? $businessId);

        // subsites.store_id → bow_bookpress_owners.id (1:1,
        // migration010_split_bookpress_owners): ownership lives in its own
        // table, not on the subsite row.
        $storeId = (string) ($subsite['store_id'] ?? '');
        $store = $storeId === '' ? null : $this->ownerRow($businessId, $storeId);
        if ($store === null) {
            return null;
        }

        return [
            'royalty' => $royalty,
            'subsite' => $subsite,
            'store' => $store,
            'business_id' => $businessId,
            'subsite_id' => $subsiteId,
            'store_id' => $storeId,
            'owner_id' => (string) ($store['owner_id'] ?? ''),
        ];
    }

    /**
     * @return array{royalty: array<string, mixed>, subsite: array<string, mixed>, store: array<string, mixed>, business_id: string, subsite_id: string, store_id: string, owner_id: string}|null
     */
    public function resolveByRoyaltyId(string $royaltyExternalId): ?array
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
        if ($royalty === null) {
            return null;
        }

        return $this->resolveBySlug((string) ($royalty['slug'] ?? ''));
    }

    /**
     * @param array<string, mixed> $store
     */
    public function ownerId(array $store): string
    {
        return (string) ($store['owner_id'] ?? '');
    }

    /**
     * bow_bookpress_owners.id is the subsite's own id (1:1), so this is an
     * internal-id lookup — RoyaltyRepository has no equivalent.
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

    /**
     * Resolve royalty context by BookPress subsite ID.
     * This finds the linked site and then resolves the royalty context.
     *
     * @return array{royalty: array<string, mixed>, subsite: array<string, mixed>, store: array<string, mixed>, business_id: string, subsite_id: string, store_id: string, owner_id: string}|null
     */
    public function resolveBySubsiteId(string $subsiteId): ?array
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');

        // Find the linked site for this subsite
        $linkedSite = $this->linkedSiteRepository->findBySubsite($businessId, $subsiteId);
        if ($linkedSite === null) {
            return null;
        }

        // Only return active linked sites
        if (($linkedSite['status'] ?? 'pending') !== 'active') {
            return null;
        }

        $royaltyExternalId = (string) ($linkedSite['royalty_external_id'] ?? '');
        if ($royaltyExternalId === '') {
            return null;
        }

        // Get the royalty details
        $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);
        if ($royalty === null) {
            return null;
        }

        // Now resolve the full context using the slug
        return $this->resolveBySlug((string) ($royalty['slug'] ?? ''));
    }

    public function canManageRoyalty(string $userId, string $royaltyExternalId): bool
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);

        if ($royalty === null) {
            return false;
        }

        // Owner can always manage
        if ((string) ($royalty['owner_id'] ?? '') === $userId) {
            return true;
        }

        // Check RBAC permission
        $access = $this->app->make(\PrestoWorld\AccessControl\AccessControlManager::class);
        $result = $access->canModule($userId, 'owlroyalty', 'manage', 'royalty:' . $royaltyExternalId);

        return $result['allowed'] ?? false;
    }

    public function canViewRoyalty(string $userId, string $royaltyExternalId): bool
    {
        $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
        $royalty = $this->royaltyRepository->findById($businessId, $royaltyExternalId);

        if ($royalty === null) {
            return false;
        }

        // Owner can always view
        if ((string) ($royalty['owner_id'] ?? '') === $userId) {
            return true;
        }

        // Check RBAC permission
        $access = $this->app->make(\PrestoWorld\AccessControl\AccessControlManager::class);
        $result = $access->canModule($userId, 'owlroyalty', 'view', 'royalty:' . $royaltyExternalId);

        return $result['allowed'] ?? false;
    }
}