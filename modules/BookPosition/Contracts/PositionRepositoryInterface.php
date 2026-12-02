<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Contracts;

/**
 * Ô trên kệ (bp_positions) — vị trí đặt sách, mỗi ô gắn nhãn mã code.
 */
interface PositionRepositoryInterface
{
    /**
     * @param array{code?: string, shelf?: string, warehouse?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $businessId, string $code): ?array;

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array;

    /**
     * Upsert theo code. Bắt buộc: code.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $code): bool;
}
