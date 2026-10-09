<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

interface DomainRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $domainId): ?array;

    /**
     * @return list<array<string, mixed>>
     */
    public function findBySubsiteId(string $businessId, string $subsiteId): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByDomain(string $businessId, string $domain): ?array;

    /**
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $domainId): bool;

    public function activate(string $businessId, string $domainId): bool;

    public function deactivate(string $businessId, string $domainId): bool;
}
