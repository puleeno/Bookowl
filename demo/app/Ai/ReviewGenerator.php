<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Db;
use Bookowl\Demo\Modules\BookRepository;

/**
 * ReviewGenerator (architecture.md §4.3) — soạn review theo template theo
 * thể loại + rating → tone (1–2★ tiêu cực, 3★ trung tính, 4–5★ tích cực).
 * Mục tiêu ~150 từ, trả kèm word_count.
 */
final class ReviewGenerator
{
    public function __construct(
        private BookRepository $books,
        private Summarizer $summarizer,
    ) {
    }

    /**
     * @return array{text:string,word_count:int,tone_used:string}
     */
    public function generate(int $bookId, int $rating = 4, string $tone = ''): array
    {
        $book = $this->books->find($bookId);

        if ($book === null) {
            return [
                'text' => 'Chưa tìm thấy cuốn sách để viết review.',
                'word_count' => 0,
                'tone_used' => 'unknown',
            ];
        }

        $rating = max(1, min(5, $rating));
        $summary = $this->summarizer->summarize($bookId);

        $toneUsed = $tone !== '' ? $tone : match (true) {
            $rating <= 2 => 'negative',
            $rating === 3 => 'neutral',
            default => 'positive',
        };

        $title = (string) $book['post_title'];
        $author = (string) ($book['author_name'] ?? 'tác giả');
        $publisher = (string) ($book['publisher'] ?? 'NXB');
        $condition = BookRepository::conditionLabel((string) $book['condition_slug']);

        $parts = match ($toneUsed) {
            'negative' => $this->negative($title, $author, $publisher, $condition, $rating, $summary),
            'neutral' => $this->neutral($title, $author, $publisher, $condition, $rating, $summary),
            default => $this->positive($title, $author, $publisher, $condition, $rating, $summary),
        };

        $text = $this->assemble($parts, $title, $author, $rating, $toneUsed);

        return [
            'text' => $text,
            'word_count' => $this->countWords($text),
            'tone_used' => $toneUsed,
        ];
    }

    /**
     * @param array{core_idea:string,lessons:list<string>,audience:string} $summary
     * @return array{hook:string,body:list<string>,closing:string,emoji:string}
     */
    private function positive(string $title, string $author, string $publisher, string $condition, int $rating, array $summary): array
    {
        return [
            'hook' => 'Cuốn này đọc dễ chịu hơn mình tưởng.',
            'body' => array_values(array_filter([
                $summary['core_idea'] !== '' ? 'Nội dung xoay quanh ' . lcfirst($summary['core_idea']) : '',
                $summary['lessons'][0] ?? '',
                'Chất lượng sách ' . lcfirst($condition) . ', đóng gói gọn gàng.',
            ])),
            'closing' => sprintf('Tổng kết lại %d/5. Nếu đang tìm một cuốn để đọc chậm rãi thì cuốn này đáng thử.', $rating),
            'emoji' => '📚',
        ];
    }

    /**
     * @param array{core_idea:string,lessons:list<string>,audience:string} $summary
     * @return array{hook:string,body:list<string>,closing:string,emoji:string}
     */
    private function neutral(string $title, string $author, string $publisher, string $condition, int $rating, array $summary): array
    {
        return [
            'hook' => 'Đọc xong thì có chút suy nghĩ.',
            'body' => array_values(array_filter([
                $summary['core_idea'] !== '',
                'Có những đoạn hay nhưng cũng có đoạn hơi dài dòng.',
                'Chất lượng sách ' . lcfirst($condition) . ', giá hợp lý.',
            ])),
            'closing' => sprintf('Tổng kết %d/5 — đọc được nhưng chưa phải cuốn tôi ghé lại nhiều lần.', $rating),
            'emoji' => '📖',
        ];
    }

    /**
     * @param array{core_idea:string,lessons:list<string>,audience:string} $summary
     * @return array{hook:string,body:list<string>,closing:string,emoji:string}
     */
    private function negative(string $title, string $author, string $publisher, string $condition, int $rating, array $summary): array
    {
        return [
            'hook' => 'Không hợp lắm với mình.',
            'body' => array_values(array_filter([
                'Bìa đẹp nhưng nội dung hơi khó đọc.',
                $summary['core_idea'] !== '' ? 'Ý tưởng thì có, diễn giải hơi lan man.' : '',
                'Tình trạng ' . lcfirst($condition) . ', bạn nên cân nhắc trước khi mua.',
            ])),
            'closing' => sprintf('Tổng kết %d/5. Nếu vẫn mua thì mong bạn đọc với tâm thế kiên nhẫn.', $rating),
            'emoji' => '🙂',
        ];
    }

    /**
     * @param array{hook:string,body:list<string>,closing:string,emoji:string} $parts
     */
    private function assemble(array $parts, string $title, string $author, int $rating, string $tone): string
    {
        $stars = str_repeat('⭐', max(1, min(5, $rating)));

        // Kết luận phải bám theo số sao. $tone là gợi ý văn phong ("ẩm", "vui"),
        // không phải cảm xúc, nên dùng nó để suy ra mức hài lòng sẽ ra sai
        // ("Tổng kết 5/5 … Chưa hài lòng/5").
        $verdict = match (true) {
            $rating >= 5 => 'Rất hài lòng',
            $rating === 4 => 'Hài lòng',
            $rating === 3 => 'Tạm ổn',
            default => 'Chưa hài lòng',
        };

        $lines = [
            sprintf('%s %s', $parts['emoji'], $parts['hook']),
            '',
            sprintf('📖 %s — %s', $title, $author),
            '',
        ];

        foreach ($parts['body'] as $sentence) {
            $lines[] = $sentence;
        }

        $lines[] = '';
        $lines[] = $parts['closing'];
        $lines[] = '';
        $lines[] = sprintf('%s %s/5', $stars, $verdict);

        return implode("\n", $lines);
    }

    private function countWords(string $text): int
    {
        $plain = str_replace(['**', '#', '*', '⭐'], ' ', $text);
        $words = preg_split('/\s+/u', trim($plain), -1, PREG_SPLIT_NO_EMPTY);

        return count($words ?: []);
    }
}
