<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Storage\OwlPress;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\OwlPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\OwlPress\Storage\AbstractRepository;

final class RouteResolverRepository extends AbstractRepository implements RouteResolverInterface
{
    public function resolveBySiteId(string $siteId): ?array
    {
        if ($siteId === '' || $siteId === 'owlpress') {
            $businessId = (string) (\function_exists('app') ? app()->config('owlpress.headless.business_id', '') : '');
            if ($businessId === '' && \function_exists('app')) {
                $businessId = (string) app()->config('book-catalog.headless.business_id', '');
            }

            return [
                'subsite_id' => 'owlpress',
                'business_id' => $businessId,
                'store_id' => 'default',
                'title' => 'OwlPress',
                'theme' => \function_exists('app') ? (string) app()->config('owlpress.theme.default', 'timeless') : 'timeless',
                'custom_domain' => null,
                'ssl_status' => 'none',
                'is_active' => true,
            ];
        }

        try {
            $row = $this->db->select('*')
                ->from($this->table('owlpress_subsites'))
                ->where('subsite_id', $siteId)
                ->where('is_active', true)
                ->run()
                ->fetch();

            return $row === false ? null : $row;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function resolveByDomain(string $host): ?array
    {
        try {
            $row = $this->db->select('*')
                ->from($this->table('owlpress_subsites'))
                ->where('custom_domain', $host)
                ->where('is_active', true)
                ->run()
                ->fetch();

            if ($row !== false) {
                return $row;
            }
        } catch (\Throwable $e) {
        }

        $suffix = \function_exists('app') ? (string) app()->config('owlpress.domain.suffix', 'owlpress.vn') : 'owlpress.vn';
        $suffix = ltrim($suffix, '.');
        if ($suffix !== '' && str_ends_with($host, '.' . $suffix)) {
            $siteId = substr($host, 0, -(strlen($suffix) + 1));
            if ($siteId !== '' && strpos($siteId, '.') === false) {
                return $this->resolveBySiteId($siteId);
            }
        }

        return null;
    }

    public function resolveByPath(string $path): ?array
    {
        $path = trim($path, '/');
        $segments = $path === '' ? [] : explode('/', $path);
        if ($segments === []) {
            return $this->resolveBySiteId('owlpress');
        }
        // For single-instance, try first segment if it's not a known page type
        $first = $segments[0] ?? '';
        if ($first !== 'owlpress') {
            // Could be direct path, treat as owlpress
            return $this->resolveBySiteId('owlpress');
        }
        if (isset($segments[1]) && $segments[1] !== '' && !in_array($segments[1], ['home', 'catalog', 'product', 'vouchers', 'about', 'assets'], true)) {
            // Might be siteId in old style, but prefer single instance
        }
        return $this->resolveBySiteId('owlpress');
    }

    public function getStoreUrl(string $subsiteId, string $path = ''): string
    {
        $base = '/owlpress';
        if ($path === '') {
            return $base;
        }
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
