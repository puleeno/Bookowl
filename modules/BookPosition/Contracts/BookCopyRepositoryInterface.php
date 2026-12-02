<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Contracts;

/**
 * Quyển sách / lô sách (bp_book_copies). Mỗi quyển tham chiếu title_id;
 * vị trí đặt được kế thừa từ đầu sách (cùng đầu sách = cùng ô).
 */
interface BookCopyRepositoryInterface
{
    /**
     * @param array{title_id?: string, copy_code?: string, condition?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $id): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function findByCopyCode(string $businessId, string $copyCode): ?array;

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array;

    /**
     * Tất cả quyển sách của một đầu sách (kèm vị trí của đầu sách).
     *
     * @return list<array<string, mixed>>
     */
    public function copiesByTitle(string $businessId, string $titleId): array;

    /**
     * Tất cả quyển sách đang đặt tại một ô kệ (qua title.position_code).
     *
     * @return list<array<string, mixed>>
     */
    public function copiesByPosition(string $businessId, string $positionCode): array;

    /**
     * Lưu quyển sách. Nếu body có title_id → dùng trực tiếp.
     * Nếu body có title/author/publisher/publication_year → tìm/tạo đầu sách,
     * quyển sẽ được đặt ở cùng ô của đầu sách đó.
     * Bắt buộc: business_id được truyền riêng, copy_code là bắt buộc trong data.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $id): bool;
}
