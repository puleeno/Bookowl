<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

/**
 * TemplateComposer (architecture.md §4.3 & §4.5) — dựng câu từ template PHP
 * trong resources/ai-templates/{mode}/{intent}.php.
 *
 * Mỗi template trả về list câu: ['id' => ..., 'text' => ...].
 * Chọn câu theo crc32($templateKey . $conversationId . $turn) — ổn định theo
 * hội thoại nhưng không lặp nguyên hệ thống, và tất định (test được).
 */
final class TemplateComposer
{
    public function __construct(private string $templateBasePath)
    {
    }

    /**
     * @param array<string,string> $slots {ten_sach}, {so_luong}…
     * @return list<array{id:string,text:string}>
     */
    public function candidates(AiMode $mode, string $intent): array
    {
        $file = sprintf(
            '%s/%s/%s.php',
            rtrim($this->templateBasePath, '/\\'),
            $this->modeDir($mode),
            $this->intentFile($intent)
        );

        if (!is_file($file)) {
            $fallback = sprintf(
                '%s/%s/unknown.php',
                rtrim($this->templateBasePath, '/\\'),
                $this->modeDir($mode)
            );

            $file = is_file($fallback) ? $fallback : '';

            if ($file === '') {
                return [];
            }
        }

        $lines = require $file;

        return is_array($lines) ? $lines : [];
    }

    /**
     * Chọn câu theo seed tất định, rồi điền slot.
     *
     * @param array<string,string> $slots
     */
    public function compose(
        AiMode $mode,
        string $intent,
        array $slots = [],
        string $seed = '',
        ?string $preferId = null,
    ): array {
        $candidates = $this->candidates($mode, $intent);

        if ($candidates === []) {
            return [];
        }

$key = sprintf('%s.%s.%s', $mode->value, $intent, $seed);
        $index = (int) (sprintf('%u', crc32($key)) % count($candidates));

        // preferId là quyết định của caller (ví dụ: thiếu địa chỉ → hỏi địa chỉ) và
        // phải thắng mọi heuristic bên dưới, nếu không câu hỏi đúng trường sẽ bị
        // thay bằng câu hỏi trùng việc.
        if ($preferId !== null) {
            foreach ($candidates as $candidate) {
                if ($candidate['id'] === $preferId) {
                    return [[
                        'id' => (string) $candidate['id'],
                        'text' => self::fill((string) $candidate['text'], $slots),
                    ]];
                }
            }
        }

        $chosen = $candidates[$index] ?? $candidates[0];

        // Câu đã biết tên sách không được là "bạn cho em xin tên sách". Thứ tự ưu tiên:
        //   1. câu điền đủ mọi placeholder (có dữ liệu thật để lấp)
        //   2. câu không còn placeholder sau khi lấp
        //   3. câu đã chọn theo seed, giữ nguyên placeholder cho caller xử lý
        $satisfied = null;
        $noPlaceholder = null;

        foreach ($candidates as $candidate) {
            $filled = self::fill($candidate['text'], $slots);
            preg_match_all('/\{(\w+)\}/u', $candidate['text'], $m);

            $missing = false;

            foreach ($m[1] as $name) {
                if (!isset($slots[$name]) || $slots[$name] === '') {
                    $missing = true;

                    break;
                }
            }

            if (!$missing && $m[1] !== []) {
                $satisfied = ['id' => $candidate['id'], 'text' => $filled];

                break;
            }

            if ($m[1] === [] && $noPlaceholder === null) {
                $noPlaceholder = ['id' => $candidate['id'], 'text' => $filled];
            }
        }

        if ($satisfied !== null) {
            return [$satisfied];
        }

        $text = self::fill($chosen['text'], $slots);

        if (preg_match('/\{\w+\}/', $text) === 1 && $noPlaceholder !== null) {
            return [$noPlaceholder];
        }

        return [['id' => $chosen['id'], 'text' => $text]];
    }

    /** @return list<string> danh sách id câu hỏi có thể dùng */
    public function ids(AiMode $mode, string $intent): array
    {
        return array_map(
            static fn (array $c): string => (string) $c['id'],
            $this->candidates($mode, $intent)
        );
    }

    /**
     * @param array<string,string> $slots
     */
    public static function fill(string $template, array $slots): string
    {
        $replacements = [];

        foreach ($slots as $name => $value) {
            $replacements['{' . $name . '}'] = $value;
        }

        return strtr($template, $replacements);
    }

    private function modeDir(AiMode $mode): string
    {
        return match ($mode) {
            AiMode::Chat => 'chat',
            AiMode::Summary => 'summary',
            AiMode::ReviewGenerator => 'review',
            AiMode::Recommendation => 'recommendation',
            AiMode::OrderDraft => 'order_draft',
        };
    }

    private function intentFile(string $intent): string
    {
        return match ($intent) {
            IntentLabel::PlaceOrder->value => 'place_order',
            IntentLabel::AskPrice->value => 'ask_price',
            IntentLabel::AskStock->value => 'ask_stock',
            IntentLabel::AskShipping->value => 'ask_shipping',
            IntentLabel::Confirm->value => 'confirm',
            IntentLabel::Cancel->value => 'cancel',
            IntentLabel::Negotiate->value => 'negotiate',
            IntentLabel::AskRecommendation->value => 'recommend',
            IntentLabel::Greet->value => 'greet',
            IntentLabel::Thanks->value => 'thanks',
            IntentLabel::Smalltalk->value => 'smalltalk',
            default => 'unknown',
        };
    }
}
