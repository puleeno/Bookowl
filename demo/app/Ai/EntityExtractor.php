<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

/**
 * EntityExtractor (architecture.md §4.3) — nhóm các trích xuất thực thể.
 * Mỗi hàm trả về ['value' => ..., 'confidence' => float] để OrderDrafter
 * biết trường nào dưới ngưỡng thì cần người xem lại.
 */
final class EntityExtractor
{
    /** @return array{value:int,confidence:float} */
    public static function quantity(string $text): array
    {
        // "2 cuốn", "3 quyển", "số lượng 1", "tặng thêm 1", "cả bộ" → 1
        if (preg_match('/(?:sl|số lượng)\s*:?\s*(\d{1,3})/u', $text, $m) === 1) {
            return ['value' => max(1, (int) $m[1]), 'confidence' => 0.95];
        }

        if (preg_match('/(\d{1,3})\s*(?:cuốn|quyển|bộ|sách|quyen|cuon)\b/u', $text, $m) === 1) {
            return ['value' => max(1, (int) $m[1]), 'confidence' => 0.9];
        }

        if (preg_match('/(?:tặng thêm|thêm)\s*(\d{1,3})/u', $text, $m) === 1) {
            return ['value' => (int) $m[1], 'confidence' => 0.7];
        }

        foreach (['cả bộ', 'ca bo', 'nguyên bộ', 'một cuốn', 'mot cuon'] as $phrase) {
            if (str_contains(TextNormalizer::fold($text), $phrase)) {
                return ['value' => 1, 'confidence' => 0.6];
            }
        }

        // Số chữ: "hai cuốn", "ba quyển"
        if (preg_match('/([a-z]+)\s*(?:cuốn|quyển|bộ|sách)\b/u', $text, $m) === 1) {
            $number = TextNormalizer::toNumber($m[1]);

            if ($number !== null) {
                return ['value' => max(1, $number), 'confidence' => 0.8];
            }
        }

        // Chỉ có "mua" mà không có số → mặc định 1
        if (preg_match('/\b(mua|đặt|dat|order|cho mình)\b/u', $text) === 1) {
            return ['value' => 1, 'confidence' => 0.35];
        }

        return ['value' => 1, 'confidence' => 0.0];
    }

    /** @return array{value:string,confidence:float} */
    public static function phone(string $text): array
    {
        // 0xxxxxxxxx / 0xxx xxx xxx / +84xxxx
        if (preg_match('/(?:\+84|84)[\s.\-]?(\d{8,10})/u', $text, $m) === 1) {
            $phone = '0' . preg_replace('/\D+/', '', $m[1]);

            return ['value' => $phone, 'confidence' => 0.9];
        }

        if (preg_match('/\b(0\d{2,3})[\s.\-]?(\d{3})[\s.\-]?(\d{3,4})\b/u', $text, $m) === 1) {
            $phone = $m[1] . $m[2] . $m[3];

            return ['value' => $phone, 'confidence' => 0.95];
        }

        if (preg_match('/\b(0\d{9})\b/u', $text, $m) === 1) {
            return ['value' => $m[1], 'confidence' => 0.95];
        }

        return ['value' => '', 'confidence' => 0.0];
    }

    /** @return array{value:string,confidence:float} */
    public static function email(string $text): array
    {
        if (preg_match('/([a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,})/iu', $text, $m) === 1) {
            return ['value' => strtolower($m[1]), 'confidence' => 0.98];
        }

        return ['value' => '', 'confidence' => 0.0];
    }

    /**
     * Địa chỉ — dùng từ khoá mốc: số nhà, đường, phường/xã, quận/huyện, tỉnh/thành.
     *
     * @return array{value:string,confidence:float}
     */
    public static function address(string $text): array
    {
        // Mốc địa chỉ — so theo ranh giới từ trên chuỗi đã fold.
        // Cố ý không dùng "tinh": "vệ tinh", "tinh thần", "tinh ý" làm false positive
        // nhiều hơn giá trị nhận được. Cùng lý do bỏ "xa" và "pho" đứng riêng.
        $markers = [
            'so nha', 'duong', 'ngo', 'hem', 'phuong', 'duong pho',
            'quan', 'huyen', 'thi xa', 'street', 'mat',
        ];

        // Viết tắt đứng riêng — so trên token, vì fold() đã bỏ dấu chấm
        $abbreviations = ['p', 'q', 'st', 'td'];

        $sentences = TextNormalizer::sentences($text);
        $found = [];

        foreach ($sentences as $sentence) {
            $folded = TextNormalizer::fold($sentence);
            $hits = 0;

            foreach ($markers as $marker) {
                if (self::hasWord($folded, $marker)) {
                    $hits++;
                }
            }

            foreach (explode(' ', $folded) as $token) {
                if (in_array($token, $abbreviations, true)) {
                    $hits++;
                }
            }

            if ($hits > 0) {
                $text = self::trimToAddress($sentence);

                // "số 22", "ngõ 42" — mốc địa chỉ đi kèm số nhà là bằng chứng mạnh
                $foldedText = $text === '' ? '' : TextNormalizer::fold($text);

                if ($foldedText !== ''
                    && preg_match('/\b(?:so nha|so|ngo|hem|duong|pho)\s*\d/u', $foldedText) === 1) {
                    $hits++;
                }

                $found[] = ['text' => $text, 'hits' => $hits];
            }
        }

        if ($found === []) {
            return ['value' => '', 'confidence' => 0.0];
        }

        // Câu có nhiều từ khoá mốc nhất là địa chỉ chính
        usort(
            $found,
            static fn (array $a, array $b): int => $b['hits'] <=> $a['hits'] ?: strcmp($a['text'], $b['text'])
        );
        $best = $found[0];
        $value = $best['text'];

        // Nối thêm câu có mốc phụ nếu cân chính quá ngắn
        if (mb_strlen($value) < 12 && count($found) > 1) {
            $value .= ', ' . $found[1]['text'];
        }

        // Loại bỏ số điện thoại lọt vào
        $value = (string) preg_replace('/\b(?:0|\+84)\d{9}\b/u', '', $value);
        $value = trim((string) preg_replace('/\s{2,}/u', ' ', $value));

        $confidence = $best['hits'] >= 3 ? 0.92 : ($best['hits'] === 2 ? 0.8 : 0.6);

        return ['value' => $value, 'confidence' => $confidence];
    }

    /** Từ/cụm từ có nằm trong chuỗi đã fold không, theo ranh giới từ */
private static function hasWord(string $folded, string $needle): bool
    {
        $needle = trim($needle);

        if ($needle === '') {
            return false;
        }

        return preg_match('/(?<![\p{L}\p{N}])' . preg_quote($needle, '/') . '(?![\p{L}\p{N}])/u', $folded) === 1;
    }

    /** Hạ chữ thường, giữ dấu — cho các mẫu kiểm tra số nhà trong địa chỉ */
    private static function foldKeepDiacritics(string $text): string
    {
        return mb_strtolower(trim($text), 'UTF-8');
    }

    /**
     * Cắt phần đầu câu chỉ chứa tên/điện thoại, chỉ giữ từ mốc địa chỉ trở đi.
     * "Tên là Lê Hoàng, sdt 090..., địa chỉ số 22 ngõ 42 Trần Duy Hưng"
     * → "địa chỉ số 22 ngõ 42 Trần Duy Hưng"
     */
    private static function trimToAddress(string $sentence): string
    {
        $sentence = trim((string) preg_replace('/^[\s,.\-–—]+|[\s,.\-–—]+$/u', '', $sentence));

        // Giữ nguyên nếu câu bắt đầu ngay bằng mốc địa chỉ
        $cut = preg_match(
            '/\b(?:địa chỉ|dia chi|dc|address|số nhà|so nha|ngõ|hem|đường|duong|phố)\b/iu',
            $sentence,
            $m,
            PREG_OFFSET_CAPTURE
        );

        if ($cut === 1) {
            [, $offset] = $m[0];
            $sentence = substr($sentence, $offset);
        }

        $sentence = trim((string) preg_replace('/^[\s,.\-–—:]+/u', '', $sentence));

        // Cắt đuôi khi khách gộp nhiều trường trong một câu:
        // "… Hà Nội, tên Lê Hoàng, sdt …" → phần trước dấu phẩy sau mốc địa chỉ
        $tail = preg_match(
            '/[,;]\s*(?:tên|ten|người nhận|nguoi nhan|sdt|số điện thoại|so dien thoai|email|mail)\b/iu',
            $sentence,
            $m,
            PREG_OFFSET_CAPTURE
        );

        if ($tail === 1) {
            [, $offset] = $m[0];
            $sentence = rtrim(substr($sentence, 0, $offset));
        }

        // Cắt bỏ phần đuôi không thuộc địa chỉ: "… nhé", "… gửi shop"
        $sentence = trim((string) preg_replace(
            '/\s+(?:nhé|ạ|ạ nhé|nhé ạ|please)\s*[.!?]*\s*$.*$/iu',
            '',
            $sentence
        ));

        return trim($sentence);
    }

    /**
     * Tên người nhận — sau "tên là", "tôi tên", "anh/chị …".
     * Loại trừ số điện thoại.
     *
     * @return array{value:string,confidence:float}
     */
    public static function recipientName(string $text): array
    {
        $patterns = [
            '/(?:tên là|tên la|người nhận là|nguoi nhan la)\s*:?\s*([a-zà-ỹ\s]{2,40})/iu',
            '/(?:tôi tên|toi ten|ta tên|mình tên)\s*(?:là|la)?\s*:?\s*([a-zà-ỹ\s]{2,40})/iu',
            '/(?:gửi|giao|nhắn)(?: cho| tới| toi)?\s+(?:anh|chị|anh chị)\s+([a-zà-ỹ\s]{2,30})/iu',
            '/^(?:tôi tên|ta tên)\s+([a-zà-ỹ\s]{2,30})$/iu',
            // "…, tên Lê Hoàng" / "người nhận: Lê Hoàng" — không có "là" vẫn phải bắt
            '/(?:^|[,;\-–]\s*)(?:tên|ten|người nhận|nguoi nhan|nhn)\s*[:\-–]?\s*([a-zà-ỹ]{2,20}(?:\s+[a-zà-ỹ]{2,20}){0,3})/iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m) !== 1) {
                continue;
            }

            $name = trim($m[1]);

            // Cắt tại từ khoá tiếp theo nếu có
            $name = (string) preg_split('/\s+(?:số|so|điện|dien|địa|dia|điện thoại|gửi|guởi)\b/u', $name)[0];
            $name = trim($name, " \t,.-");

            if (mb_strlen($name) < 2 || preg_match('/\d/u', $name) === 1) {
                continue;
            }

            return ['value' => self::titleCase($name), 'confidence' => 0.88];
        }

        return ['value' => '', 'confidence' => 0.0];
    }

    public static function titleCase(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];

        return implode(' ', array_map(
            static fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)) . mb_substr($p, 1),
            array_filter($parts, static fn (string $p): bool => $p !== '')
        ));
    }
}
