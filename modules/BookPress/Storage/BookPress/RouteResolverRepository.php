<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class RouteResolverRepository extends AbstractRepository implements RouteResolverInterface
{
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
        $row = $this->db->select('*')
            ->from($this->table('bookpress_store_domains'))
            ->where('domain', $domain)
            ->where('status', 'active')
            ->run()
            ->fetch();

        if ($row === false) {
            return null;
        }

        $domainData = $this->decoded($row);
        $subsite = $this->findById((string) ($domainData['subsite_id'] ?? ''));

        if ($subsite === null) {
            $subsiteRow = $this->db->select('*')
                ->from($this->table('bookpress_subsites'))
                ->where('external_id', (string) ($domainData['subsite_id'] ?? ''))
                ->run()
                ->fetch();

            $subsite = $subsiteRow === false ? null : $this->decoded($subsiteRow);
        }

        return $subsite;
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
        $row = $this->db->select(['custom_domain', 'ssl_status'])
            ->from($this->table('bookpress_subsites'))
            ->where('external_id', $subsiteId)
            ->run()
            ->fetch();

        if ($row === false) {
            return '/bookpress/' . $subsiteId . ($path !== '' ? '/' . ltrim($path, '/') : '');
        }

        /** @var string|null $customDomain */
        $customDomain = $row['custom_domain'] ?? null;
        /** @var string $sslStatus */
        $sslStatus = (string) ($row['ssl_status'] ?? 'none');
        $scheme = $sslStatus === 'active' ? 'https' : 'http';

        if ($customDomain !== null && $customDomain !== '') {
            return $scheme . '://' . $customDomain . ($path !== '' ? '/' . ltrim($path, '/') : '');
        }

        return '/bookpress/' . $subsiteId . ($path !== '' ? '/' . ltrim($path, '/') : '');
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
