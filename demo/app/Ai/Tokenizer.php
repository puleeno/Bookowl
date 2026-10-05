<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

/**
 * Tokenizer (architecture.md §4.3) — tách từ không dấu, giữ dạng có dấu,
 * sinh khoá so khớp để "khoa" khớp "khóa".
 */
final class Tokenizer
{
    /** @var list<string> */
    // Giữ 'cho' và 'ban' vì chúng là từ khoá intent đặt hàng — bỏ chúng sẽ làm
    // IntentClassifier không bao giờ chấm được rule place_order.
    private const STOPWORDS = [
        'cua', 'va', 'co', 'la', 'de', 'duoc', 'khong', 'mot', 'nhung', 'voi',
        'theo', 'trong', 'ngoai', 'ra', 'toi', 'minh', 'anh', 'chi', 'a', 'ay',
        'nhe', 'vay', 'thi',
    ];

    /** @return list<string> dạng không dấu */
    public static function tokens(string $text): array
    {
        $folded = TextNormalizer::fold($text);

        if ($folded === '') {
            return [];
        }

        $raw = explode(' ', $folded);

        return array_values(array_filter(
            array_map(static fn (string $t): string => trim($t, " \t\n\r\0\x0B.,!?:;"), $raw),
            static fn (string $t): bool => $t !== '' && !in_array($t, self::STOPWORDS, true)
        ));
    }

    /** N-gram ký tự — dùng cho fuzzy match tên sách gõ thiếu dấu */
    public static function trigrams(string $text): array
    {
        $folded = TextNormalizer::fold($text);
        $padded = '  ' . $folded . ' ';
        $grams = [];

        for ($i = 0, $len = mb_strlen($padded) - 2; $i < $len; $i++) {
            $grams[] = mb_substr($padded, $i, 3);
        }

        return array_values(array_unique($grams));
    }

    /**
     * Cosine similarity trên hai tập token (Recommender).
     *
     * Chuẩn hoá về chuỗi trước khi đếm: vector lưu trong DB là JSON, giá trị rác
     * (null, mảng) sẽ làm array_count_values() cảnh báo và cho tương tác sai.
     *
     * @param array<int|string,mixed> $a
     * @param array<int|string,mixed> $b
     */
    public static function cosine(array $a, array $b): float
    {
        $setA = self::termCounts($a);
        $setB = self::termCounts($b);

        if ($setA === [] || $setB === []) {
            return 0.0;
        }

        $intersection = array_intersect_key($setA, $setB);
        $dot = 0.0;

        foreach ($intersection as $term => $count) {
            $dot += $count * $setB[$term];
        }

        $normA = 0.0;
        $normB = 0.0;

        foreach ($setA as $count) {
            $normA += $count * $count;
        }

        foreach ($setB as $count) {
            $normB += $count * $count;
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * Đếm tần suất từ, bỏ mọi giá trị không phải chuỗi/số.
     *
     * @param array<int|string,mixed> $terms
     * @return array<string,int>
     */
    private static function termCounts(array $terms): array
    {
        $counts = [];

        foreach ($terms as $term) {
            if (is_string($term) || is_int($term)) {
                $term = trim((string) $term);

                if ($term === '') {
                    continue;
                }

                $counts[$term] = ($counts[$term] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /** Cosine trên trigram — bền với lỗi gõ và khác dấu */
    public static function trigramSimilarity(string $a, string $b): float
    {
        return self::cosine(self::trigrams($a), self::trigrams($b));
    }
}
