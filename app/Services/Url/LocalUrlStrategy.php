<?php

declare(strict_types=1);

namespace App\Services\Url;

final class LocalUrlStrategy extends AbstractUrlStrategy
{
    public function getEnvironment(): string
    {
        return $this->environment !== '' ? $this->environment : 'local';
    }

    public function getMainHost(): string
    {
        $host = $this->hostFromUrl($this->configuredUrl());

        return $host ?? 'localhost';
    }

    public function getMainUrl(): string
    {
        $url = $this->configuredUrl();
        if (is_string($url) && $url !== '') {
            return rtrim($url, '/');
        }

        return 'https://' . $this->getMainHost();
    }

    public function transform(string $url): string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['host']) || !is_string($parts['host']) || $parts['host'] === '') {
            return $url;
        }

        $host = strtolower($parts['host']);
        $localHost = $this->toLocalHost($host);

        $parts['host'] = $localHost;

        if (isset($parts['query']) && is_string($parts['query']) && $parts['query'] !== '') {
            parse_str($parts['query'], $query);
            if (is_array($query)) {
                array_walk_recursive($query, function (&$value): void {
                    if (is_string($value) && str_contains($value, '://')) {
                        $value = $this->transform($value);
                    }
                });
                $parts['query'] = http_build_query($query);
            }
        }

        return $this->rebuildUrl($parts, $localHost);
    }

    private function toLocalHost(string $host): string
    {
        if ($host === 'bookowl.org' || $host === 'www.bookowl.org') {
            return 'localhost';
        }

        $labels = explode('.', $host);
        if (count($labels) < 2) {
            return $host;
        }

        $labels[count($labels) - 1] = 'localhost';

        return implode('.', $labels);
    }
}