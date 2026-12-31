<?php

declare(strict_types=1);

namespace App\Services\Ssl;

/**
 * Factory for SSL strategies. Picks the openssl adapter for local/dev and the
 * Let's Encrypt adapter for production, based on config/ssl.php (SSL_DRIVER or
 * APP_ENV).
 */
final class SslAdapterFactory
{
    public static function create(string $driver, string $domain, array $config = []): SslAdapterInterface
    {
        $driver = strtolower($driver);
        $local = $config['local'] ?? [];
        $le = $config['letsencrypt'] ?? [];

        return match ($driver) {
            'openssl', 'local', 'self-signed' => new LocalOpensslAdapter(
                dir: (string) ($local['cert_dir'] ?? dirname(__DIR__, 3) . '/storage/ssl/local'),
                domains: (array) ($local['domains'] ?? ['localhost']),
                commonName: isset($local['common_name']) ? (string) $local['common_name'] : null,
                days: (int) ($local['days'] ?? 365),
                keyBits: (int) ($local['key_bits'] ?? 2048),
            ),
            'letsencrypt', 'le', 'production' => new ProductionLetsEncryptAdapter(
                domain: $domain,
                liveDir: (string) ($le['live_dir'] ?? '/etc/letsencrypt/live'),
                webroot: (string) ($le['webroot'] ?? '/var/www/certbot/webroot'),
                email: (string) ($le['email'] ?? 'admin@bookowl.org'),
                issueIfMissing: (bool) ($le['issue_if_missing'] ?? false),
            ),
            default => throw new \InvalidArgumentException("Unknown SSL driver: {$driver}"),
        };
    }

    public static function fromConfig(string $domain, ?array $config = null): SslAdapterInterface
    {
        $config ??= self::loadConfig();

        return self::create((string) ($config['driver'] ?? 'openssl'), $domain, $config);
    }

    public static function createForEnvironment(string $environment, string $domain, ?array $config = null): SslAdapterInterface
    {
        $config ??= self::loadConfig();
        $env = strtolower($environment);
        $isLocal = in_array($env, ['local', 'development', 'dev', 'testing', 'test'], true);
        $driver = $isLocal ? 'openssl' : 'letsencrypt';

        return self::create($driver, $domain, $config);
    }

    public static function loadConfig(): array
    {
        $path = dirname(__DIR__, 3) . '/config/ssl.php';
        if (!is_file($path)) {
            return [];
        }

        $config = require $path;

        return is_array($config) ? $config : [];
    }
}
