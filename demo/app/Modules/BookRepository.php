<?php

declare(strict_types=1);

namespace Bookowl\Demo\Modules;

/**
 * BookRepository — truy vấn post type `book`.
 * Theo specs/architecture.md §6 quy tắc 1: repository riêng, dùng DatabaseInterface
 * trực tiếp, không dùng PostRepository của PrestoCMS. Mọi truy vấn luôn kèm
 * post_type cụ thể (data-models.md §5.11).
 */
final class BookRepository
{
    public function __construct(private \Bookowl\Demo\Db $db)
    {
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first(
            'SELECT p.id, p.post_title, p.post_name, p.post_excerpt, p.post_content, p.compact_meta,
                    b.author_name, b.publisher, b.isbn13, b.pages, b.condition_slug, b.description,
                    b.sample_excerpt, b.rating_avg, b.rating_count, b.sold_count, b.sku,
                    s.shop_name, s.slug AS seller_slug, s.id AS seller_id, s.rating_avg AS seller_rating,
                    i.quantity AS stock_total, i.reserved_quantity AS stock_reserved, i.unit_price
             FROM pw_posts p
             JOIN pw_post_book b ON b.post_id = p.id
             LEFT JOIN bow_sellers s ON s.id = (SELECT seller_id FROM bow_inventory_items
                                                 WHERE book_id = p.id LIMIT 1)
             LEFT JOIN bow_inventory_items i ON i.book_id = p.id
             WHERE p.id = :id AND p.post_type = "book" AND p.post_status = "publish"',
            ['id' => $id]
        );
    }

    /** @return array<string,mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        $id = $this->db->value(
            'SELECT id FROM pw_posts WHERE post_name = :slug AND post_type = "book" LIMIT 1',
            ['slug' => $slug]
        );

        return $id === null ? null : $this->find((int) $id);
    }

    /**
     * Danh sách sách cho search / gợi ý / trang cửa hàng.
     * Mọi truy vấn đều loại sách hết hàng để Recommender không gợi ý sách không mua được.
     *
     * @return list<array<string,mixed>>
     */
    public function search(?string $query = null, int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT p.id, p.post_title, p.post_name, b.author_name, b.publisher, b.isbn13,
                       b.condition_slug, b.rating_avg, b.rating_count, b.description,
                       COALESCE(i.quantity - i.reserved_quantity, 0) AS available
                FROM pw_posts p
                JOIN pw_post_book b ON b.post_id = p.id
                LEFT JOIN bow_inventory_items i ON i.book_id = p.id
                WHERE p.post_type = "book" AND p.post_status = "publish"';

        $params = [];

        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (p.post_title LIKE :q OR b.author_name LIKE :q OR b.isbn13 LIKE :q)';
            $params['q'] = '%' . trim($query) . '%';
        }

        // Lọc tồn kho bằng biểu thức lặp lại thay vì HAVING để tương thích cả hai driver
        $sql .= ' AND COALESCE(i.quantity - i.reserved_quantity, 0) > 0';
        $sql .= ' ORDER BY p.id' . $this->db->limitClause($limit, $offset);

        return $this->db->all($sql, $params);
    }

    /** @return list<array<string,mixed>> */
    public function allForMatching(): array
    {
        return $this->db->all(
            'SELECT p.id, p.post_title, b.author_name, b.isbn13, b.sku, b.condition_slug,
                    COALESCE(i.quantity - i.reserved_quantity, 0) AS available
             FROM pw_posts p
             JOIN pw_post_book b ON b.post_id = p.id
             LEFT JOIN bow_inventory_items i ON i.book_id = p.id
             WHERE p.post_type = "book" AND p.post_status = "publish"'
        );
    }

    /** @return array<string,int> genre => số sách, dùng cho Stories Bar */
    public function genreCounts(): array
    {
        $rows = $this->db->all(
            'SELECT t.slug, t.name, COUNT(tr.post_id) AS total
             FROM pw_terms t
             LEFT JOIN pw_term_relationships tr ON tr.term_id = t.id
             WHERE t.taxonomy = "book_genre"
             GROUP BY t.id, t.slug, t.name
             ORDER BY t.id'
        );

        $result = [];

        foreach ($rows as $row) {
            $result[(string) $row['slug']] = [
                'name' => (string) $row['name'],
                'count' => (int) $row['total'],
            ];
        }

        return $result;
    }

    /** @return list<string> genre slug của một cuốn sách */
    public function genresOf(int $bookId): array
    {
        $rows = $this->db->all(
            'SELECT t.slug FROM pw_terms t
             JOIN pw_term_relationships tr ON tr.term_id = t.id
             WHERE t.taxonomy = "book_genre" AND tr.post_id = :id',
            ['id' => $bookId]
        );

        return array_map(static fn (array $r): string => (string) $r['slug'], $rows);
    }

    public static function conditionLabel(string $slug): string
    {
        return [
            'new' => 'Sách mới 100%',
            'like_new_98' => '98% Likenew',
            'like_new_90' => '90% Likenew',
            'used_good' => 'Đã dùng, tốt',
            'used_fair' => 'Đã dùng, khá',
            'rare' => 'Sưu tầm hiếm',
        ][$slug] ?? 'Sách mới 100%';
    }
}
