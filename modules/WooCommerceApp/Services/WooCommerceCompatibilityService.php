<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\WooCommerceApp\Services;

use PrestoWorld\Modules\WooCommerceApp\Storage\WooCommerceApp\DomainRepository;

final class WooCommerceCompatibilityService
{
    public function __construct(
        private DomainRepository $domains,
        private array $enabledDomains = [],
    ) {}

    public function isEnabled(): bool
    {
        return true;
    }

    public function isDomainAllowed(string $host): bool
    {
        if ($this->enabledDomains === []) {
            return true;
        }

        return in_array($host, $this->enabledDomains, true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDomains(): array
    {
        return $this->domains->findAll();
    }

    public function getDomain(string $domain): ?array
    {
        return $this->domains->findByDomain($domain);
    }

    public function saveDomain(array $data): array
    {
        return $this->domains->save($data);
    }

    public function deleteDomain(string $domain): bool
    {
        return $this->domains->delete($domain);
    }

    public function toggleDomain(string $domain, bool $enabled): bool
    {
        return $this->domains->setEnabled($domain, $enabled);
    }

    public function corsOriginsFor(string $host): array
    {
        $record = $this->domains->findByDomain($host);
        if ($record && isset($record['cors_origins']) && is_array($record['cors_origins'])) {
            return $record['cors_origins'];
        }

        return [];
    }

    public function storeNameFor(string $host): string
    {
        try {
            $record = $this->domains->findByDomain($host);
            if ($record && isset($record['store_name']) && $record['store_name'] !== '') {
                return (string) $record['store_name'];
            }
        } catch (\Throwable $e) {
            // Table not migrated yet — fall back gracefully.
        }

        return 'Cửa hàng';
    }
}
