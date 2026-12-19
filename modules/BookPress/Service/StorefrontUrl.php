<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

/**
 * StorefrontUrl — single source of truth for BookPress storefront URLs.
 *
 * A sub-site has two URL shapes:
 *
 *   - Prefixed (main host):  /bookpress/{siteId}/cart
 *     Served on bookowl.org (and any host that is not a tenant host), where
 *     the /bookpress/{siteId} prefix is required to reach the sub-site.
 *
 *   - Clean (tenant host):   /cart
 *     Served when the request Host is the sub-site's own host — its custom
 *     domain (e.g. sachcugiare.vn, configured in the dashboard and mapped in
 *     nginx), a `{siteId}.bookowl.org` subdomain, or a host listed in
 *     config/domains.json. Nginx rewrites the clean path to the prefixed one
 *     internally, so visitors must never see the prefix on these hosts.
 *
 * Absolute URLs always live on the sub-site's canonical tenant origin:
 * its custom domain when configured (https://sachcugiare.vn/cart),
 * otherwise its default subdomain (https://cheephub.bookowl.org/cart).
 * The /bookpress/{siteId} prefix is internal system routing only and
 * must never surface on the frontend.
 *
 * Reserved segments after the site id (api, wp-json, wp-admin, site-editor,
 * dashboard, layout, assets) are NOT storefront pages: they are internal
 * BookPress endpoints that must keep the /bookpress/{siteId} prefix even on
 * a custom domain (nginx passes /bookpress/ through unchanged), so the HTML
 * rewriter leaves them alone.
 */
final class StorefrontUrl
{
    /** First path segments after /bookpress/{siteId} that are not storefront pages. */
    public const RESERVED_SEGMENTS = [
        'api',
        'wp-json',
        'wp-admin',
        'site-editor',
        'dashboard',
        'layout',
        'assets',
    ];

    /** Subdomain suffixes that map `{siteId}.<suffix>` onto a BookPress sub-site. */
    private const TENANT_SUFFIXES = ['bookowl.org', 'bookpress.vn'];

    /**
     * Canonical tenant host every sub-site owns by default
     * ({siteId}.bookowl.org); the main host bookowl.org itself.
     * The prefixed /bookpress/{siteId}/… shape is internal system routing
     * only — frontend URLs always live on a tenant host (this default
     * subdomain, or the configured custom domain).
     */
    public const DEFAULT_SUBDOMAIN_SUFFIX = 'bookowl.org';

    public const MAIN_HOST = 'bookowl.org';

    /**
     * Normalize a user-supplied domain into a bare host name.
     *
     * Accepts "https://www.SachCuGiaRe.vn/" and returns "www.sachcugiare.vn".
     * Returns null for empty input.
     */
    public static function normalizeDomain(mixed $domain): ?string
    {
        if ($domain === null) {
            return null;
        }

        $host = trim((string) $domain);
        if ($host === '') {
            return null;
        }

        $host = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $host) ?? $host;
        $host = explode('/', $host)[0];
        $host = explode('?', $host)[0];
        $host = explode('#', $host)[0];
        $host = explode(':', $host)[0];
        $host = strtolower(trim($host, " \t\n\r\0\x0B."));

        return $host !== '' ? $host : null;
    }

    /**
     * Canonical host for comparisons: normalized, with a leading "www."
     * removed so sachcugiare.vn and www.sachcugiare.vn compare equal.
     */
    public static function canonicalHost(mixed $host): ?string
    {
        $host = self::normalizeDomain($host);
        if ($host === null) {
            return null;
        }

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    public static function isValidDomain(string $domain): bool
    {
        if (strlen($domain) > 253 || !str_contains($domain, '.')) {
            return false;
        }

        foreach (explode('.', $domain) as $label) {
            if ($label === '' || strlen($label) > 63) {
                return false;
            }
            if (!preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $label)) {
                return false;
            }
        }

        $tld = substr($domain, strrpos($domain, '.') + 1);

        return preg_match('/^[a-z]{2,}$/', $tld) === 1;
    }

    /**
     * Validate + normalize a domain submitted from the dashboard.
     *
     * Returns null when the field is empty (clearing the domain), the bare
     * host name when valid, and throws with a Vietnamese message otherwise.
     */
    public static function validateDomain(mixed $domain): ?string
    {
        $normalized = self::normalizeDomain($domain);

        if ($normalized === null || $normalized === '') {
            return null;
        }

        if (!self::isValidDomain($normalized)) {
            throw new \InvalidArgumentException(
                'Tên miền "' . $normalized . '" không hợp lệ. Ví dụ đúng: sachcugiare.vn'
            );
        }

        if ($normalized === 'localhost' || str_ends_with($normalized, '.bookowl.org')) {
            throw new \InvalidArgumentException(
                'Tên miền này thuộc hệ thống BookOwl — hãy dùng subdomain dạng <site>.bookowl.org thay vì đặt làm custom domain.'
            );
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $subsite
     */
    public static function siteIdOf(array $subsite): string
    {
        return trim((string) ($subsite['subsite_id'] ?? $subsite['slug'] ?? ''));
    }

    /**
     * The sub-site's configured custom domain (bare host), if any.
     *
     * @param array<string, mixed> $subsite
     */
    public static function customDomainOf(array $subsite): ?string
    {
        return self::normalizeDomain($subsite['custom_domain'] ?? null);
    }

    /**
     * Pick the effective request host from proxy-aware headers.
     */
    public static function hostFromHeaders(mixed $host = null, mixed $forwardedHost = null): ?string
    {
        foreach ([$forwardedHost, $host] as $candidate) {
            $normalized = self::normalizeDomain($candidate);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }

    /**
     * Read config/domains.json into a canonical-host => site_id map.
     *
     * This file mirrors the nginx host map (deploy/nginx/live/conf.d/
     * 00-bookowl-upstreams.conf): sachcugiare.vn -> cheephub. It lets the
     * app use clean URLs for those hosts even before the domain is saved
     * into bow_bookpress_subsites.custom_domain. Fail-soft: any problem
     * yields an empty map.
     *
     * @return array<string, string> canonical host => site_id
     */
    public static function domainMapFromFile(?string $path = null): array
    {
        $path ??= dirname(__DIR__, 3) . '/config/domains.json';

        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded) || !is_array($decoded['domains'] ?? null)) {
            return [];
        }

        $map = [];
        foreach ($decoded['domains'] as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $host = self::canonicalHost($entry['domain'] ?? null);
            $siteId = trim((string) ($entry['site_id'] ?? ''));
            if ($host !== null && $siteId !== '' && $siteId !== 'main') {
                $map[$host] = $siteId;
            }
        }

        return $map;
    }

    /**
     * Whether $host is a tenant host of this sub-site, so storefront links
     * must use the clean root shape (/cart) instead of /bookpress/{siteId}/cart.
     *
     * @param array<string, mixed> $subsite
     * @param array<string, string> $domainMap canonical host => site_id (config/domains.json)
     */
    public static function isCleanHost(array $subsite, ?string $host, array $domainMap = []): bool
    {
        $canonical = self::canonicalHost($host);
        if ($canonical === null) {
            return false;
        }

        $siteId = self::siteIdOf($subsite);
        if ($siteId === '') {
            return false;
        }

        $customDomain = self::canonicalHost(self::customDomainOf($subsite));
        if ($customDomain !== null && $customDomain === $canonical) {
            return true;
        }

        if (($domainMap[$canonical] ?? null) === $siteId) {
            return true;
        }

        foreach (self::TENANT_SUFFIXES as $suffix) {
            if ($canonical === strtolower($siteId) . '.' . $suffix) {
                return true;
            }
        }

        return false;
    }

    /**
     * Prefix under which this sub-site's storefront lives for the given
     * request host: '' on a clean tenant host, '/bookpress/{siteId}' otherwise.
     *
     * @param array<string, mixed> $subsite
     * @param array<string, string> $domainMap
     */
    public static function basePath(array $subsite, ?string $host = null, array $domainMap = []): string
    {
        $siteId = self::siteIdOf($subsite);

        if ($siteId === '' || self::isCleanHost($subsite, $host, $domainMap)) {
            return '';
        }

        return '/bookpress/' . rawurlencode($siteId);
    }

    /**
     * Relative storefront URL for $path ('' or '/' = sub-site home).
     *
     * @param array<string, mixed> $subsite
     * @param array<string, string> $domainMap
     */
    public static function path(array $subsite, string $path = '', ?string $host = null, array $domainMap = []): string
    {
        $base = self::basePath($subsite, $host, $domainMap);
        $tail = '/' . ltrim($path, '/');

        if ($base === '') {
            return $tail;
        }

        return $path === '' || $path === '/' ? $base : $base . $tail;
    }

    /**
     * Default tenant origin every sub-site owns: https://{siteId}.bookowl.org
     *
     * @param array<string, mixed> $subsite
     */
    public static function defaultOrigin(array $subsite, string $scheme = 'https'): ?string
    {
        $siteId = self::siteIdOf($subsite);
        if ($siteId === '') {
            return null;
        }

        return $scheme . '://' . strtolower($siteId) . '.' . self::DEFAULT_SUBDOMAIN_SUFFIX;
    }

    /**
     * Absolute storefront URL on the sub-site's canonical tenant origin:
     * the custom domain when configured, otherwise the current clean
     * tenant host, otherwise the default {siteId}.bookowl.org subdomain.
     * Null only when the sub-site has no id at all.
     *
     * @param array<string, mixed> $subsite
     */
    public static function absoluteUrl(array $subsite, string $path = '', ?string $host = null, string $scheme = 'https'): ?string
    {
        $domain = self::customDomainOf($subsite);
        if ($domain === null) {
            $normalizedHost = self::normalizeDomain($host);
            if ($normalizedHost !== null && self::isCleanHost($subsite, $normalizedHost)) {
                $domain = $normalizedHost;
            }
        }

        if ($domain === null) {
            $origin = self::defaultOrigin($subsite, $scheme);
            if ($origin === null) {
                return null;
            }

            $tail = '/' . ltrim($path, '/');

            return $origin . ($path === '' || $path === '/' ? '/' : $tail);
        }

        $tail = '/' . ltrim($path, '/');

        return $scheme . '://' . $domain . ($path === '' || $path === '/' ? ($tail === '/' ? '/' : '') : $tail);
    }

    /**
     * Absolute storefront origin ('https://sachcugiare.vn'), falling back to
     * the request's clean tenant host. Null on the main prefixed host.
     *
     * @param array<string, mixed> $subsite
     */
    public static function absoluteBase(array $subsite, ?string $host = null, string $scheme = 'https'): ?string
    {
        $url = self::absoluteUrl($subsite, '', $host, $scheme);

        return $url === null ? null : rtrim($url, '/');
    }

    /**
     * Remove the /bookpress/{siteId} root prefix from rendered storefront
     * HTML. The prefixed shape is internal system routing only; frontend
     * URLs always live on a tenant host.
     *
     * Modes:
     *   - Clean host (request Host is a tenant host): root-relative clean
     *     paths (/cart). Nginx rewrites them back internally.
     *   - Custom domain configured (any other host): absolute clean URLs
     *     on that domain (https://sachcugiare.vn/cart).
     *   - Main host without a custom domain: absolute clean URLs on the
     *     default tenant subdomain (https://cheephub.bookowl.org/cart).
     *   - Otherwise (unknown/localhost host, no custom domain): unchanged
     *     — internal/dev serving keeps the prefixed shape.
     *
     * Absolute URLs baked into stored content are normalized in every
     * mode (wrong host dropped/replaced). Reserved segments (api,
     * wp-json, site-editor, ...) keep their prefix — see RESERVED_SEGMENTS.
     *
     * @param array<string, mixed> $subsite
     * @param array<string, string> $domainMap
     */
    public static function rewriteHtml(string $html, array $subsite, ?string $host = null, array $domainMap = [], ?string $mainHost = null): string
    {
        if ($html === '') {
            return $html;
        }

        $siteId = self::siteIdOf($subsite);
        if ($siteId === '') {
            return $html;
        }

        $clean = self::isCleanHost($subsite, $host, $domainMap);
        $customDomain = self::customDomainOf($subsite);

        if ($clean) {
            // '' → root-relative clean paths.
            $targetBase = '';
        } elseif ($customDomain !== null) {
            $targetBase = 'https://' . $customDomain;
        } elseif ($host !== null) {
            $canonicalHost = self::canonicalHost($host);
            $canonicalMain = self::canonicalHost($mainHost) ?? self::MAIN_HOST;
            if ($canonicalHost === null || $canonicalHost === 'localhost' || $canonicalHost === '127.0.0.1'
                || $canonicalHost !== $canonicalMain) {
                return $html;
            }
            $targetBase = self::defaultOrigin($subsite);
            if ($targetBase === null) {
                return $html;
            }
        } else {
            return $html;
        }

        $reserved = self::RESERVED_SEGMENTS;

        foreach (array_unique([$siteId, rawurlencode($siteId)]) as $variant) {
            if ($variant === '') {
                continue;
            }

            $html = preg_replace_callback(
                '#(?:(?:https?:)?//[^/\s\"\'<>]+)?/bookpress/' . preg_quote($variant, '#') . '(?![A-Za-z0-9_\-])(?:/([A-Za-z0-9_\-]+))?#',
                static function (array $matches) use ($reserved, $variant, $targetBase): string {
                    $segment = $matches[1] ?? '';
                    if ($segment === '') {
                        return $targetBase === '' ? '/' : $targetBase;
                    }
                    if (in_array(strtolower($segment), $reserved, true)) {
                        return '/bookpress/' . $variant . '/' . $segment;
                    }

                    return $targetBase . '/' . $segment;
                },
                $html
            ) ?? $html;
        }

        return $html;
    }
}
