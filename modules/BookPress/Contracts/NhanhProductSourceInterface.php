<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

/**
 * Source of Nhanh.vn catalog data (products + categories). BookPress depends
 * on this interface (not the final Ecommerce\NhanhClient class) so the
 * import can be unit-tested offline.
 *
 * Every method returns the Nhanh envelope:
 *
 * @return array{
 *   code?: int,
 *   data?: array{items?: list<array<string, mixed>>, paginator?: array<string, mixed>}|array<string, mixed>,
 *   paginator?: array<string, mixed>,
 *   message?: string|array<string, mixed>
 * }
 */
interface NhanhProductSourceInterface
{
    /** POST /v3.0/product/list */
    public function fetchProducts(array $query): array;

    /** POST /v3.0/product/category — product categories tree. */
    public function fetchProductCategories(array $query): array;

    /** POST /v3.0/product/internalcategory — internal categories tree. */
    public function fetchInternalCategories(array $query): array;
}
