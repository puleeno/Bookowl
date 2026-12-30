<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

/**
 * Extracts used-book condition from Nhanh.vn product data.
 *
 * Nhanh.vn does not provide a structured condition attribute for CheepHub's
 * used books: the seller encodes it directly in the product name (e.g.
 * "mới 90% ố nhẹ", "mới 50% rách gáy", "còn seal"). This parser turns those
 * signals (plus optional structured `condition` / `condition_note` payload
 * fields) into a consistent grade, percentage, defect tags and shopper-facing
 * summary for the product detail page.
 */
final class UsedBookConditionParser
{
    /** Ordered longest-first so compound phrases win over single characters. */
    private const TERMS = [
        'nguyên seal'            => 'Nguyên seal',
        'còn seal'               => 'Còn seal',
        'seal'                   => 'Còn seal',
        'ố nhẹ'                  => 'Ố nhẹ',
        'ấm ố'                   => 'Ẩm ố',
        'vàng ố'                 => 'Vàng ố',
        'bẩn nhẹ'                => 'Bẩn nhẹ',
        'bẩn bụng sách'          => 'Bẩn bụng sách',
        'bẩn bìa'                => 'Bẩn bìa',
        'bẩn'                    => 'Bẩn',
        'có highlight'           => 'Có highlight',
        'có ghi chú'             => 'Có ghi chú',
        'có chữ'                 => 'Có chữ / ghi chú',
        'rách gáy'               => 'Rách gáy',
        'rách góc bìa'           => 'Rách góc bìa',
        'rách bìa'               => 'Rách bìa',
        'rách'                   => 'Rách nhẹ',
        'tróc bìa'               => 'Tróc bìa',
        'mất bìa'                => 'Mất bìa',
        'bung gáy'               => 'Bung gáy',
        'khuyết trang'           => 'Khuyết trang',
        'gấp mé'                 => 'Gấp mé',
        'nhăn'                   => 'Nhăn',
        'vàng trang'             => 'Vàng trang',
        'vàng'                   => 'Vàng nhẹ',
        'ố'                      => 'Ố',
        'bìa cứng'               => 'Bìa cứng',
        'bìa mềm'                => 'Bìa mềm',
    ];

    /**
     * @param array<string, mixed> $payload
     * @return array{
     *     label: string,
     *     grade: string,
     *     percent: int|null,
     *     summary: string,
     *     note: string,
     *     tags: list<string>,
     *     has_data: bool
     * }
     */
    public function parse(array $payload, string $name): array
    {
        $explicitCondition = trim((string) ($payload['condition'] ?? ''));
        $explicitNote = trim((string) ($payload['condition_note'] ?? $payload['conditionNote'] ?? ''));
        $explicitPercent = $payload['condition_percent'] ?? $payload['conditionPercent'] ?? null;

        $text = mb_strtolower($name . ' ' . $explicitCondition . ' ' . $explicitNote, 'UTF-8');
        $masked = $text;

        // "mới 90%" / "mới 90 %" is the primary condition signal.
        $percent = null;
        if (preg_match('/(?:mới|độ\s*mới|tình\s*trạng)\s*(\d{1,3})\s*%/u', $text, $m) === 1) {
            $percent = (int) $m[1];
            $masked = preg_replace('/(?:mới|độ\s*mới|tình\s*trạng)\s*\d{1,3}\s*%/u', ' ', $masked) ?? $masked;
        } elseif (preg_match('/\b(\d{1,3})\s*%/u', $text, $m) === 1) {
            $percent = (int) $m[1];
            $masked = preg_replace('/\b\d{1,3}\s*%/u', ' ', $masked) ?? $masked;
        }

        if ($explicitPercent !== null && $explicitPercent !== '') {
            $percent = max(0, min(100, (int) $explicitPercent));
        } elseif ($percent !== null) {
            $percent = max(0, min(100, $percent));
        }

        $isSealed = str_contains($masked, 'seal');
        if ($isSealed && $percent === null) {
            $percent = 100;
        }

        // Scan defect / feature phrases on the masked text so overlapping
        // terms (e.g. "ố nhẹ" vs "ố") are only reported once.
        $tags = [];
        $explicitTags = $payload['condition_tags'] ?? $payload['conditionTags'] ?? null;
        if (is_array($explicitTags)) {
            foreach ($explicitTags as $tag) {
                $tag = trim((string) $tag);
                if ($tag !== '' && !in_array($tag, $tags, true)) {
                    $tags[] = $tag;
                }
            }
        }

        foreach (self::TERMS as $pattern => $label) {
            if (!preg_match('/(?<![a-zà-ỹ])' . preg_quote($pattern, '/') . '(?![a-zà-ỹ])/u', $masked, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            // PREG_OFFSET_CAPTURE returns byte offsets; mask with byte-safe
            // substr so multi-byte Vietnamese terms are replaced exactly once.
            $offset = (int) $m[0][1];
            $length = strlen($m[0][0]);
            $masked = substr($masked, 0, $offset)
                . str_repeat(' ', $length)
                . substr($masked, $offset + $length);

            // "seal" is represented by the headline label, not a repeated tag.
            if ($pattern === 'seal' || $pattern === 'nguyên seal' || $pattern === 'còn seal') {
                continue;
            }
            if (!in_array($label, $tags, true)) {
                $tags[] = $label;
            }
        }

        if ($isSealed) {
            $label = ($percent !== null && $percent < 100 ? 'Mới ' . $percent . '% · ' : '') . 'Nguyên seal';
        } elseif ($percent !== null) {
            $label = 'Mới ' . $percent . '%';
        } elseif ($isSealed) {
            $label = 'Nguyên seal';
        } elseif ($explicitCondition !== '') {
            $label = $explicitCondition;
        } else {
            $label = 'Đang cập nhật';
        }

        $grade = $this->grade($percent, $isSealed, $explicitCondition);
        $summary = $label !== 'Đang cập nhật' && $tags !== []
            ? $label . ' · ' . implode(', ', $tags)
            : ($label !== 'Đang cập nhật' ? $label : ($explicitNote !== '' ? $explicitNote : 'Đang cập nhật'));

        $noteParts = [];
        if ($explicitNote !== '') {
            $noteParts[] = $explicitNote;
        } elseif ($tags !== []) {
            $noteParts[] = 'Ghi nhận chi tiết: ' . implode(', ', $tags) . '.';
        }
        if ($percent !== null) {
            $noteParts[] = 'Độ mới khoảng ' . $percent . '% so với sách mới.';
        }
        $note = $noteParts !== []
            ? implode(' ', $noteParts) . ' Ảnh trong trang là ảnh thực tế của cuốn sách tại kho.'
            : 'Tình trạng chi tiết đang được kiểm định tại kho. Vui lòng xem ảnh thực tế hoặc liên hệ cửa hàng để được tư vấn trước khi đặt.';

        return [
            'label'    => $label,
            'grade'    => $grade,
            'percent'  => $percent,
            'summary'  => $summary,
            'note'     => $note,
            'tags'     => $tags,
            'has_data' => $percent !== null || $isSealed || $tags !== [] || $explicitCondition !== '' || $explicitNote !== '',
        ];
    }

    private function grade(?int $percent, bool $isSealed, string $explicitCondition): string
    {
        if ($isSealed || ($percent !== null && $percent >= 95)) {
            return 'Như mới';
        }
        if ($percent !== null) {
            if ($percent >= 85) {
                return 'Rất tốt';
            }
            if ($percent >= 75) {
                return 'Tốt';
            }
            if ($percent >= 60) {
                return 'Khá';
            }
            return 'Cũ / có khuyết';
        }

        return $explicitCondition !== '' ? 'Đã kiểm định' : 'Đang cập nhật';
    }
}
