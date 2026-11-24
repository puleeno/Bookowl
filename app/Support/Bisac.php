<?php

declare(strict_types=1);

namespace App\Support;

/**
 * BISAC subject helpers.
 *
 * The catalog backfill stores BISAC codes in bow_product_masters.subject_codes
 * (JSON array). This class maps those codes to Vietnamese display labels and
 * URL slugs so the "Thể loại phổ biến" sidebar can link to /the-loai/{slug}.
 */
final class Bisac
{
    /** Vietnamese labels for the BISAC codes the catalog backfill produces. */
    private const LABELS = [
        'MAT000000' => 'Toán học',
        'EDU000000' => 'Giáo dục',
        'LAN000000' => 'Ngữ văn',
        'LIT000000' => 'Văn học',
        'SCI000000' => 'Khoa học',
        'HIS000000' => 'Lịch sử',
        'NAT000000' => 'Địa lý',
        'COM000000' => 'Tin học',
        'BUS000000' => 'Kinh doanh',
        'SOC000000' => 'Xã hội',
        'PSY000000' => 'Tâm lý',
        'PHI000000' => 'Triết học',
        'JUV000000' => 'Thiếu nhi',
        'ART000000' => 'Mỹ thuật',
        'TEC000000' => 'Công nghệ',
        'HEA000000' => 'Sức khỏe',
        'TRV000000' => 'Du lịch',
        'REF000000' => 'Tham khảo',
        'SEL000000' => 'Kỹ năng',
        'FAM000000' => 'Gia đình',
        'FOR000000' => 'Ngoại ngữ',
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
     * Resolve a URL slug (or raw code) back to a BISAC code, or null.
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