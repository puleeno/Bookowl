<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Config;
use Bookowl\Demo\Db;
use Bookowl\Demo\Modules\BookRepository;

/**
 * BookMatcher (architecture.md §4.3) — tên sách trong tin nhắn → book_id.
 *
 * Thứ tự: LIKE search trước (Search module ở repo thật), rồi mới fuzzy
 * similar_text + cosine token trên tập ứng viên nhỏ. Ngưỡng chấp nhận 0.72,
 * ngưỡng mơ hồ 0.55 → needs_review.
 */
final class BookMatcher
{
    /** @var list<array<string,mixed>> */
    private array $candidates;

    public function __construct(private Db $db, private BookRepository $books)
    {
        $this->candidates = $this->books->allForMatching();
    }

    /**
     * @return array{book_id:?int,title:?string,score:float,needs_review:bool,reason:string}
     */
    public function match(string $text): array
    {
        $folded = TextNormalizer::fold($text);

        if ($folded === '') {
            return $this->miss('text rỗng');
        }

        // Bước 1: Search module — khớp chính xác / LIKE
        foreach ($this->candidates as $candidate) {
            $title = TextNormalizer::fold((string) $candidate['post_title']);

            if ($title !== '' && str_contains($folded, $title)) {
                return [
                    'book_id' => (int) $candidate['id'],
                    'title' => (string) $candidate['post_title'],
                    'score' => 0.98,
                    'needs_review' => false,
                    'reason' => 'khớp chính xác tiêu đề sách',
                ];
            }
        }

        $sqlRows = $this->books->search($this->clampQuery($text), 12, 0);

        foreach ($sqlRows as $row) {
            $score = 0.72 + min(0.2, mb_strlen(TextNormalizer::fold((string) $row['post_title'])) * 0.004);

            return [
                'book_id' => (int) $row['id'],
                'title' => (string) $row['post_title'],
                'score' => min(0.99, round($score, 3)),
                'needs_review' => false,
                'reason' => 'khớp qua bộ tìm kiếm',
            ];
        }

        // Bước 2: fuzzy trên tập ứng viên
        $best = ['score' => 0.0, 'candidate' => null, 'reason' => ''];

        foreach ($this->candidates as $candidate) {
            $title = (string) $candidate['post_title'];
            $author = (string) ($candidate['author_name'] ?? '');
            $isbn = (string) ($candidate['isbn13'] ?? '');

            if ($isbn !== '' && str_contains($folded, TextNormalizer::fold($isbn))) {
                return [
                    'book_id' => (int) $candidate['id'],
                    'title' => $title,
                    'score' => 0.95,
                    'needs_review' => false,
                    'reason' => 'khớp theo ISBN',
                ];
            }

            // Độ phủ token: khách hay gõ "Sherlock Holmes bìa cứng" cho tiêu đề dài,
            // nên cần so phần tiêu đề xuất hiện trong tin nhắn chứ không chỉ trùng cả câu.
            $coverage = self::tokenCoverage($folded, $title);

            // Chuỗi liên tiếp: "sherlock holmes" trong tin nhắn là bằng chứng rất mạnh
            $run = self::longestRun($folded, $title);

            if ($coverage >= 0.999) {
                return [
                    'book_id' => (int) $candidate['id'],
                    'title' => $title,
                    'score' => 0.9,
                    'needs_review' => false,
                    'reason' => 'mọi từ khoá trong tiêu đề đều có trong tin nhắn',
                ];
            }

            if ($run['words'] >= 2) {
                return [
                    'book_id' => (int) $candidate['id'],
                    'title' => $title,
                    'score' => min(0.95, 0.7 + 0.05 * $run['words']),
                    'needs_review' => $run['words'] < 3 && $coverage < 0.5,
                    'reason' => sprintf('khớp cụm "%s" trong tiêu đề', $run['text']),
                ];
            }

            // Một từ đặc trưng dài ("Sherlock", "Sapiens") là dấu hiệu đủ mạnh để
            // khoanh vùng, nhưng vẫn để người bán xác nhận.
            if ($run['words'] === 1 && mb_strlen($run['text']) >= 6) {
                return [
                    'book_id' => (int) $candidate['id'],
                    'title' => $title,
                    'score' => 0.62,
                    'needs_review' => true,
                    'reason' => sprintf('khớp 1 từ đặc trưng "%s"', $run['text']),
                ];
            }

            similar_text($folded, TextNormalizer::fold($title), $percent);
            $similar = $percent / 100;

            $tokenScore = Tokenizer::trigramSimilarity($folded, $title);

            // Boost nếu tác giả cũng xuất hiện trong tin nhắn
            $boost = 0.0;
            if ($author !== '' && str_contains($folded, TextNormalizer::fold($author))) {
                $boost = 0.08;
            }

            $score = min(0.99, 0.45 * $similar + 0.25 * $tokenScore + 0.3 * $coverage + $boost);

            if ($score > $best['score']) {
                $best = [
                    'score' => $score,
                    'candidate' => $candidate,
                    'reason' => sprintf(
                        'khớp mờ (phủ token %.0f%%, similar_text %.0f%%, trigram %.2f)',
                        $coverage * 100,
                        $similar * 100,
                        $tokenScore
                    ),
                ];
            }
        }

        if ($best['candidate'] === null || $best['score'] < Config::MATCH_VAGUE) {
            return $this->miss('không tìm được sách phù hợp');
        }

        $score = round((float) $best['score'], 3);

        return [
            'book_id' => (int) $best['candidate']['id'],
            'title' => (string) $best['candidate']['post_title'],
            'score' => $score,
            'needs_review' => $score < Config::MATCH_ACCEPT,
            'reason' => (string) $best['reason'],
        ];
    }

    /** @return array{value:int,confidence:float} */
    public function quantityFor(int $bookId): array
    {
        $row = $this->db->first(
            'SELECT COALESCE(quantity - reserved_quantity, 0) AS available
             FROM bow_inventory_items WHERE book_id = :id LIMIT 1',
            ['id' => $bookId]
        );

        $available = (int) ($row['available'] ?? 0);

        return ['value' => $available, 'confidence' => $available > 0 ? 1.0 : 0.2];
    }

    public function priceOf(int $bookId): int
    {
        $price = $this->db->value(
            'SELECT unit_price FROM bow_inventory_items WHERE book_id = :id LIMIT 1',
            ['id' => $bookId]
        );

        return (int) ($price ?? 0);
    }

    /** @return array{book_id:?int,title:?string,score:float,needs_review:bool,reason:string} */
    private function miss(string $reason): array
    {
        return [
            'book_id' => null,
            'title' => null,
            'score' => 0.0,
            'needs_review' => true,
            'reason' => $reason,
        ];
    }

    /**
 * Chuỗi từ dài nhất của tiêu đề xuất hiện liên tiếp trong tin nhắn.
 * "sherlock holmes" (2 từ) đã đủ để khoanh vùng cuốn sách khi tiêu đề còn
 * phần đuôi dài không được nhắc tới.
 *
 * @return array{words:int,text:string}
 */
private static function longestRun(string $foldedText, string $title): array
    {
        $titleTokens = TextNormalizer::fold($title);
        $titleTokens = $titleTokens === '' ? [] : explode(' ', $titleTokens);
        $textTokens = explode(' ', $foldedText);

        $best = ['words' => 0, 'text' => ''];

        foreach ($titleTokens as $i => $token) {
            if ($token === '') {
                continue;
            }

            foreach ($textTokens as $j => $candidate) {
                if ($candidate !== $token) {
                    continue;
                }

                $length = 1;
                $offset = 1;

                while (
                    isset($titleTokens[$i + $offset], $textTokens[$j + $offset])
                    && $titleTokens[$i + $offset] !== ''
                    && $titleTokens[$i + $offset] === $textTokens[$j + $offset]
                ) {
                    $length++;
                    $offset++;
                }

                if ($length > $best['words']) {
                    $best = [
                        'words' => $length,
                        'text' => implode(' ', array_slice($titleTokens, $i, $length)),
                    ];
                }
            }
        }

        return $best;
    }

/**
 * Tỉ lệ từ khoá trong tiêu đề xuất hiện trong tin nhắn.
 * Bỏ qua từ quá ngắn và từ khóa chung để "tất cả những câu chuyện" trong
 * "Sherlock Holmes: Tất cả những câu chuyện" không làm nhiễu điểm.
 */
private static function tokenCoverage(string $foldedText, string $title): float
    {
        $tokens = Tokenizer::tokens($title);
        $tokens = array_values(array_filter(
            $tokens,
            static fn (string $t): bool => mb_strlen($t) >= 4
        ));

        if ($tokens === []) {
            return 0.0;
        }

        $hits = 0;

        foreach ($tokens as $token) {
            if (str_contains($foldedText, $token)) {
                $hits++;
            }
        }

        return $hits / count($tokens);
    }

    /** Cắt truy vấn tìm kiếm cho hợp lý, tránh ký tự đặc biệt của LIKE */
    private function clampQuery(string $text): string
    {
        $cleaned = (string) preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $cleaned = trim((string) preg_replace('/\s+/u', ' ', $cleaned));

        return mb_substr($cleaned, 0, 60);
    }
}
