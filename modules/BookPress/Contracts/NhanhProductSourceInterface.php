<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Contracts;

/**
 * Source of Nhanh.vn products. BookPress depends on this interface (not the
 * final Ecommerce\NhanhClient class) so the import can be unit-tested offline.
 *
 * @return array{
 *   code: int,
 *   data: array{items?: list<array<string, mixed>>, paginator?: array<string, mixed>}|array<string, mixed>,
 *   message?: string|array<string, mixed>
 * }
 */
interface NhanhProductSourceInterface
{
    public function fetchProducts(array $query): array;
}
