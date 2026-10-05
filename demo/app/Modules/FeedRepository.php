<?php

declare(strict_types=1);

namespace Bookowl\Demo\Modules;

use Bookowl\Demo\Db;

/**
 * FeedRepository — bài viết cộng đồng (post type bw_post) + số đếm thủ công
 * trong bow_social_counts (data-models.md §5.3: terms.count của PrestoWorld
 * luôn bằng 0 nên phải đếm tay).
 */
final class FeedRepository
{
    public function __construct(private Db $db)
    {
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function posts(int $page = 1, ?string $genre = null, int $perPage = 5): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $params = [];
        $sql = 'SELECT p.id, p.post_title, p.post_content, p.post_date, p.compact_meta,
                       pp.action_type, pp.category_tag, pp.book_id, pp.media_attachment,
                       u.display_name, u.username, u.avatar_attachment, u.id AS user_id
                FROM pw_posts p
                JOIN pw_post_bw_post pp ON pp.post_id = p.id
                JOIN bow_users u ON u.id = p.post_author
                WHERE p.post_type = "bw_post" AND p.post_status = "publish"';

        if ($genre !== null && $genre !== '') {
            $sql .= ' AND pp.category_tag = :genre';
            $params['genre'] = $genre;
        }

        $sql .= ' ORDER BY p.post_date DESC, p.id DESC' . $this->db->limitClause($perPage, $offset);

        $rows = $this->db->all($sql, $params);

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    public function countPosts(?string $genre = null): int
    {
        $sql = 'SELECT COUNT(*) FROM pw_posts p
                JOIN pw_post_bw_post pp ON pp.post_id = p.id
                WHERE p.post_type = "bw_post" AND p.post_status = "publish"';
        $params = [];

        if ($genre !== null && $genre !== '') {
            $sql .= ' AND pp.category_tag = :genre';
            $params['genre'] = $genre;
        }

        return (int) $this->db->value($sql, $params);
    }

    /** @return list<string> các category_tag đang có trong feed */
    public function activeGenres(int $userId): array
    {
        $rows = $this->db->all(
            'SELECT DISTINCT pp.category_tag FROM pw_posts p
             JOIN pw_post_bw_post pp ON pp.post_id = p.id
             WHERE p.post_type = "bw_post" AND p.post_status = "publish"
               AND pp.category_tag IS NOT NULL
             ORDER BY pp.category_tag'
        );

        return array_map(static fn (array $r): string => (string) $r['category_tag'], $rows);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->first(
            'SELECT p.id, p.post_title, p.post_content, p.post_date, p.compact_meta,
                    pp.action_type, pp.category_tag, pp.book_id, pp.media_attachment,
                    u.display_name, u.username, u.avatar_attachment, u.id AS user_id
             FROM pw_posts p
             JOIN pw_post_bw_post pp ON pp.post_id = p.id
             JOIN bow_users u ON u.id = p.post_author
             WHERE p.id = :id AND p.post_type = "bw_post"',
            ['id' => $id]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Bật/tắt reaction (like / save). Trả về trạng thái mới + số đếm.
     *
     * @return array{active:bool,count:int}
     */
    public function toggleReaction(string $objectType, int $objectId, int $userId, string $kind): array
    {
        $existing = $this->db->first(
            'SELECT object_type FROM bow_reactions
             WHERE object_type = :t AND object_id = :id AND user_id = :u AND kind = :k',
            ['t' => $objectType, 'id' => $objectId, 'u' => $userId, 'k' => $kind]
        );

        if ($existing !== null) {
            $this->db->run(
                'DELETE FROM bow_reactions
                 WHERE object_type = :t AND object_id = :id AND user_id = :u AND kind = :k',
                ['t' => $objectType, 'id' => $objectId, 'u' => $userId, 'k' => $kind]
            );
            $active = false;
        } else {
            $this->db->insert('bow_reactions', [
                'object_type' => $objectType,
                'object_id' => $objectId,
                'user_id' => $userId,
                'kind' => $kind,
            ]);
            $active = true;
        }

        $this->syncCount($objectType, $objectId, $kind);
        $count = $this->metric($objectType, $objectId, $kind === 'like' ? 'likes' : 'saves');

        return ['active' => $active, 'count' => $count];
    }

    public function reactionState(string $objectType, int $objectId, int $userId): array
    {
        $out = [];

        foreach (['like' => 'likes', 'save' => 'saves'] as $kind => $metric) {
            $row = $this->db->first(
                'SELECT COUNT(*) AS total FROM bow_reactions
                 WHERE object_type = :t AND object_id = :id AND user_id = :u AND kind = :k',
                ['t' => $objectType, 'id' => $objectId, 'u' => $userId, 'k' => $kind]
            );

            $out[$kind] = [
                'active' => (int) ($row['total'] ?? 0) > 0,
                'count' => $this->metric($objectType, $objectId, $metric),
            ];
        }

        return $out;
    }

    public function metric(string $objectType, int $objectId, string $metric): int
    {
        return (int) $this->db->value(
            'SELECT value FROM bow_social_counts
             WHERE object_type = :t AND object_id = :id AND metric = :m',
            ['t' => $objectType, 'id' => $objectId, 'm' => $metric]
        );
    }

    /** @return list<array<string,mixed>> */
    public function comments(string $objectType, int $objectId, int $limit = 20): array
    {
        return $this->db->all(
            'SELECT c.id, c.body, c.like_count, c.created_at, u.display_name, u.username
             FROM bow_comments c
             JOIN bow_users u ON u.id = c.user_id
             WHERE c.object_type = :t AND c.object_id = :id AND c.status = "approved"
             ORDER BY c.id DESC' . $this->db->limitClause($limit),
            ['t' => $objectType, 'id' => $objectId]
        );
    }

    public function addComment(string $objectType, int $objectId, int $userId, string $body): int
    {
        $id = $this->db->insert('bow_comments', [
            'object_type' => $objectType,
            'object_id' => $objectId,
            'user_id' => $userId,
            'body' => $body,
        ]);

        $this->db->upsert(
            'bow_social_counts',
            ['object_type' => $objectType, 'object_id' => $objectId, 'metric' => 'comments', 'value' => 1],
            ['value' => 'value + 1']
        );

        return $id;
    }

    private function syncCount(string $objectType, int $objectId, string $kind): void
    {
        $metric = $kind === 'like' ? 'likes' : 'saves';
        $total = (int) $this->db->value(
            'SELECT COUNT(*) FROM bow_reactions
             WHERE object_type = :t AND object_id = :id AND kind = :k',
            ['t' => $objectType, 'id' => $objectId, 'k' => $kind]
        );

        $this->db->upsert(
            'bow_social_counts',
            ['object_type' => $objectType, 'object_id' => $objectId, 'metric' => $metric, 'value' => $total],
            ['value' => (string) $total]
        );
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function hydrate(array $row): array
    {
        $postId = (int) $row['id'];
        $meta = $row['compact_meta'] !== null ? (json_decode((string) $row['compact_meta'], true) ?: []) : [];
        $bookId = $row['book_id'] !== null ? (int) $row['book_id'] : null;

        return [
            'id' => $postId,
            'author' => [
                'name' => (string) $row['display_name'],
                'username' => (string) $row['username'],
            ],
            'created_at' => (string) $row['post_date'],
            'content' => (string) $row['post_content'],
            'has_image' => ($row['media_attachment'] !== null) || !empty($meta['has_image']),
            'action_type' => (string) $row['action_type'],
            'category_tag' => $row['category_tag'] !== null ? (string) $row['category_tag'] : null,
            'book' => $bookId !== null ? $this->bookCard($bookId) : null,
            'stats' => [
                'likes' => $this->metric('post', $postId, 'likes'),
                'comments' => $this->metric('post', $postId, 'comments'),
                'saves' => $this->metric('post', $postId, 'saves'),
                'is_liked' => false,
                'is_saved' => false,
            ],
        ];
    }

    /** @return array<string,mixed>|null */
    public function bookCard(int $bookId): ?array
    {
        $row = $this->db->first(
            'SELECT p.id, p.post_title, p.post_name, b.author_name, b.condition_slug,
                    COALESCE(i.quantity - i.reserved_quantity, 0) AS available,
                    COALESCE(i.unit_price, b.sold_count * 0) AS price,
                    s.shop_name
             FROM pw_posts p
             JOIN pw_post_book b ON b.post_id = p.id
             LEFT JOIN bow_inventory_items i ON i.book_id = p.id
             LEFT JOIN bow_sellers s ON s.id = i.seller_id
             WHERE p.id = :id AND p.post_type = "book"',
            ['id' => $bookId]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'title' => (string) $row['post_title'],
            'slug' => (string) $row['post_name'],
            'author' => (string) $row['author_name'],
            'price' => (int) $row['price'],
            'condition' => BookRepository::conditionLabel((string) $row['condition_slug']),
            'available' => (int) $row['available'],
            'seller' => $row['shop_name'] !== null ? (string) $row['shop_name'] : 'Bookowl',
        ];
    }
}
