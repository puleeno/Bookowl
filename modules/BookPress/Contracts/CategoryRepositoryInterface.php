<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

/**
 * BookPress free-form categories for a sub-site. A store owner may create
 * as many categories as they want; each can optionally link to a system
 * category later via the nullable system_category_id column.
 */
interface CategoryRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $categoryId): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $businessId, string $subsiteId, string $slug): ?array;

    /**
     * @param array<string, mixed> $filters keyword, parent_id, is_active, system_category_id
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function tree(string $businessId, string $subsiteId): array;

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $categoryId): bool;
}
