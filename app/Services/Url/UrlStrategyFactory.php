<?php

declare(strict_types=1);

namespace App\Services\Url;

final class UrlStrategyFactory
{
    public static function create(string $environment, array $config = []): UrlStrategyInterface
    {
        $env = strtolower($environment);
        $isLocal = in_array($env, ['local', 'development', 'dev'], true);

        if ($isLocal) {
            return new LocalUrlStrategy($config, $environment);
        }

        return new ProductionUrlStrategy($config, $environment);
    }

    public static function fromEnvironment(?string $environment = null, ?array $config = null): UrlStrategyInterface
    {
        $env = $environment ?? getenv('APP_ENV') ?: 'production';
        if (!is_string($env) || $env === '') {
            $env = 'production';
        }

        return self::create($env, $config ?? []);
    }
}