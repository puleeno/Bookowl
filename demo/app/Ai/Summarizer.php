<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Db;
use Bookowl\Demo\Modules\BookRepository;

/**
 * Summarizer (architecture.md §4.3) — tóm tắt sách bằng trích xuất câu,
 * không dùng mô hình sinh. Nguồn: description, excerpt, sample_excerpt, metadata.
 *
 * Chấm điểm câu: vị trí trong văn bản · độ dài · tần suất từ khoá · trùng tiêu đề.
 * Chọn 3 câu đại diện rồi đóng khung vào template "ý chính / 3 bài học / đối tượng".
 */
final class Summarizer
{
    public function __construct(private Db $db, private BookRepository $books)
    {
    }

    /**
     * @return array{core_idea:string,lessons:list<string>,audience:string,source_sentences:list<string>}
     */
    public function summarize(int $bookId): array
    {
        $book = $this->books->find($bookId);

        if ($book === null) {
            return [
                'core_idea' => 'Không tìm thấy cuốn sách.',
                'lessons' => [],
                'audience' => '',
                'source_sentences' => [],
            ];
        }

        $title = (string) $book['post_title'];
        $description = trim((string) ($book['description'] ?? ''));
        $excerpt = trim((string) ($book['post_excerpt'] ?? ''));
        $sample = trim((string) ($book['sample_excerpt'] ?? ''));

        $corpus = trim(implode(' ', array_filter([$excerpt, $description, $sample])));
        $sentences = TextNormalizer::sentences($corpus);

        if ($sentences === []) {
            return [
                'core_idea' => sprintf('%s — %s.', $title, (string) ($book['author_name'] ?? '')),
                'lessons' => [],
                'audience' => '',
                'source_sentences' => [],
            ];
        }

        $keywords = $this->keywords($title, $sentences);
        $scored = [];

        foreach ($sentences as $i => $sentence) {
            $scored[] = [
                'sentence' => $sentence,
                'score' => $this->scoreSentence($sentence, $i, count($sentences), $keywords, $title),
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $top = array_slice($scored, 0, 3);

        // Câu đầu (vị trí cao) làm ý chính
        $coreIdea = $top[0]['sentence'] ?? '';
        $lessons = [];

        foreach (array_slice($top, 1) as $item) {
            $lessons[] = $item['sentence'];
        }

        // Bù đủ 3 bài học từ các câu kế tiếp nếu thiếu
        foreach ($scored as $item) {
            if (count($lessons) >= 3) {
                break;
            }

            if ($item['sentence'] !== $coreIdea && !in_array($item['sentence'], $lessons, true)) {
                $lessons[] = $item['sentence'];
            }
        }

        return [
            'core_idea' => $coreIdea,
            'lessons' => array_slice($lessons, 0, 3),
            'audience' => $this->audience((string) ($book['author_name'] ?? ''), $keywords),
            'source_sentences' => array_map(static fn (array $i): string => (string) $i['sentence'], $top),
        ];
    }

    /** @return list<string> */
    private function keywords(string $title, array $sentences): array
    {
        $stop = ['của', 'và', 'là', 'cho', 'với', 'một', 'những', 'người', 'được', 'trong',
            'các', 'đã', 'này', 'đó', 'khi', 'để', 'về', 'từ', 'như', 'theo', 'ra'];

        $titleWords = array_values(array_filter(
            Tokenizer::tokens($title),
            static fn (string $t): bool => mb_strlen($t) >= 3 && !in_array($t, $stop, true)
        ));

        if ($titleWords !== []) {
            return $titleWords;
        }

        $all = [];

        foreach ($sentences as $sentence) {
            foreach (Tokenizer::tokens($sentence) as $token) {
                if (mb_strlen($token) >= 4 && !in_array($token, $stop, true)) {
                    $all[] = $token;
                }
            }
        }

        $counts = array_count_values($all);
        arsort($counts);

        return array_slice(array_keys($counts), 0, 6);
    }

    /** @param list<string> $keywords */
    private function scoreSentence(string $sentence, int $index, int $total, array $keywords, string $title): float
    {
        $length = mb_strlen($sentence);

        // Độ dài lý tưởng 60–160 ký tự
        if ($length < 30) {
            return 0.1;
        }

        if ($length > 260) {
            return 0.2;
        }

        $score = 1.0;

        // Vị trí: câu đầu thường mang ý chính
        $score *= (1.0 - ($index / max(1, $total)) * 0.5);

        // Tần suất từ khoá
        $folded = TextNormalizer::fold($sentence);
        $hits = 0;

        foreach ($keywords as $keyword) {
            if (str_contains($folded, $keyword)) {
                $hits++;
            }
        }

        $score *= (1 + min(1.0, $hits / max(1, count($keywords))) * 0.6);

        // Trùng tiêu đề: câu chứa từ khoá tiêu đề thì liên quan hơn
        $titleFolded = TextNormalizer::fold($title);

        if ($titleFolded !== '' && str_contains($folded, $titleFolded)) {
            $score *= 1.4;
        }

        // Câu kết bằng dấu chấm câu tròn tròn = mệnh đề trọn vẹn
        if (str_ends_with($sentence, '.')) {
            $score *= 1.05;
        }

        return round($score, 4);
    }

    /** @param list<string> $keywords */
    private function audience(string $author, array $keywords): string
    {
        $parts = [];

        if ($author !== '') {
            $parts[] = 'Người đọc thích ' . $author;
        }

        if ($keywords !== []) {
            $parts[] = 'chủ đề ' . implode(', ', array_slice($keywords, 0, 2));
        }

        return $parts === [] ? 'Mọi độc giả' : implode(' · ', $parts);
    }
}
