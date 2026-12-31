<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

/**
 * StorefrontUrl — single source of truth for BookPress storefront URLs.
 *
 * The internal routing shape (/bookpress/{siteId}/… and /bookpress/api/…)
 * is used only inside the app and nginx; the browser never sees it:
 *
 *   - Tenant host (custom domain, `{siteId}.bookowl.org` subdomain, or a
 *     host in config/domains.json): clean root-relative paths (/cart,
 *     /api/nhanh/oauth-callback, /dashboard, …). The app rewrites those
 *     clean paths to the internal prefixed shape before routing.
 *
 *   - Main host (bookowl.org): absolute URLs on the sub-site's canonical
 *     tenant origin (https://sachcugiare.vn/cart, or
 *     https://{siteId}.bookowl.org/cart when no active custom domain), and
 *     incoming /bookpress/{siteId}/… GETs 301 to that origin with a clean path.
 *
 * EVERY BookPress URL is public-facing clean — no /bookpress/{siteId} prefix
 * ever reaches the browser, on a tenant host or on the main host:
 *
 *   Storefront:          /cart, /catalog, /product/dune-1.html
 *   Subsite dashboard:   /dashboard, /dashboard/bookpress-catalog
 *   Site editor:         /site-editor/home
 *   WordPress API/admin: /wp-json/wp/v2/..., /wp-admin/...
 *   Account-scoped API:  /api/nhanh/oauth-callback, /api/audit/products,
 *                        /api/facebook/oauth-callback
 *   Site-scoped API:     /api/catalog/products, /api/cart, /api/rental, ...
 *
 * The site id is implied by the host, so it is dropped from public API paths
 * too. Internally nginx/app still route to /bookpress/{siteId}/… and
 * /bookpress/api/{siteId}/…; this class is the single source of truth that
 * maps between the internal prefixed shape and the public clean shape.
 */
final class StorefrontUrl
{
    /**
     * Account-scoped BookPress API namespaces: internal /bookpress/api/{segment}
     * (no siteId in the route), public /api/{segment}.
     */
    public const ACCOUNT_API_SEGMENTS = [
        'nhanh',
        'audit',
        'facebook',
    ];

    /**
     * Site-scoped BookPress API namespaces: internal /bookpress/api/{siteId}/{segment},
     * public /api/{segment} on the site's own host.
     */
    public const SITE_API_SEGMENTS = [
        'site',
        'domain',
        'themes',
        'catalog',
        'cart',
        'checkout',
        'cross-sales',
        'channel',
        'rental',
        'owlroyalty',
        'messages',
        'layout',
        'book-position',
    ];

    /**
     * Global API namespaces served directly from /api/… which must never be
     * rewritten to a BookPress-subsite route on a tenant host.
     */
    public const GLOBAL_API_SEGMENTS = [
        'admin',
        'agents',
        'pos',
        'setup',
        'inventory',
        'feed',
        'pomodoro',
        'follow',
        'bookpress',
        'bookowl-api',
        'headless',
    ];

    /** Kept for backward compatibility: no segment is prefixed any more. */
    public const RESERVED_SEGMENTS = [];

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
     * Local development alias for a public domain: the last label is replaced
     * with "localhost" (sachcugiare.vn -> sachcugiare.localhost,
     * ocu.bookowl.vn -> ocu.bookowl.localhost). Browsers resolve *.localhost
     * to loopback without /etc/hosts.
     */
    public static function localAlias(mixed $domain): ?string
    {
        $host = self::canonicalHost($domain);
        if ($host === null) {
            return null;
        }

        $labels = explode('.', $host);
        if (count($labels) < 2) {
            return null;
        }

        $labels[count($labels) - 1] = 'localhost';

        return implode('.', $labels);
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

                $appEnv = strtolower((string) (getenv('APP_ENV') ?: 'local'));
                if (in_array($appEnv, ['local', 'development', 'dev', 'testing', 'test'], true)) {
                    $alias = self::localAlias($host);
                    if ($alias !== null) {
                        $map[$alias] = $siteId;
                    }
                }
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
     * Public base for this sub-site on the given request host:
     * '' (root-relative clean paths) on a tenant host, or the canonical
     * tenant origin (https://sachcugiare.vn / https://{siteId}.bookowl.org)
     * when reached via the main host. The /bookpress/{siteId} prefix is
     * internal routing only and never surfaces in a public URL.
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

        return self::absoluteBase($subsite, $host) ?? '';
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
        $tail = '/' . ltrim($path, '/');
        $domain = self::customDomainOf($subsite);
        if ($domain !== null && (string) ($subsite['ssl_status'] ?? 'none') === 'active') {
            return $scheme . '://' . $domain . ($path === '' || $path === '/' ? '/' : $tail);
        }

        // Current clean tenant host (e.g. cheephub.bookowl.org) is valid even
        // while a custom domain is still awaiting SSL/DNS.
        $normalizedHost = self::normalizeDomain($host);
        if ($normalizedHost !== null && self::isCleanHost($subsite, $normalizedHost)) {
            return $scheme . '://' . $normalizedHost . ($path === '' || $path === '/' ? '/' : $tail);
        }

        $origin = self::defaultOrigin($subsite, $scheme);
        if ($origin === null) {
            return null;
        }

        return $origin . ($path === '' || $path === '/' ? '/' : $tail);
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
     * Canonical tenant origin used for redirects and absolute links emitted
     * from the main host: the custom domain when its SSL is active, otherwise
     * the default {siteId}.bookowl.org subdomain.
     *
     * @param array<string, mixed> $subsite
     */
    public static function canonicalOrigin(array $subsite, string $scheme = 'https'): ?string
    {
        $domain = self::customDomainOf($subsite);
        if ($domain !== null && (string) ($subsite['ssl_status'] ?? 'none') === 'active') {
            return $scheme . '://' . $domain;
        }

        return self::defaultOrigin($subsite, $scheme);
    }

    /**
     * Clean any internal /bookpress/{siteId} or /bookpress/api prefix out of an
     * absolute URL (used by SSO return_to sanitization). Preserves the origin,
     * path tail and query string, and leaves URLs without a BookPress prefix
     * untouched.
     */
    public static function cleanAbsoluteUrl(string $url, string $siteId = ''): string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return $url;
        }

        $path = '/' . ltrim((string) ($parts['path'] ?? '/'), '/');
        if (!str_starts_with($path, '/bookpress/') && $path !== '/bookpress') {
            return $url;
        }

        $cleanPath = self::cleanInternalPath($path, $siteId);
        $origin = $parts['scheme'] . '://' . $parts['host']
            . (isset($parts['port']) ? ':' . $parts['port'] : '');

        return $origin . ($cleanPath === '/' ? '/' : $cleanPath)
            . (isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '')
            . (isset($parts['fragment']) && $parts['fragment'] !== '' ? '#' . $parts['fragment'] : '');
    }

    /**
     * Map an internal BookPress path (/bookpress/{siteId}/… or /bookpress/api/…)
     * to its public clean path (/cart, /api/nhanh/oauth-callback, /dashboard, …).
     * The site id is implied by the host and is removed from public API paths.
     *
     * Paths for other sites are returned unchanged.
     */
    public static function cleanInternalPath(string $internalPath, string $siteId): string
    {
        $query = '';
        $questionMark = strpos($internalPath, '?');
        if ($questionMark !== false) {
            $query = substr($internalPath, $questionMark);
            $internalPath = substr($internalPath, 0, $questionMark);
        }

        $path = '/' . ltrim($internalPath, '/');
        if (!str_starts_with($path, '/bookpress/') && $path !== '/bookpress') {
            return $internalPath;
        }

        $rest = substr($path, strlen('/bookpress'));
        $segments = array_values(array_filter(explode('/', $rest), static fn (string $s): bool => $s !== ''));

        if ($segments === []) {
            return '/' . $query;
        }

        $first = strtolower($segments[0]);

        // API: /bookpress/api/nhanh/… → /api/nhanh/… (account-scoped),
        // /bookpress/api/{siteId}/cart → /api/cart (site-scoped).
        if ($first === 'api') {
            array_shift($segments);
            $namespace = strtolower($segments[0] ?? '');
            $isAccountApi = in_array($namespace, self::ACCOUNT_API_SEGMENTS, true);
            $isSiteId = $siteId !== '' && $namespace === strtolower($siteId);
            if (!$isAccountApi && ($isSiteId || ($siteId === '' && $namespace !== ''))) {
                array_shift($segments);
            }

            return '/api' . ($segments !== [] ? '/' . implode('/', $segments) : '') . $query;
        }

        // Another subsite's internal path: leave untouched.
        if ($siteId !== '' && $first !== strtolower($siteId)) {
            return $internalPath;
        }

        array_shift($segments);

        return '/' . implode('/', $segments) . $query;
    }

    /**
     * Public URL of an internal BookPress path: root-relative clean path on a
     * tenant host, absolute canonical tenant URL on the main host.
     *
     * @param array<string, mixed> $subsite
     * @param array<string, string> $domainMap
     */
    public static function publicUrl(
        string $internalPath,
        array $subsite,
        ?string $host = null,
        array $domainMap = [],
        string $scheme = 'https'
    ): string {
        $cleanPath = self::cleanInternalPath($internalPath, self::siteIdOf($subsite));
        if (self::isCleanHost($subsite, $host, $domainMap)) {
            return $cleanPath;
        }

        $origin = self::absoluteBase($subsite, $host, $scheme);

        return ($origin ?? '') . $cleanPath;
    }

    /**
     * Map a public clean path arriving on a tenant host back to the internal
     * prefixed path the app's routes expect. Returns null when the path belongs
     * to a global (non-BookPress) endpoint and must be left alone.
     */
    public static function internalPath(string $cleanPath, string $siteId): ?string
    {
        if ($siteId === '') {
            return null;
        }

        $query = '';
        $questionMark = strpos($cleanPath, '?');
        if ($questionMark !== false) {
            $query = substr($cleanPath, $questionMark);
            $cleanPath = substr($cleanPath, 0, $questionMark);
        }

        $path = '/' . ltrim($cleanPath, '/');
        $segments = array_values(array_filter(explode('/', $path), static fn (string $s): bool => $s !== ''));

        if ($segments !== [] && strtolower($segments[0]) === 'api') {
            $namespace = strtolower($segments[1] ?? '');
            if ($namespace === '' || in_array($namespace, self::GLOBAL_API_SEGMENTS, true)) {
                return null;
            }

            if (in_array($namespace, self::ACCOUNT_API_SEGMENTS, true)) {
                return '/bookpress/api/' . implode('/', array_slice($segments, 1)) . $query;
            }

            if ($namespace === strtolower($siteId)) {
                // Legacy clean URL that still carries the site id.
                return '/bookpress/api/' . implode('/', $segments) . $query;
            }

            // Site-scoped API: host identifies the site, so insert its id.
            return '/bookpress/api/' . rawurlencode($siteId) . '/' . implode('/', array_slice($segments, 1)) . $query;
        }

        $staticPrefixes = ['assets', 'content', 'uploads', 'storage', 'livewire', 'owlpress', 'owlroyalty', 'install'];
        if ($segments !== [] && (strtolower($segments[0]) === 'bookpress' || in_array(strtolower($segments[0]), $staticPrefixes, true))) {
            return null;
        }

        return '/bookpress/' . rawurlencode($siteId) . ($path === '/' ? '' : $path) . $query;
    }

    /**
     * Remove the internal /bookpress/{siteId} and /bookpress/api prefixes from
     * rendered HTML. The prefixed shape is internal system routing only;
     * frontend URLs always live on the sub-site's canonical tenant origin.
     *
     * Modes:
     *   - Clean host (request Host is a tenant host): root-relative clean
     *     paths (/cart, /api/nhanh/oauth-callback, /dashboard, ...).
     *   - Main host with custom domain: absolute clean URLs on that domain
     *     (https://sachcugiare.vn/cart).
     *   - Main host without a custom domain: absolute clean URLs on the
     *     default tenant subdomain (https://cheephub.bookowl.org/cart).
     *   - Unknown/localhost host: unchanged (internal/dev serving).
     *
     * Absolute URLs baked into stored content are normalized in every
     * mode (wrong host dropped/replaced).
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

        if ($clean) {
            $targetBase = '';
        } elseif (self::customDomainOf($subsite) !== null && (string) ($subsite['ssl_status'] ?? 'none') === 'active') {
            $targetBase = 'https://' . self::customDomainOf($subsite);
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

        // Match /bookpress/{siteId}[/…] and /bookpress/api[/…], optionally
        // prefixed by an absolute http(s)/protocol-relative origin.
        $variants = array_values(array_unique([$siteId, rawurlencode($siteId), 'api']));
        foreach ($variants as $variant) {
            if ($variant === '') {
                continue;
            }

            $html = preg_replace_callback(
                '#(?:(?:https?:)?//[^/\s"\'<>]+)?/bookpress/' . preg_quote($variant, '#') . '(?![A-Za-z0-9_\-])([^\s"\'<>]*)#',
                static function (array $matches) use ($siteId, $variant, $targetBase): string {
                    $tail = $matches[1] ?? '';
                    $trailing = '';
                    if ($tail !== '' && preg_match('/[),;]+$/', $tail, $p) === 1) {
                        $trailing = $p[0];
                        $tail = substr($tail, 0, -strlen($trailing));
                    }

                    $internal = '/bookpress/' . $variant . $tail;
                    $cleanPath = self::cleanInternalPath($internal, $siteId);
                    if ($cleanPath === $internal) {
                        return $matches[0];
                    }
                    if ($cleanPath === '/' && $targetBase !== '') {
                        return $targetBase . $trailing;
                    }

                    return $targetBase . $cleanPath . $trailing;
                },
                $html
            ) ?? $html;
        }

        return $html;
    }
}
