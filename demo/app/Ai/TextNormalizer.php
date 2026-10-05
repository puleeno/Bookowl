<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

/**
 * TextNormalizer (architecture.md §4.3) — tất định hoàn toàn, không mạng.
 *
 *  - Unicode NFC
 *  - Viết tắt: ko→không, dc→được, sp→sản phẩm, bh→bookowl…
 *  - Số tiền: 2tr5→2500000, 300k→300000, 1,2tr→1200000, 50 nghìn→50000
 *  - Số lượng chữ: hai→2, ba→3…
 *  - Khoảng trắng thừa, ký tự lặp
 */
final class TextNormalizer
{
    /** @var array<string,string> */
    private const ABBREVIATIONS = [
        'ko' => 'không', 'k' => 'không', 'dc' => 'được', 'đc' => 'được',
        'sp' => 'sản phẩm', 'bh' => 'bookowl', 'bown' => 'bookowl',
        'sl' => 'số lượng', 'sd' => 'sử dụng', 'g' => 'gửi', 'nt' => 'nhắn tin',
        'sk' => 'sách', 'st' => 'sách', 'tt' => 'thông tin', 'dch' => 'địa chỉ',
        'ntn' => 'người nhận', 'sdt' => 'số điện thoại', 'ck' => 'chuyển khoản',
        'bn' => 'bạn', 'mk' => 'mình', 'ko bt' => 'không biết',
    ];

    /** @var array<string,int> */
    private const WORD_NUMBERS = [
        'một' => 1, 'hai' => 2, 'ba' => 3, 'bốn' => 4, 'năm' => 5,
        'sáu' => 6, 'bảy' => 7, 'tám' => 8, 'chín' => 9, 'mười' => 10,
        'mười một' => 11, 'mười hai' => 12, 'linh' => 0,
    ];

    /** Số tiếng Việt dưới 100, đủ dùng cho "hai cuốn", "ba cuốn" */
    public static function toNumber(string $word): ?int
    {
        $word = mb_strtolower(trim($word));

        if (isset(self::WORD_NUMBERS[$word])) {
            return self::WORD_NUMBERS[$word];
        }

        if (!str_contains($word, 'mười')) {
            return null;
        }

        [$tens, $units] = array_pad(explode('mười', $word, 2), 2, '');
        $tens = trim($tens);
        $units = trim($units);

        if ($tens === 'linh' || $tens === '') {
            $tens = 'mười';
        }

        $base = 10;

        if (str_starts_with($tens, 'hai')) {
            $base = 20;
        } elseif (str_starts_with($tens, 'ba')) {
            $base = 30;
        } elseif (str_starts_with($tens, 'bốn')) {
            $base = 40;
        } elseif (str_starts_with($tens, 'năm')) {
            $base = 50;
        } elseif (str_starts_with($tens, 'sáu')) {
            $base = 60;
        } elseif (str_starts_with($tens, 'bảy')) {
            $base = 70;
        } elseif (str_starts_with($tens, 'tám')) {
            $base = 80;
        } elseif (str_starts_with($tens, 'chín')) {
            $base = 90;
        }

        if ($units === '') {
            return $base;
        }

        $unitValue = self::toNumber($units);

        return $unitValue === null ? null : $base + $unitValue;
    }

    /**
     * Chuẩn hoá tiền: "2tr5", "300k", "1,2 triệu", "50 nghìn", "1.500.000đ".
     *
     * Không bỏ dấu toàn bộ chuỗi ở đây: normalize() phải giữ dấu để các rule có dấu
     * ("cho mình", "đặt N cuốn") còn khớp được. Thay vào đó, mỗi mẫu chấp nhận cả
     * dạng có dấu lẫn không dấu.
     */
    public static function normalizeMoney(string $text): string
    {
        // 2tr5 / 2tr / 2t / 2 triệu → 2.500.000
        // "tr" và "t" phải là token độc lập, nếu không "42 Trần" sẽ thành "42 triệu".
        $text = (string) preg_replace_callback(
            '/(?<![\p{L}\d])(\d+(?:[.,]\d+)?)\s*(?:tr|t(?:ri[eệ]u|ieu)?)(?![\p{L}])\s*(\d+)?/iu',
            static function (array $m): string {
                $million = (float) str_replace(',', '.', $m[1]);
                $million += isset($m[2]) && $m[2] !== '' ? ((int) $m[2]) / 10 : 0;

                return (string) (int) round($million * 1_000_000);
            },
            $text
        );

        // 300k / 300 ng / 300 nghìn
        $text = (string) preg_replace_callback(
            '/(\d+(?:[.,]\d+)?)\s*(?:k|ng(?:h[iì]n|hin)?)\b/iu',
            static function (array $m): string {
                $base = (float) str_replace(',', '.', $m[1]);

                return (string) (int) round($base * 1000);
            },
            $text
        );

        // 1.500.000đ / 1500000 vnd — chỉ gom dấu chấm phân cách nghìn
        $text = (string) preg_replace_callback(
            '/(\d{1,3}(?:[.,]\d{3}){1,2})\s*(?:[đd]|vnd|vnđ)?/iu',
            static fn (array $m): string => str_replace('.', '', $m[1]),
            $text
        );

        return $text;
    }

    /** Chuẩn hoá chuỗi cho so khớp: không dấu, thường, gộp khoảng trắng */
    public static function fold(string $text): string
    {
        $text = self::stripAccents($text);
        $text = mb_strtolower($text, 'UTF-8');
        $text = (string) preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Bảng thay thế khi không có ext-intl. ext-normalizer tách dấu thành
     * \p{Mn}; nếu không có, ta dịch thẳng từ ký tự dựng sẵn về ASCII tương đương.
     *
     * @var array<string,string>
     */
    private const FOLD_MAP = [
        'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
        'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
        'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
        'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        'đ' => 'd', 'Đ' => 'D',
        'ă' => 'a', 'â' => 'a', 'ê' => 'e', 'ô' => 'o', 'ơ' => 'o', 'ư' => 'u',
    ];

    public static function stripAccents(string $text): string
    {
        if (class_exists('\Normalizer')) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_D);
            $text = $normalized === false ? $text : $normalized;

            return (string) preg_replace('/\p{Mn}/u', '', $text);
        }

        return strtr($text, self::FOLD_MAP);
    }

    /**
     * Chuỗi đã chuẩn hoá đầy đủ — đầu vào chuẩn của mọi thành phần còn lại.
     */
    public static function normalize(string $text): string
    {
        if (class_exists('\Normalizer')) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_D);
            $text = $normalized === false ? $text : $normalized;
        }

        // Bỏ ký tự lặp: "đẹppp" → "đẹp"
        $text = (string) preg_replace('/(\p{L})\1{2,}/u', '$1$1', $text);

        $text = str_replace(
            ["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}"],
            ["'", "'", '"', '"'],
            $text
        );

        // Số tiền trước, để "2tr5" không bị tách thành "2 tr 5"
        $text = self::normalizeMoney($text);

        $lower = mb_strtolower($text, 'UTF-8');

        foreach (self::ABBREVIATIONS as $short => $full) {
            if (!str_contains($short, ' ')) {
                $lower = (string) preg_replace(
                    '/(?<![\p{L}])' . preg_quote($short, '/') . '(?![\p{L}])/iu',
                    $full,
                    $lower
                );
            }
        }

        $text = $lower;
        $text = (string) preg_replace('/[ \t]+/', ' ', $text);

        return trim($text);
    }

    /** Tách câu, bỏ dấu câu cuối */
    public static function sentences(string $text): array
    {
        $cleaned = (string) preg_replace('/\s+/u', ' ', trim($text));
        $parts = preg_split('/(?<=[.!?…])\s+/u', $cleaned) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $s): bool => $s !== ''));
    }
}
