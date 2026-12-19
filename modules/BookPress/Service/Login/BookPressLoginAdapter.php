<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\Login;

use PrestoWorld\Modules\BookPress\Service\Url\UrlRewriteStrategy;
use PrestoWorld\Modules\BookPress\Service\Url\UrlRewriteStrategyFactory;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * BookPressLoginAdapter — adapts the legacy global /login route to work
 * correctly for BookPress subsite login under both prefixed (/bookpress/{id}/login)
 * and clean (/login on tenant host) URL shapes.
 *
 * Uses the UrlRewriteStrategy (Strategy pattern) to avoid host-type
 * branching in the controller layer.
 */
final class BookPressLoginAdapter implements LoginUrlAdapter
{
    public function __construct(
        private UrlRewriteStrategy $strategy,
        private string $siteId,
        private ?string $customDomain = null,
    ) {}

    public function loginUrl(): string
    {
        return $this->strategy->loginUrl($this->siteId);
    }

    public function redirectToLogin(Request $request, string $returnTo): Response
    {
        $loginUrl = $this->loginUrl();
        $redirect = urlencode($returnTo);

        return Response::html('', 302, ['Location' => $loginUrl . '?redirect=' . $redirect]);
    }

    public function redirectAfterLogin(Request $request, string $defaultPath): Response
    {
        $origin = $this->strategy->storefrontOrigin($this->siteId, $this->customDomain);

        if ($origin === null) {
            // Internal/dev host — use the default path as-is.
            return Response::html('', 302, ['Location' => $defaultPath]);
        }

        $path = ltrim($defaultPath, '/');
        if ($path === '') {
            $path = '/';
        }

        $target = $origin . '/' . $path;
        $query = parse_url($request->uri(), PHP_URL_QUERY);
        if (is_string($query) && $query !== '') {
            $target .= '?' . $query;
        }

        return Response::html('', 302, ['Location' => $target]);
    }
}
