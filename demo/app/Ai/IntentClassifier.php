<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Db;

/**
 * IntentClassifier (architecture.md §4.3) — chấm điểm rule, không có mô hình.
 *
 * Mỗi intent là tập rule {pattern, weight, negation?} trong bow_ai_rules.
 * Điểm = tổng trọng số rule khớp, chuẩn hoá theo tổng trọng số khả dụng.
 * Phủ định (không, chưa, đừng) làm giảm 60% trọng số của rule bị phủ định.
 */
final class IntentClassifier
{
    /** @var list<array{rule_key:string,intent:string,kind:string,pattern:string,weight:float,negation:?string}> */
    private array $rules = [];

    /** @var array<string,list<array{rule_key:string,weight:float}>> */
    private array $byIntent = [];

    public function __construct(private Db $db, ?string $mode = null)
    {
        $sql = 'SELECT rule_key, mode, kind, pattern, weight, notes FROM bow_ai_rules WHERE enabled = 1';
        $params = [];

        if ($mode !== null) {
            $sql .= ' AND (mode = :mode OR mode IS NULL)';
            $params['mode'] = $mode;
        }

        foreach ($this->db->all($sql, $params) as $row) {
            // rule_key dạng "intent.place_order.keyword.cho" → intent + phần sau
            $key = (string) $row['rule_key'];
            $parts = explode('.', $key);

            if (count($parts) < 2) {
                continue;
            }

            $intent = $parts[1];
            $negation = null;
            $notes = (string) ($row['notes'] ?? '');

            if (str_contains($notes, 'negation=')) {
                preg_match('/negation=([^\s,;]+)/', $notes, $m);
                $negation = $m[1] ?? null;
            }

            $rule = [
                'rule_key' => $key,
                'intent' => $intent,
                'kind' => (string) $row['kind'],
                'pattern' => (string) $row['pattern'],
                'weight' => (float) $row['weight'],
                'negation' => $negation,
            ];

            $this->rules[] = $rule;
            $this->byIntent[$intent][] = ['rule_key' => $key, 'weight' => $rule['weight']];
        }
    }

    public function rulesCount(): int
    {
        return count($this->rules);
    }

    /**
     * @return array{intent:string,confidence:float,scores:array<string,float>,matched_rule:?string,negated:list<string>}
     */
    public function classify(string $normalized): array
    {
        $folded = TextNormalizer::fold($normalized);
        $tokens = Tokenizer::tokens($normalized);
        $tokenSet = array_flip($tokens);

        $scores = [];
        $matched = [];
        $matchedRule = null;
        $negated = [];

        foreach ($this->rules as $rule) {
            $score = match ($rule['kind']) {
                'keyword' => $this->scoreKeyword($rule['pattern'], $tokens, $tokenSet, $folded),
                'regex' => $this->scoreRegex($rule['pattern'], $normalized, $folded) ? $rule['weight'] : 0.0,
                default => 0.0,
            };

            if ($score <= 0.0) {
                continue;
            }

            // Phủ định trước từ khoá trong cửa sổ 12 ký tự
            if ($rule['negation'] !== null && $this->isNegated($rule['pattern'], $normalized)) {
                $score *= 0.4;
                $negated[] = $rule['rule_key'];
            }

            $scores[$rule['intent']] = ($scores[$rule['intent']] ?? 0.0) + $score;
            $matched[] = $rule['rule_key'];

            if ($matchedRule === null || $score > $matchedRule['score']) {
                $matchedRule = ['rule_key' => $rule['rule_key'], 'score' => $score];
            }
        }

        if ($scores === []) {
            return [
                'intent' => IntentLabel::Unknown->value,
                'confidence' => 0.15,
                'scores' => [],
                'matched_rule' => null,
                'negated' => $negated,
            ];
        }

        arsort($scores);
        $intent = (string) array_key_first($scores);
        $top = (float) $scores[$intent];

        // Chuẩn hoá theo tổng trọng số khả dụng của intent đó
        $available = 0.0;

        foreach ($this->byIntent[$intent] ?? [] as $r) {
            $available += $r['weight'];
        }

        $confidence = $available > 0 ? min(1.0, $top / $available) : 0.3;

        // Khoảng cách giữa top-1 và top-2 là tín hiệu tăng độ tin cậy
        $sorted = array_values($scores);
        $second = $sorted[1] ?? 0.0;

        if ($second > 0 && $top > 0) {
            $confidence = min(1.0, $confidence * (0.7 + 0.3 * (($top - $second) / $top)));
        }

        return [
            'intent' => $intent,
            'confidence' => round($confidence, 3),
            'scores' => array_map(static fn (float $v): float => round($v, 3), $scores),
            'matched_rule' => $matchedRule['rule_key'] ?? ($matched[0] ?? null),
            'negated' => $negated,
        ];
    }

    /**
     * Rule regex chạy trên cả dạng có dấu lẫn dạng đã fold, vì tin nhắn thật
     * có thể viết "cho mình" hoặc "cho minh" tuỳ thiết bị gõ dấu.
     */
    private function scoreRegex(string $pattern, string $normalized, string $folded): bool
    {
        $pattern = str_replace('/', '\/', $pattern);

        if ($pattern === '') {
            return false;
        }

        if (preg_match('/' . $pattern . '/iu', $normalized) === 1) {
            return true;
        }

        // Fold cả pattern lẫn chuỗi: "cho\s*mình" → "cho\s*minh"
        $foldedPattern = TextNormalizer::fold($pattern);

        if ($foldedPattern !== '' && preg_match('/' . $foldedPattern . '/iu', $folded) === 1) {
            return true;
        }

        return false;
    }

    /** @param list<string> $tokens */
    private function scoreKeyword(string $pattern, array $tokens, array $tokenSet, string $folded): float
    {
        $patternFolded = TextNormalizer::fold($pattern);

        if ($patternFolded === '') {
            return 0.0;
        }

        // Cụm từ nằm trong chuỗi không dấu
        if (str_contains($patternFolded, ' ')) {
            return str_contains($folded, $patternFolded) ? 1.0 : 0.0;
        }

        // Từ đơn
        if (isset($tokenSet[$patternFolded])) {
            return 1.0;
        }

        // Tiền tố: "giao" khớp "giao hàng"
        foreach ($tokens as $token) {
            if (str_starts_with($token, $patternFolded) && mb_strlen($patternFolded) >= 3) {
                return 0.7;
            }

            if (str_contains($token, $patternFolded) && mb_strlen($patternFolded) >= 4) {
                return 0.6;
            }
        }

        return 0.0;
    }

    private function isNegated(string $keyword, string $text): bool
    {
        $folded = TextNormalizer::fold($text);
        $needle = TextNormalizer::fold($keyword);

        if ($needle === '') {
            return false;
        }

        $offset = stripos($folded, $needle);

        while ($offset !== false) {
            $before = mb_substr($folded, max(0, $offset - 14), 14);

            foreach (['khong', 'chua', 'dung', 'thoi'] as $negation) {
                if (str_contains($before, $negation)) {
                    return true;
                }
            }

            $offset = stripos($folded, $needle, $offset + 1);
        }

        return false;
    }
}
