<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Service;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\OwlPress\Contracts\RouteResolverInterface;
use Witals\Framework\Application;

final class SiteContextResolver
{
    public function __construct(
        private Application $app,
        private RouteResolverInterface $resolver,
        private DatabaseInterface $db,
    ) {
    }

    public function resolve(string $siteId): ?array
    {
        $subsite = $this->resolver->resolveBySiteId($siteId);
        if ($subsite === null) {
            return null;
        }

        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('owlpress.headless.business_id', ''));
        $storeId = '0';

        $store = $this->storeFromBookPress($businessId, $storeId) ?? $this->defaultStore($businessId, $storeId);

        return [
            'subsite' => $subsite,
            'store' => $store,
            'business_id' => $businessId,
            'store_id' => (string) ($store['id'] ?? $storeId),
            'owner_id' => (string) ($store['owner_id'] ?? ''),
        ];
    }

    public function ownerId(array $store): string
    {
        return (string) ($store['owner_id'] ?? '');
    }

    /**
     * The BookPress side of an OwlPress site lives in bow_bookpress_owners
     * (1:1 with bow_bookpress_subsites, migration010_split_bookpress_owners).
     *
     * Tries the internal id first, then the subsite business id, so callers can
     * pass either key. Anything unresolved falls back to defaultStore().
     */
    private function storeFromBookPress(string $businessId, string $storeId): ?array
    {
        $prefix = (string) ($this->app->config('bookpress.table_prefix') ?: ($this->app->config('pw.table_prefix') ?: 'pw_'));
        try {
            $row = $this->db->select('*')
                ->from($prefix . 'bookpress_owners')
                ->where('id', $storeId)
                ->run()
                ->fetch();

            if ($row !== false) {
                return $row;
            }

            $row = $this->db->select('*')
                ->from($prefix . 'bookpress_owners')
                ->where('subsite_id', $storeId)
                ->run()
                ->fetch();

            if ($row !== false) {
                return $row;
            }
        } catch (\Throwable $e) {
        }
        return null;
    }

    private function defaultStore(string $businessId, string $storeId): array
    {
        return [
            'id' => $storeId,
            'store_id' => $storeId,
            'external_id' => $storeId,
            'business_id' => $businessId,
            'owner_id' => '',
            'store_name' => 'OwlPress',
            'slug' => 'owlpress',
            'slogan' => '',
            'description' => '',
            'logo' => '',
            'banner' => '',
            'theme' => (string) $this->app->config('owlpress.theme.default', 'timeless'),
            'rating' => 0,
            'reviews_count' => 0,
            'followers_count' => 0,
            'sales_count' => 0,
            'location' => null,
            'phone' => null,
            'email' => null,
            'status' => 'active',
            'verified_at' => null,
            'payload' => [],
            'created_at' => 0,
            'updated_at' => 0,
        ];
    }
}
