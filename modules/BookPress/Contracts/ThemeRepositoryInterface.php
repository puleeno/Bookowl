<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

interface ThemeRepositoryInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listAvailable(): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $themeId): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByStore(string $businessId, string $storeId): ?array;

    /**
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $themeId): bool;

    public function setDefault(string $businessId, string $storeId, string $themeId): bool;
}
