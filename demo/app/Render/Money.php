<?php

declare(strict_types=1);

namespace Bookowl\Demo\Render;

/** Tiền tệ VND — integer, không float (specs/architecture.md §6 quy tắc 3) */
final class Money
{
    public const CURRENCY = 'VND';

    public static function format(int|float|string|null $amount): string
    {
        $value = (int) round((float) ($amount ?? 0));

        return number_format($value, 0, ',', '.') . '₫';
    }

    /** Rút gọn cho badge / giá nhỏ: 1.250.000₫ */
    public static function compact(int $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return rtrim(rtrim(number_format($amount / 1_000_000_000, 1, ',', '.'), '0'), ',') . ' tỷ';
        }

        if ($amount >= 1_000_000) {
            return rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',') . ' tr';
        }

        if ($amount >= 1_000) {
            return rtrim(rtrim(number_format($amount / 1_000, 0, ',', '.'), '0'), ',') . 'k';
        }

        return (string) $amount;
    }

    /** Bù chênh lệch giá so với giá niêm yết */
    public static function discountPercent(int $price, int $originalPrice): int
    {
        if ($originalPrice <= 0 || $price >= $originalPrice) {
            return 0;
        }

        return (int) round((1 - $price / $originalPrice) * 100);
    }

    public static function shippingFee(int $subtotal): int
    {
        return $subtotal >= 300_000 ? 0 : 25_000;
    }
}
