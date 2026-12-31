<?php

declare(strict_types=1);

namespace App\Services\Url;

abstract class AbstractUrlStrategy implements UrlStrategyInterface
{
    protected string $environment;
    protected array $config;

    public function __construct(array $config = [], string $environment = '')
    {
        $this->config = $config;
        $this->environment = $environment !== ''
            ? $environment
            : (string) ($config['env'] ?? getenv('APP_ENV') ?: 'production');
    }

    protected function configuredUrl(): ?string
    {
        foreach (['APP_URL', 'BOOKOWL_MAIN_DOMAIN'] as $key) {
            $value = getenv($key);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        $configured = $this->config['main_url'] ?? $this->config['app_url'] ?? null;
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return null;
    }

    protected function hostFromUrl(?string $url): ?string
    {
        if (!is_string($url) || $url === '') {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            return $host;
        }

        $clean = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $url) ?? $url;
        $clean = explode('/', $clean)[0];
        $clean = explode(':', $clean)[0];

        return $clean !== '' ? $clean : null;
    }

    protected function rebuildUrl(array $parts, string $host): string
    {
        $scheme = (string) ($parts['scheme'] ?? 'https');
        $user = '';
        if (isset($parts['user']) && is_string($parts['user']) && $parts['user'] !== '') {
            $user = $parts['user'];
            if (isset($parts['pass']) && is_string($parts['pass'])) {
                $user .= ':' . $parts['pass'];
            }
            $user .= '@';
        }
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path = (string) ($parts['path'] ?? '');
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#' . $parts['fragment'] : '';

        return $scheme . '://' . $user . $host . $port . $path . $query . $fragment;
    }
}