<?php

declare(strict_types=1);

namespace App\Services\Url;

final class ProductionUrlStrategy extends AbstractUrlStrategy
{
    public function getEnvironment(): string
    {
        return $this->environment !== '' ? $this->environment : 'production';
    }

    public function getMainHost(): string
    {
        $host = $this->hostFromUrl($this->configuredUrl());

        return $host ?? 'bookowl.org';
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
        return $url;
    }
}