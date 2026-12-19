<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class RouteResolverRepository extends AbstractRepository implements RouteResolverInterface
{
    /**
     * @param string|null $domainsJsonPath config/domains.json mirroring the
     *                                     nginx host map (null = default path)
     */
    public function __construct(
        \Cycle\Database\DatabaseInterface $db,
        string $prefix,
        private ?string $domainsJsonPath = null,
    ) {
        parent::__construct($db, $prefix);
    }

    public function resolveBySiteId(string $siteId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
            ->where('subsite_id', $siteId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function resolveByDomain(string $domain): ?array
    {
        $normalized = StorefrontUrl::normalizeDomain($domain);
        if ($normalized === null) {
            return null;
        }

        $canonical = StorefrontUrl::canonicalHost($normalized);
        $variants = array_values(array_unique(array_filter([
            $normalized,
            $canonical,
            $canonical !== null ? 'www.' . $canonical : null,
        ])));

        // 1. Dedicated domain rows (bookpress_store_domains), active first.
        foreach ($variants as $variant) {
            $row = $this->db->select('*')
                ->from($this->table('bookpress_store_domains'))
                ->where('domain', $variant)
                ->where('status', 'active')
                ->run()
                ->fetch();

            if ($row === false) {
                continue;
            }

            $domainData = $this->decoded($row);
            $subsite = $this->findById((string) ($domainData['subsite_id'] ?? ''));

            if ($subsite === null) {
                $subsite = $this->resolveBySiteId((string) ($domainData['subsite_id'] ?? ''));
            }

            if ($subsite !== null) {
                return $subsite;
            }
        }

        // 2. Custom domain configured on the sub-site itself (dashboard
        //    "Cấu hình domain" — bow_bookpress_subsites.custom_domain).
        foreach ($variants as $variant) {
            $row = $this->db->select('*')
                ->from($this->table('bookpress_subsites'))
                ->where('custom_domain', $variant)
                ->run()
                ->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        }

        // 3. Static nginx host map (config/domains.json):
        //    sachcugiare.vn -> cheephub, even before the domain is saved
        //    into the sub-site row.
        if ($canonical !== null) {
            $siteId = $this->domainMap()[$canonical] ?? null;
            if ($siteId !== null && $siteId !== '') {
                $subsite = $this->resolveBySiteId($siteId);
                if ($subsite !== null) {
                    return $subsite;
                }
            }
        }

        // 4. Tenant subdomains: {siteId}.bookowl.org / {siteId}.bookpress.vn
        //    (mirrors the nginx $-tenant map; the row must still exist).
        if ($canonical !== null && preg_match('/^([a-z0-9-]+)\.(?:bookowl\.org|bookpress\.vn)$/', $canonical, $m)) {
            return $this->resolveBySiteId($m[1]);
        }

        return null;
    }

    public function resolveByPath(string $path): ?array
    {
        if ($path === '') {
            return null;
        }

        $segments = explode('/', trim($path, '/'));

        if (count($segments) < 2 || $segments[0] !== 'bookpress') {
            return null;
        }

        $siteId = $segments[1];

        return $this->resolveBySiteId($siteId);
    }

    public function getStoreUrl(string $subsiteId, string $path = ''): string
    {
        $tail = $path !== '' ? '/' . ltrim($path, '/') : '';

        // Accept either the site slug (subsite_id, e.g. "cheephub") or the
        // external id — historically only external_id was queried, which
        // silently fell back to the prefixed shape for slug callers.
        $subsite = $this->resolveBySiteId($subsiteId) ?? $this->findById($subsiteId);
        $siteSlug = $subsite !== null ? StorefrontUrl::siteIdOf($subsite) : $subsiteId;

        $domain = null;
        $sslActive = false;

        if ($subsite !== null) {
            $domain = StorefrontUrl::customDomainOf($subsite);
            $sslActive = (string) ($subsite['ssl_status'] ?? 'none') === 'active';
        }

        if ($domain === null) {
            $domainRow = $this->findActiveDomainRow($subsiteId, $siteSlug);
            if ($domainRow !== null) {
                $domain = StorefrontUrl::normalizeDomain($domainRow['domain'] ?? null);
                $sslActive = $sslActive
                    || (string) ($domainRow['ssl_status'] ?? 'none') === 'active'
                    || (string) ($domainRow['status'] ?? '') === 'active';
            }
        }

        if ($domain === null) {
            // Static nginx host map: domain => site (sachcugiare.vn -> cheephub).
            foreach ($this->domainMap() as $host => $mappedSiteId) {
                if ($mappedSiteId === $siteSlug || $mappedSiteId === $subsiteId) {
                    $domain = $host;
                    $sslActive = true;
                    break;
                }
            }
        }

        if ($domain !== null && $domain !== '') {
            $scheme = $sslActive ? 'https' : 'http';

            return $scheme . '://' . $domain . $tail;
        }

        // Every sub-site owns a default tenant subdomain
        // ({siteId}.bookowl.org via the nginx wildcard tenant map); the
        // prefixed /bookpress/{siteId}/… shape is internal routing only.
        // Only an unknown sub-site (no row found) keeps the prefixed form.
        if ($subsite !== null && $siteSlug !== '') {
            return 'https://' . strtolower($siteSlug) . '.' . StorefrontUrl::DEFAULT_SUBDOMAIN_SUFFIX . $tail;
        }

        return '/bookpress/' . $siteSlug . $tail;
    }

    /**
     * @return array<string, string> canonical host => site_id
     */
    private function domainMap(): array
    {
        return StorefrontUrl::domainMapFromFile($this->domainsJsonPath);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findActiveDomainRow(string $subsiteId, string $siteSlug): ?array
    {
        $candidates = array_values(array_unique(array_filter([$subsiteId, $siteSlug])));

        foreach ($candidates as $candidate) {
            $row = $this->db->select('*')
                ->from($this->table('bookpress_store_domains'))
                ->where('subsite_id', $candidate)
                ->where('status', 'active')
                ->run()
                ->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        }

        return null;
    }

    private function findById(string $subsiteId): ?array
    {
        if ($subsiteId === '') {
            return null;
        }

        $row = $this->db->select('*')
            ->from($this->table('bookpress_subsites'))
            ->where('external_id', $subsiteId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }
}
