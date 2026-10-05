<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Db;
use Bookowl\Demo\Modules\BookRepository;

/**
 * Recommender (architecture.md §4.3) — gợi ý content-based.
 * Vector hoá: genre + publisher + tags + price_bucket + rating (bow_book_vectors).
 * Cosine similarity; nếu có moods thì cộng trọng số từ bảng mood → genre.
 * Loại sách đã đọc và sách hết tồn kho (đã lọc ở BookRepository::search).
 */
final class Recommender
{
    /** Bảng mood → trọng số thể loại */
    private const MOOD_MAP = [
        'vui' => ['hoc-duong' => 1.0, 'kiem-hanh' => 0.7, 'anh-ngu' => 0.6],
        'buon' => ['van-hoc' => 1.0, 'tam-trang' => 0.8],
        'coi' => ['kinh-di' => 1.0, 'tram-hinh' => 0.9],
        'hoc' => ['khoa-hoc' => 1.0, 'tu-duy' => 0.9, 'kinh-te' => 0.6],
        'thuyen' => ['kinh-di' => 1.0, 'lich-su' => 0.7],
        'lang' => ['van-hoc' => 1.0, 'tho' => 0.6],
        'so' => ['kinh-te' => 1.0, 'marketing' => 0.8, 'tu-duy' => 0.6],
        'cam' => ['anh-ngu' => 1.0, 'van-hoc' => 0.5],
    ];

    /** @var array<int,array{genres:list<string>,vector:array<string,float>,rating:float,price:int,title:string,author:string}> */
    private array $vectors = [];

    public function __construct(
        private Db $db,
        private BookRepository $books,
    ) {
        $this->loadVectors();
    }

    /**
     * @param list<string> $moods
     * @return list<array{book_id:int,title:string,author:string,price:int,score:float,score_breakdown:array<string,float>}>
     */
    public function recommend(?string $query = null, array $moods = [], int $limit = 3): array
    {
        $moodWeights = [];

        foreach ($moods as $mood) {
            foreach (self::MOOD_MAP[mb_strtolower(trim($mood))] ?? [] as $genre => $weight) {
                $moodWeights[$genre] = ($moodWeights[$genre] ?? 0.0) + $weight;
            }
        }

        $queryVector = [];
        $queryGenres = [];

        if ($query !== null && trim($query) !== '') {
            $tokens = Tokenizer::tokens($query);
            $queryVector = self::tf($tokens);

            foreach ($tokens as $token) {
                $queryGenres[] = $token;
            }
        }

        $results = [];

        foreach ($this->vectors as $bookId => $item) {
            if ($item['available'] <= 0) {
                continue;
            }

            $breakdown = [];

            // 1. Khớp thể loại theo mood
            if ($moodWeights !== []) {
                $moodScore = 0.0;

                foreach ($item['genres'] as $genre) {
                    if (isset($moodWeights[$genre])) {
                        $moodScore += $moodWeights[$genre];
                    }
                }

                $breakdown['mood'] = round(min(1.0, $moodScore), 3);
            }

            // 2. Khớp vector genre với câu truy vấn
            if ($queryVector !== []) {
                $breakdown['content'] = round(Tokenizer::cosine($queryVector, $item['vector']), 3);
            }

            // 3. Cộng điểm rating
            $breakdown['rating'] = round(min(1.0, $item['rating'] / 5.0), 3);

            $score = 0.0;
            $weights = 0.0;

            foreach (['mood' => 0.45, 'content' => 0.4, 'rating' => 0.15] as $key => $weight) {
                if (isset($breakdown[$key])) {
                    $score += $breakdown[$key] * $weight;
                    $weights += $weight;
                }
            }

            if ($weights === 0.0) {
                // Không có tín hiệu nào: xếp theo rating
                $score = $breakdown['rating'];
            } else {
                $score = $score / $weights * (0.6 + 0.4 * ($weights / 1.0));
            }

            $results[] = [
                'book_id' => $bookId,
                'title' => $item['title'],
                'author' => $item['author'],
                'price' => $item['price'],
                'score' => round(min(0.99, $score), 3),
                'score_breakdown' => $breakdown,
            ];
        }

        usort($results, static function (array $a, array $b): int {
            return $b['score'] <=> $a['score'] ?: $a['book_id'] <=> $b['book_id'];
        });

        return array_slice($results, 0, max(1, $limit));
    }

    /** @return array<string,float> */
    private static function tf(array $tokens): array
    {
        $counts = array_count_values($tokens);
        $total = array_sum($counts) ?: 1;
        $vector = [];

        foreach ($counts as $term => $count) {
            $vector[(string) $term] = $count / $total;
        }

        return $vector;
    }

    /** Nạp bow_book_vectors, dựng nếu chưa có (bow:reindex trong CLI) */
    private function loadVectors(): void
    {
        $rows = $this->db->all(
            'SELECT v.book_id, v.genre_vector, v.rating,
                    p.post_title, b.author_name, i.unit_price,
                    COALESCE(i.quantity - i.reserved_quantity, 0) AS available
             FROM bow_book_vectors v
             JOIN pw_posts p ON p.id = v.book_id AND p.post_type = "book"
             LEFT JOIN pw_post_book b ON b.post_id = v.book_id
             LEFT JOIN bow_inventory_items i ON i.book_id = v.book_id'
        );

        foreach ($rows as $row) {
            $genres = $this->books->genresOf((int) $row['book_id']);
            $vector = json_decode((string) $row['genre_vector'], true);
            $vector = is_array($vector) ? $vector : [];

            // Bổ sung token từ tiêu đề + tác giả
            $extra = self::tf(array_merge(
                Tokenizer::tokens((string) $row['post_title']),
                Tokenizer::tokens((string) ($row['author_name'] ?? ''))
            ));

            foreach ($extra as $term => $weight) {
                $vector[$term] = ($vector[$term] ?? 0.0) + $weight;
            }

            foreach ($genres as $genre) {
                $vector[$genre] = ($vector[$genre] ?? 0.0) + 1.0;
            }

            $this->vectors[(int) $row['book_id']] = [
                'genres' => $genres,
                'vector' => $vector,
                'rating' => (float) $row['rating'],
                'price' => (int) ($row['unit_price'] ?? 0),
                'title' => (string) $row['post_title'],
                'author' => (string) ($row['author_name'] ?? ''),
                'available' => (int) $row['available'],
            ];
        }
    }

    /** Dựng lại bow_book_vectors cho toàn bộ sách */
    public function reindex(): int
    {
        $rows = $this->db->all(
            'SELECT p.id, p.post_title, b.author_name, b.rating_avg,
                    COALESCE(i.unit_price, 0) AS unit_price
             FROM pw_posts p
             JOIN pw_post_book b ON b.post_id = p.id
             LEFT JOIN bow_inventory_items i ON i.book_id = p.id
             WHERE p.post_type = "book" AND p.post_status = "publish"'
        );

        $count = 0;

        foreach ($rows as $row) {
            $bookId = (int) $row['id'];
            $genres = $this->books->genresOf($bookId);
            $vector = self::tf(array_merge(
                Tokenizer::tokens((string) $row['post_title']),
                Tokenizer::tokens((string) ($row['author_name'] ?? ''))
            ));

            foreach ($genres as $genre) {
                $vector[$genre] = ($vector[$genre] ?? 0.0) + 1.0;
            }

            $price = (int) $row['unit_price'];
            $rating = (float) $row['rating_avg'];
            $vectorJson = json_encode($vector, JSON_UNESCAPED_UNICODE) ?: '{}';

            $this->db->upsert(
                'bow_book_vectors',
                [
                    'book_id' => $bookId,
                    'genre_vector' => $vectorJson,
                    'price_bucket' => (int) round($price / 10000),
                    'rating' => $rating,
                    'vector_version' => '1.0.0',
                ],
                [
                    'genre_vector' => ':genre_vector',
                    'price_bucket' => (string) (int) round($price / 10000),
                    'rating' => (string) $rating,
                    'vector_version' => ':vector_version',
                ]
            );

            $available = (int) ($this->db->value(
                'SELECT COALESCE(quantity - reserved_quantity, 0) FROM bow_inventory_items WHERE book_id = :id LIMIT 1',
                ['id' => $bookId]
            ) ?? 0);

            $this->vectors[$bookId] = [
                'genres' => $genres,
                'vector' => $vector,
                'rating' => $rating,
                'price' => $price,
                'title' => (string) $row['post_title'],
                'author' => (string) ($row['author_name'] ?? ''),
                'available' => $available,
            ];

            $count++;
        }

        return $count;
    }
}
