<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

/**
 * Business rules for one normalized Nhanh.vn product.
 *
 * Returns Vietnamese messages keyed by field; an empty result means the
 * product may be published. Non-empty result → the import still inserts the
 * row but locks it (is_active=false, status='locked') until ai_audit or
 * manual_audit clears validation_errors.
 */
final class CatalogValidator
{
    /**
     * @param array<string, mixed> $normalized output of CatalogNormalizer
     *
     * @return array<string, list<string>> field => messages ([] = valid)
     */
    public function validate(array $normalized): array
    {
        $errors = [];

        if ((string) ($normalized['name'] ?? '') === '') {
            $errors['name'][] = 'Tên sản phẩm không được để trống.';
        }

        $price = $normalized['price'] ?? null;
        if ($price === null) {
            $errors['price'][] = 'Giá bán lẻ không hợp lệ (thiếu hoặc không phải số).';
        } elseif ((int) $price < 0) {
            $errors['price'][] = 'Giá bán lẻ không được là số âm.';
        }

        $salePrice = $normalized['sale_price'] ?? null;
        if ($salePrice !== null) {
            if ((int) $salePrice < 0) {
                $errors['sale_price'][] = 'Giá khuyến mãi không được là số âm.';
            } elseif ((int) $salePrice === 0) {
                // 0 is treated as "no promotion" by normalizers/imports.
            } elseif ($price !== null && (int) $price > 0 && (int) $salePrice > (int) $price) {
                $errors['sale_price'][] = 'Giá khuyến mãi không được lớn hơn giá bán lẻ.';
            }
        }

        $stock = $normalized['stock'] ?? 0;
        if (is_numeric($stock) && (int) $stock < 0) {
            $errors['stock'][] = 'Tồn kho không được là số âm.';
        }

        return $errors;
    }
}
