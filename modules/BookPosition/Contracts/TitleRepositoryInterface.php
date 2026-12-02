<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Contracts;

/**
 * Đầu sách (bp_titles): nhóm theo tên sách + tác giả + nhà xuất bản + năm
 * xuất bản = 1 đầu sách. Mỗi đầu sách gán 1 position_code (ô kệ).
 */
interface TitleRepositoryInterface
{
    /**
     * @param array{title?: string, author?: string, publisher?: string, position_code?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $id): ?array;

    /**
     * Tìm đầu sách theo khóa nghiệp vụ (tên + tác giả + NXB + năm xuất bản).
     * Trả về null nếu chưa có.
     *
     * @return array<string, mixed>|null
     */
    public function findByKey(string $businessId, string $title, string $author, string $publisher, ?int $publicationYear): ?array;

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array;

    /**
     * Lấy tất cả đầu sách đang được gán vào một ô kệ (position_code).
     *
     * @return list<array<string, mixed>>
     */
    public function findByPosition(string $businessId, string $positionCode): array;

    /**
     * Tìm đầu sách theo product_external_id (bow_products).
     *
     * @return array<string, mixed>|null
     */
    public function findByProduct(string $businessId, string $productExternalId): ?array;

    /**
     * Upsert theo (title, author, publisher, publication_year).
     * Bắt buộc: title, author, publisher. position_code nullable.
     * Nếu có product_external_id → liên kết với bow_products (BookPress).
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $id): bool;
}
