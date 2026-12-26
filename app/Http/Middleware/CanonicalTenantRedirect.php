<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Permanent redirect from the internal /bookpress/{siteId}/… shape on the main
 * host to the sub-site's canonical tenant origin (custom domain when its SSL
 * is active, otherwise https://{siteId}.bookowl.org) with a clean path.
 *
 * The main host serves multiple sub-sites, so /bookpress/{siteId} is needed
 * internally to disambiguate them — but no prefixed URL ever reaches the
 * browser. Tenant hosts are excluded: their clean paths are rewritten to the
 * prefixed shape before routing by Module::registerCustomDomainRedirect(), so
 * redirecting them would loop.
 */
final class CanonicalTenantRedirect
{
    public function handle(Request $request, callable $next): Response
    {
        $path = $request->path();
        if ($path !== '/bookpress' && !str_starts_with($path, '/bookpress/')) {
            return $next($request);
        }

        if (!in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $host = StorefrontUrl::hostFromHeaders(
            $request->header('Host') ?? $request->server('HTTP_HOST'),
            $request->header('X-Forwarded-Host'),
        );
        $canonicalHost = StorefrontUrl::canonicalHost($host);
        $mainHost = StorefrontUrl::canonicalHost(
            parse_url((string) (getenv('APP_URL') ?: 'https://bookowl.org'), PHP_URL_HOST) ?: 'bookowl.org'
        );
        if ($canonicalHost === null || $canonicalHost === 'localhost' || $canonicalHost === '127.0.0.1'
            || $mainHost !== StorefrontUrl::MAIN_HOST || $canonicalHost !== $mainHost) {
            return $next($request);
        }

        $segments = array_values(array_filter(explode('/', $path), static fn (string $s): bool => $s !== ''));
        // '/bookpress' with no site id.
        if (count($segments) < 2) {
            return $next($request);
        }

        if (strtolower($segments[1]) === 'api') {
            // Account-scoped APIs (/bookpress/api/nhanh|audit|facebook/…) have
            // no site id in the path and are already served from a clean
            // /api/… URL on tenant hosts.
            if (in_array(strtolower($segments[2] ?? ''), StorefrontUrl::ACCOUNT_API_SEGMENTS, true)) {
                return $next($request);
            }
            $siteId = (string) ($segments[2] ?? '');
        } else {
            $siteId = (string) $segments[1];
        }

        if ($siteId === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $siteId)) {
            return $next($request);
        }

        if (!app()->has(RouteResolverInterface::class)) {
            return $next($request);
        }

        $subsite = app(RouteResolverInterface::class)->resolveBySiteId($siteId);
        if (!is_array($subsite)) {
            return $next($request);
        }

        $origin = StorefrontUrl::canonicalOrigin($subsite);
        if ($origin === null) {
            return $next($request);
        }

        $cleanPath = StorefrontUrl::cleanInternalPath($request->uri(), $siteId);

        return Response::redirect($origin . $cleanPath, 301);
    }
}
