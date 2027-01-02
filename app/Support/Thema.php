<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Thema subject helpers.
 *
 * The catalog backfill stores Thema codes in bow_product_masters.subject_codes
 * (JSON array). This class maps those codes to Vietnamese display labels and
 * URL slugs so the "Thể loại phổ biến" sidebar can link to /the-loai/{slug}.
 * The full Thema catalog (level 1-2) lives in resources/thema.csv and
 * bow_thema_categories.
 */
final class Thema
{
    /** Vietnamese labels for the Thema roots and the subject codes the backfill produces. */
    private const LABELS = [
        // 20 Thema root subjects
        'A' => 'Mỹ thuật',
        'C' => 'Ngôn ngữ',
        'D' => 'Tiểu sử & Văn học',
        'F' => 'Văn học',
        'G' => 'Tham khảo',
        'J' => 'Xã hội',
        'K' => 'Kinh doanh',
        'L' => 'Luật',
        'M' => 'Y học',
        'N' => 'Lịch sử',
        'P' => 'Khoa học',
        'Q' => 'Triết học & Tôn giáo',
        'R' => 'Địa lý',
        'S' => 'Thể thao',
        'T' => 'Công nghệ',
        'U' => 'Tin học',
        'V' => 'Sức khỏe',
        'W' => 'Phong cách sống',
        'X' => 'Truyện tranh',
        'Y' => 'Thiếu nhi',
        // Specific Thema subjects used for storefront categories
        'PB' => 'Toán học',
        'JN' => 'Giáo dục',
        'DS' => 'Ngữ văn',
        'JM' => 'Tâm lý',
        'QD' => 'Triết học',
        'WT' => 'Du lịch',
        'VS' => 'Kỹ năng',
        'VF' => 'Gia đình',
        'CJ' => 'Ngoại ngữ',
    ];

    /** @return array<string, string> code => Vietnamese label */
    public static function labels(): array
    {
        return self::LABELS;
    }

    public static function label(string $code): string
    {
        return self::LABELS[$code] ?? $code;
    }

    public static function slug(string $code): string
    {
        return Slug::make(self::label($code));
    }

    /**
     * Resolve a URL slug (or raw code) back to a Thema code, or null.
     */
    public static function findCode(string $slugOrCode): ?string
    {
        $needle = mb_strtolower(trim($slugOrCode));
        if ($needle === '') {
            return null;
        }

        foreach (self::LABELS as $code => $label) {
            if (Slug::make($label) === $needle || mb_strtolower($code) === $needle) {
                return $code;
            }
        }

        return null;
    }
}
