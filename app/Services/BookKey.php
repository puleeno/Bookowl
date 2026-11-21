<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Shared book-identity rules used by BOTH the bookshelf read model and the
 * book-token daemon, so title keys and "successful purchase" statuses can
 * never drift apart (a mismatch would mint tokens the shelf can't see).
 */
final class BookKey
{
    /**
     * Order statuses that count as a successful purchase — the book enters
     * the shelf and becomes eligible for token minting at these stages
     * (confirmed → delivered; draft/pending/cancelled/returned/refunded do not).
     */
    public const SUCCESS_STATUSES = ['confirmed', 'processing', 'shipped', 'delivered'];

    /** Whether an order status means "mua thành công". */
    public static function isSuccessful(string $status): bool
    {
        return in_array(strtolower(trim($status)), self::SUCCESS_STATUSES, true);
    }

    /**
     * Stable shelf key for a title: lowercase, letters/numbers kept
     * (including Vietnamese diacritics), everything else collapsed to "-".
     */
    public static function of(string $title): string
    {
        $key = mb_strtolower(trim($title));
        $key = (string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $key);

        return trim($key, '-');
    }

    /**
     * Decode a bow_orders.items JSON blob into displayable lines.
     *
     * @return list<array{name: string, price: int, cover: string}>
     */
    public static function decodeItems(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $name = (string) ($entry['name'] ?? $entry['title'] ?? $entry['product_name'] ?? '');
            if ($name === '') {
                continue;
            }

            $items[] = [
                'name' => $name,
                'price' => (int) ($entry['price'] ?? $entry['unit_price'] ?? 0),
                'cover' => (string) ($entry['cover'] ?? $entry['image'] ?? ''),
            ];
        }

        return $items;
    }
}
