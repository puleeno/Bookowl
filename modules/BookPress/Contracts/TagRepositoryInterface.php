<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

/**
 * BookPress free-form tags for a sub-site, optionally linked to a system tag
 * via the nullable system_tag_id column.
 */
interface TagRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $tagId): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $businessId, string $subsiteId, string $slug): ?array;

    /**
     * @param array<string, mixed> $filters keyword
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $tagId): bool;
}
