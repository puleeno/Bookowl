<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\Login;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * LoginUrlAdapter — Adapter interface for BookPress login URL handling.
 *
 * Adapts the legacy global /login route to work correctly when BookPress
 * subsite login is served at /bookpress/{siteId}/login (prefixed) or
 * /login (clean tenant host). Callers don't branch on host type; they
 * delegate to the adapter.
 */
interface LoginUrlAdapter
{
    /**
     * Build the login URL for the current request context — either /login
     * (clean host) or /bookpress/{siteId}/login (main host).
     */
    public function loginUrl(): string;

    /**
     * Build a redirect response to the login page with a return-to URL.
     * The return-to is URL-encoded as the `redirect` query parameter.
     */
    public function redirectToLogin(Request $request, string $returnTo): Response;

    /**
     * Build a redirect response after successful login, targeting the
     * clean storefront shape appropriate for the current host.
     */
    public function redirectAfterLogin(Request $request, string $defaultPath): Response;
}
