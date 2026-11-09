<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

/**
 * Turns one raw Nhanh.vn product item into the canonical catalog shape the
 * validator and the repository consume. Normalization only shapes and
 * coerces — it never silently fixes invalid business values (negative price
 * stays negative so CatalogValidator can flag it).
 */
final class CatalogNormalizer
{
    /** Local category external-id namespace for Nhanh product categories. */
    public const CATEGORY_PREFIX = 'nhanh:';

    /** Local category external-id namespace for Nhanh internal categories. */
    public const INTERNAL_CATEGORY_PREFIX = 'nhanh_int:';

    private const MAX_IMAGES = 10;
    private const MAX_DESCRIPTION = 60000;
    private const MAX_SKU = 100;

    /**
     * @param array<string, mixed> $item raw Nhanh.vn product payload
     *
     * @return array{
     *     external_ref: string,
     *     name: string,
     *     sku: string,
     *     description: string,
     *     price: int|null,       // null = missing/unparseable (validator errors)
     *     sale_price: int|null,  // null = no promotion
     *     stock: int,
     *     active: bool,
     *     image: string,
     *     images: list<string>,
     *     category_refs: list<string>, // namespaced local category ids
     * }
     */
    public function normalize(array $item): array
    {
        $prices = is_array($item['prices'] ?? null) ? $item['prices'] : [];
        $inventory = is_array($item['inventory'] ?? null) ? $item['inventory'] : [];

        $images = $this->images($item);

        return [
            'external_ref' => (string) ($item['id'] ?? ''),
            'name' => $this->text((string) ($item['name'] ?? '')),
            'sku' => $this->text((string) ($item['code'] ?? ''), self::MAX_SKU),
            'description' => $this->text((string) ($item['description'] ?? ''), self::MAX_DESCRIPTION),
            'price' => $this->amount($prices['retail'] ?? null),
            'sale_price' => isset($prices['sale']) ? $this->amount($prices['sale']) : null,
            'stock' => $this->amount($inventory['remain'] ?? $inventory['available'] ?? 0) ?? 0,
            'active' => $this->active($item),
            'image' => $images[0] ?? '',
            'images' => $images,
            'category_refs' => $this->categoryRefs($item),
        ];
    }

    /**
     * Trim + collapse internal whitespace, drop control characters.
     */
    private function text(string $value, int $maxLength = 500): string
    {
        $value = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_substr(trim($value), 0, $maxLength);
    }

    /**
     * Numeric → int (rounded). Missing/garbage → null so the validator can
     * report it; negatives pass through untouched (a bug to flag, not hide).
     */
    private function amount(mixed $value): ?int
    {
        if ($value === null || $value === '' || is_array($value)) {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }

        return (int) round((float) $value);
    }

    /**
     * Nhanh status: 1 = Active, 2 = Inactive. An explicit boolean `active`
     * (some feeds expose it) wins when present.
     */
    private function active(array $item): bool
    {
        if (isset($item['active']) && is_bool($item['active'])) {
            return $item['active'];
        }

        if (isset($item['status']) && is_numeric($item['status'])) {
            return (int) $item['status'] === 1;
        }

        return true;
    }

    /**
     * Primary image first (`image`, then the spec `avatar`), then extras
     * (`others` / flat `images[]`). Non-URL values and duplicates are
     * dropped; capped at 10.
     *
     * @return list<string>
     */
    private function images(array $item): array
    {
        $candidates = [];

        if (!empty($item['image']) && is_string($item['image'])) {
            $candidates[] = $item['image'];
        }

        $images = $item['images'] ?? null;
        if (is_array($images)) {
            if (!array_is_list($images)) {
                // Spec shape: {avatar, others}.
                $candidates[] = (string) ($images['avatar'] ?? '');
                $others = $images['others'] ?? null;
                if (is_array($others)) {
                    foreach ($others as $other) {
                        $candidates[] = (string) $other;
                    }
                }
            } else {
                foreach ($images as $image) {
                    $candidates[] = (string) $image;
                }
            }
        }

        $unique = [];
        foreach ($candidates as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '' || !$this->looksLikeUrl($candidate)) {
                continue;
            }
            $unique[$candidate] = true;
            if (count($unique) >= self::MAX_IMAGES) {
                break;
            }
        }

        return array_keys($unique);
    }

    private function looksLikeUrl(string $value): bool
    {
        return str_starts_with($value, 'http://')
            || str_starts_with($value, 'https://')
            || str_starts_with($value, '//')
            || str_starts_with($value, '/');
    }

    /**
     * Product categoryId/internalCategoryId → namespaced local category ids.
     *
     * @return list<string>
     */
    private function categoryRefs(array $item): array
    {
        $refs = [];

        $categoryId = (int) ($item['categoryId'] ?? 0);
        if ($categoryId > 0) {
            $refs[] = self::CATEGORY_PREFIX . $categoryId;
        }

        $internalId = (int) ($item['internalCategoryId'] ?? 0);
        if ($internalId > 0) {
            $refs[] = self::INTERNAL_CATEGORY_PREFIX . $internalId;
        }

        return $refs;
    }
}
