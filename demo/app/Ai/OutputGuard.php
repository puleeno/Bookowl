<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

/**
 * OutputGuard (architecture.md §4.5) — kiểm duyệt đầu ra trước khi gửi.
 *
 * Chặn: số điện thoại/email lộ ra ngoài ngữ cảnh, câu hứa về chính sách mà shop
 * chưa cấu hình, và câu quá dài. Không chặn nội dung thương mại hợp lệ.
 */
final class OutputGuard
{
    /** Cụm từ hứa hẹn vận chuyển/hoàn tiền — chỉ cho qua nếu shop bật cờ */
    private const POLICY_CLAIMS = [
        'hoàn tiền', 'hoàn 100%', 'đổi trả', 'đổi trả free', 'miễn phí vận chuyển',
        'free ship', 'giao trong 24h', 'giao chắc chắn', 'đảm bảo hàng chính hãng',
    ];

    /** Số dài/email rò rỉ dữ liệu ngoài ý muốn */
    private const PII_PATTERNS = [
        '/\b0\d{9}\b/u',
        '/\+84\d{8,10}/u',
        '/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/iu',
    ];

    /**
     * @param array<string,string> $context ['shop_shipping' => 'COD, ...']
     * @return array{ok:bool,text:string,blocked:list<string>,notes:list<string>}
     */
    public function review(string $text, array $context = []): array
    {
        $blocked = [];
        $notes = [];

        if (mb_strlen($text) > 600) {
            $text = mb_substr($text, 0, 597) . '…';
            $notes[] = 'Đã cắt câu dài hơn 600 ký tự.';
        }

        $lowered = mb_strtolower($text, 'UTF-8');

        foreach (self::POLICY_CLAIMS as $claim) {
            if (!str_contains($lowered, $claim)) {
                continue;
            }

            $allowed = ($context['shop_policy'] ?? '') !== '' && str_contains(
                mb_strtolower((string) $context['shop_policy'], 'UTF-8'),
                $claim
            );

            if (!$allowed) {
                $blocked[] = $claim;
            }
        }

        // SĐT/email trong câu trả lời chỉ hợp lệ khi đang nhắc lại đơn nháp
        $isDraftContext = ($context['mode'] ?? '') === AiMode::OrderDraft->value;

        if (!$isDraftContext) {
            foreach (self::PII_PATTERNS as $pattern) {
                if (preg_match($pattern, $text) === 1) {
                    $blocked[] = 'thông tin cá nhân';
                    break;
                }
            }
        }

        if ($blocked !== []) {
            return [
                'ok' => false,
                'text' => 'Dạ, phần này em cần shop xác nhận thêm ạ.',
                'blocked' => array_values(array_unique($blocked)),
                'notes' => $notes,
            ];
        }

        return ['ok' => true, 'text' => $text, 'blocked' => [], 'notes' => $notes];
    }

    /**
     * Chuyển Markdown nhẹ sang HTML an toàn cho đảo giá trong card review/tóm tắt.
     * Không dùng thư viện ngoài; escape trước rồi mới áp **bold** và xuống dòng.
     */
    public static function renderRichText(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $escaped = (string) preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $escaped);

        return nl2br($escaped);
    }
}