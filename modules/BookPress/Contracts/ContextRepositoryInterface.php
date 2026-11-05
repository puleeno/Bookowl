<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

interface ContextRepositoryInterface
{
    public function findByKey(string $businessId, string $subsiteId, string $pageType): ?array;

    public function findByContextType(string $businessId, string $subsiteId, string $contextType): ?array;

    /**
     * @return array<string, mixed>
     */
    public function save(string $businessId, string $storeId, string $subsiteId, string $pageType, string $contextType, array $data): array;

    public function delete(string $businessId, string $subsiteId, string $pageType): bool;
}
