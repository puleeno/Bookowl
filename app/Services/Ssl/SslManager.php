<?php

declare(strict_types=1);

namespace App\Services\Ssl;

/**
 * Facade around the SSL strategy factory. One instance per application; keeps
 * the driver config and returns the right adapter for each domain.
 */
final class SslManager
{
    public function __construct(private array $config = [])
    {
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getDriver(): string
    {
        return (string) ($this->config['driver'] ?? 'openssl');
    }

    public function getEnvironment(): string
    {
        return (string) ($this->config['env'] ?? 'local');
    }

    public function adapter(string $domain): SslAdapterInterface
    {
        return SslAdapterFactory::fromConfig($domain, $this->config);
    }

    public function adapterForEnvironment(string $environment, string $domain): SslAdapterInterface
    {
        return SslAdapterFactory::createForEnvironment($environment, $domain, $this->config);
    }

    public function ensure(string $domain): SslAdapterInterface
    {
        $adapter = $this->adapter($domain);
        $adapter->ensureCertificate();

        return $adapter;
    }
}
