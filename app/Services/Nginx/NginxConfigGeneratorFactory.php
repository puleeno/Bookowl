<?php

declare(strict_types=1);

namespace App\Services\Nginx;

use App\Services\Ssl\SslManager;

/**
 * Factory for nginx config generators (strategy per environment).
 */
final class NginxConfigGeneratorFactory
{
    public static function create(
        string $environment,
        array $config,
        SslManager $ssl,
        string $projectRoot,
        bool $ensureSsl = true,
    ): NginxConfigGeneratorInterface {
        $env = strtolower($environment);

        return match ($env) {
            'local', 'development', 'dev', 'testing', 'test'
                => new LocalNginxConfigGenerator($ssl, $config, $projectRoot, $ensureSsl),
            'production', 'prod', 'staging'
                => new ProductionNginxConfigGenerator($ssl, $config, $projectRoot, $ensureSsl),
            default => throw new \InvalidArgumentException("Unknown nginx environment: {$environment}"),
        };
    }
}
