<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

trait BookPressLoginRedirect
{
    private function bookpressLoginUrl(): string
    {
        $env = getenv('BOOKPRESS_LOGIN_URL');
        if ($env !== false && $env !== '') {
            return $env;
        }

        if (function_exists('app')) {
            try {
                $url = app()->config('bookpress.login_url', null);
                if (is_string($url) && $url !== '') {
                    return $url;
                }
            } catch (\Throwable) {
            }
        }

        return '/login';
    }

    public function hasCustomLoginUrl(): bool
    {
        return $this->bookpressLoginUrl() !== '/login';
    }

    private function defaultLoginRedirect(Request $request, string $returnTo): Response
    {
        $redirect = urlencode($returnTo);

        return Response::html('', 302, ['Location' => '/login?redirect=' . $redirect]);
    }

    private function customLoginRedirect(Request $request, string $returnTo): Response
    {
        $loginUrl = $this->bookpressLoginUrl();
        $redirect = urlencode($returnTo);

        if ($loginUrl === '' || $loginUrl === '/login') {
            return $this->defaultLoginRedirect($request, $returnTo);
        }

        if (str_starts_with($loginUrl, '/')) {
            return Response::html('', 302, ['Location' => $loginUrl . '?redirect=' . $redirect]);
        }

        $sep = str_contains($loginUrl, '?') ? '&' : '?';

        return Response::html('', 302, ['Location' => $loginUrl . $sep . 'redirect=' . $redirect]);
    }

    public function loginOrSsoRedirect(Request $request, string $returnTo, bool $isCustomDomain): Response
    {
        if ($this->hasCustomLoginUrl()) {
            return $this->customLoginRedirect($request, $returnTo);
        }

        if ($isCustomDomain) {
            return $this->ssoRedirect($request, $returnTo);
        }

        return $this->defaultLoginRedirect($request, $returnTo);
    }

    protected function ssoRedirect(Request $request, string $returnTo): Response
    {
        $returnTo = \App\Services\Url\UrlManager::make()->transform($returnTo);
        $main = \App\Services\Url\UrlManager::make()->getMainHost();
        $init = 'https://' . $main . '/sso/init?return_to=' . urlencode($returnTo);

        return Response::html('', 302, ['Location' => $init]);
    }
}
