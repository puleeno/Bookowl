<?php

declare(strict_types=1);

namespace App\Services\Url;

final class UrlManager
{
    private UrlStrategyInterface $strategy;

    public function __construct(?string $environment = null, array $config = [])
    {
        $env = $environment ?? getenv('APP_ENV') ?: 'production';
        if (!is_string($env) || $env === '') {
            $env = 'production';
        }

        $this->strategy = UrlStrategyFactory::create($env, $config);
    }

    public static function make(?string $environment = null, array $config = []): self
    {
        return new self($environment, $config);
    }

    public function getStrategy(): UrlStrategyInterface
    {
        return $this->strategy;
    }

    public function getEnvironment(): string
    {
        return $this->strategy->getEnvironment();
    }

    public function isLocal(): bool
    {
        return in_array(strtolower($this->getEnvironment()), ['local', 'development', 'dev'], true);
    }

    public function getMainHost(): string
    {
        return $this->strategy->getMainHost();
    }

    public function getMainUrl(): string
    {
        return $this->strategy->getMainUrl();
    }

    public function transform(string $url): string
    {
        return $this->strategy->transform($url);
    }

    public function transformUrl(string $url): string
    {
        return $this->transform($url);
    }
}