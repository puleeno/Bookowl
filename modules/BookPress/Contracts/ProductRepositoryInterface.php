<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

/**
 * BookPress's own product catalog — independent from Ecommerce/BookCatalog.
 * Every method is scoped by (businessId, storeId, subsiteId) so a sub-site
 * only ever sees its own products.
 */
interface ProductRepositoryInterface
{
    /**
     * @param string $subsiteId when non-empty, the row must carry exactly this
     *                           subsite_id (fail-closed: rows with a NULL /
     *                           empty subsite_id never match). Storefront
     *                           detail lookups must always pass it; admin
     *                           screens may omit it for a business-wide scope.
     *
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $productId, string $subsiteId = ''): ?array;

    /**
     * Look up an imported Nhanh.vn product by its external reference.
     *
     * @return array<string, mixed>|null
     */
    public function findByExternalRef(string $businessId, string $subsiteId, string $externalRef): ?array;

    /**
     * @param array<string, mixed> $filters keyword, category_id, tag_id, source, is_active
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;

    /**
     * Products of stores owned by $ownerId — the account-scoped audit queue
     * (no business/site context needed; ownership comes from stores.owner_id).
     *
     * Filters: state (locked|pending|all), id, subsite_id, keyword, sort.
     *
     * @param array<string, mixed> $filters
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function searchForOwner(string $ownerId, array $filters, int $offset, int $size): array;

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array;

    public function delete(string $businessId, string $productId): bool;

    /**
     * Replace a product's category links (list of category external ids).
     *
     * @param list<string> $categoryIds
     */
    public function syncCategories(string $businessId, string $productId, array $categoryIds): void;

    /**
     * Replace a product's tag links (list of tag external ids).
     *
     * @param list<string> $tagIds
     */
    public function syncTags(string $businessId, string $productId, array $tagIds): void;

    /**
     * @return list<array<string, mixed>>
     */
    public function categoriesOf(string $businessId, string $productId): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function tagsOf(string $businessId, string $productId): array;
}
