<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\Schema\PostRepository;

/**
 * Data provider for the BookOwl SSR frontend.
 *
 * Feed content comes from the database when posts are available; otherwise
 * it falls back to the demo content ported from bookowl-nest's mock data.
 */
final class FeedDataProvider
{
    /** Placeholder cover when a book has no image of its own. */
    private const FALLBACK_BOOK_COVER = 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300';

    /**
     * Per-request stat cache keyed by current user ID.
     * @var array<string, list<array{icon: string, label: string, value: string, href: string}>>
     */
    private static array $statsCache = [];

    /**
     * Per-request stories cache keyed by current user ID.
     * @var array<string, list<array{id: string, name: string, avatar: string}>>
     */
    private static array $storiesCache = [];

    /**
     * Distinct shop IDs for interleaved book blocks (null = not loaded yet).
     * @var list<string>|null
     */
    private static ?array $blockShops = null;

    public function __construct(
        private readonly ?PostRepository $posts = null,
        private readonly ?DatabaseInterface $db = null,
        private readonly ?BookshelfDataProvider $shelf = null,
        private readonly ?CartRepository $cart = null,
    ) {
    }

    /**
     * Home page feed data.
     *
     * @param string|null $feed Feed mode: null/'all' = global feed,
     *                          'following' = posts from users the reader follows.
     *
     * @return array{
     *     greeting: string,
     *     stats: list<array{icon: string, label: string, value: string, href: string}>,
     *     categories: list<string>,
     *     hashtags: list<string>,
     *     stories: list<array{id: string, name: string, avatar: string}>,
     *     hotBooks: list<array{id: string, title: string, author: string, price: int, image: string}>,
     *     events: list<array{id: string, title: string, date: string}>,
     *     featuredBooks: list<array{title: string, author: string, price: int, image: string}>,
     *     posts: list<array<string, mixed>>,
     *     feed: string,
     *     notificationCount: int,
     *     cartCount: int,
     *     currentUser: array{id: string, name: string, avatar: string},
     * }
     */
    public function home(?string $feed = null): array
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $demo = $this->demoHome();

        $categories = $this->queryCategories($prefix);
        $hashtags = $this->queryHashtags($prefix);
        $hotBooks = $this->queryHotBooks($prefix);
        $events = $this->queryEvents($prefix);
        $notificationCount = $this->queryNotificationCount($prefix);
        $cartCount = $this->queryCartCount($prefix);
        $currentUser = $this->queryCurrentUser($prefix);

        $stats = $this->queryStats($currentUser['id'], $prefix);
        $stories = $this->queryFollowedStories($currentUser['id'], $prefix);
        $featuredBooks = $this->queryFeaturedBooks($prefix);

        // "Theo dõi" feed: restrict the home posts to users the reader follows.
        $feed = $feed === 'following' ? 'following' : 'all';
        $followingIds = null;
        if ($feed === 'following') {
            $followingIds = ($currentUser['id'] !== '' && $this->db !== null && $this->db->hasTable($prefix . 'user_follows'))
                ? $this->queryFollowedUserIds($currentUser['id'], $prefix)
                : [];
        }

        // Community feed with "Sách Mới & Nổi Bật" blocks interleaved after
        // every 4th post. feedOffset counts RAW posts only — the CSR client
        // advances its pagination cursor by post count, blocks are extra.
        $posts = $this->feedWithBlocks(8, 0, $followingIds);
        $feedOffset = count(array_filter(
            $posts,
            static fn (array $post): bool => ($post['type'] ?? '') !== 'books_block',
        ));

        return [
            'greeting' => $currentUser['name'] !== ''
                ? $this->greetingByTime() . ', ' . $currentUser['name'] . '!'
                : $demo['greeting'],
            'stats' => $stats,
            'categories' => $categories !== [] ? $categories : $demo['categories'],
            'hashtags' => $hashtags !== [] ? $hashtags : $demo['hashtags'],
            'stories' => $stories,
            'hotBooks' => $hotBooks !== [] ? $hotBooks : $demo['hotBooks'],
            'events' => $events !== [] ? $events : $demo['events'],
            'featuredBooks' => $featuredBooks !== [] ? $featuredBooks : $demo['featuredBooks'],
            'posts' => $posts,
            'feed' => $feed,
            'feedOffset' => $feedOffset,
            'notificationCount' => $notificationCount,
            'cartCount' => $cartCount,
            'currentUser' => $currentUser,
        ];
    }

    /**
     * IDs of users the current reader follows (from pw_user_follows).
     * Returns an empty list for guests or when the follows table is absent.
     *
     * @return list<string>
     */
    public function currentFollowingIds(): array
    {
        if ($this->db === null) {
            return [];
        }

        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        if (!$this->db->hasTable($prefix . 'user_follows')) {
            return [];
        }

        $currentUser = $this->queryCurrentUser($prefix);
        $userId = (string) ($currentUser['id'] ?? '');

        return $userId !== '' ? $this->queryFollowedUserIds($userId, $prefix) : [];
    }

    /**
     * Community feed posts (DB when available, demo content otherwise).
     * Uses bow_social_posts (single feed table) mapped to feed shape.
     *
     * When $followingIds is not null the feed is restricted to posts authored
     * by those users (the "Theo dõi" feed) and the global demo/db fallbacks
     * are skipped so an empty following list yields an empty feed.
     *
     * When $authorId is not null the feed is restricted to that author's
     * posts only (author profile page); the bow_posts fallback is skipped
     * and demo posts are filtered by author id instead.
     *
     * @param list<string>|null $followingIds
     * @return list<array<string, mixed>>
     */
    public function feed(int $limit = 3, int $offset = 0, ?array $followingIds = null, ?string $authorId = null): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $social = $this->socialFeedPosts($limit, $offset, $followingIds, $authorId);
        if ($authorId !== null) {
            if ($social !== [] || $offset > 0) {
                return $social;
            }

            return array_slice($this->demoPostsByAuthor($authorId), $offset, $limit);
        }
        if ($followingIds !== null) {
            return $social;
        }
        if ($social !== [] || $offset > 0) {
            return $social;
        }

        $dbPosts = $this->databasePosts($limit, $offset);
        if ($dbPosts !== [] || $offset > 0) {
            return $dbPosts;
        }

        return array_slice($this->demoPosts(), $offset, $limit);
    }

    /**
     * Demo posts authored by the given author id.
     *
     * @return list<array<string, mixed>>
     */
    private function demoPostsByAuthor(string $authorId): array
    {
        return array_values(array_filter(
            $this->demoPosts(),
            static function (array $post) use ($authorId): bool {
                $author = is_array($post['author'] ?? null) ? $post['author'] : [];

                return isset($author['id']) && (string) $author['id'] === $authorId;
            },
        ));
    }

    /**
     * Community feed with "Sách Mới & Nổi Bật" book blocks interleaved.
     *
     * A 3-card book block is inserted after every 4th post of the GLOBAL
     * feed (block after global index g when g % 4 === 3), so the SSR first
     * page and each CSR "load more" page agree on block positions without
     * any shared state. Blocks never count towards $limit/$offset — those
     * paginate raw posts only (callers advance by the returned post count).
     *
     * Book sources rotate server-side: each block index pulls from a
     * different shop (product_masters.business_id). No shop name is shown.
     *
     * When $followingIds is not null (the "Theo dõi" feed) or $authorId is
     * not null (author profile feed) the interleaved global book blocks are
     * skipped — those feeds only carry their own users' posts.
     *
     * @param list<string>|null $followingIds
     * @return list<array<string, mixed>> posts with 'books_block' items mixed in
     */
    public function feedWithBlocks(int $limit = 8, int $offset = 0, ?array $followingIds = null, ?string $authorId = null): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $posts = $this->feed($limit, $offset, $followingIds, $authorId);
        if ($posts === []) {
            return [];
        }

        if ($followingIds !== null || $authorId !== null) {
            return $posts;
        }

        $items = [];
        $blockCount = 0;
        foreach ($posts as $i => $post) {
            $items[] = $post;
            $globalIndex = $offset + $i;
            if ($globalIndex % 4 === 3) {
                $items[] = $this->makeBooksBlock($globalIndex);
                $blockCount++;
            }
            if ($globalIndex % 8 === 7) {
                $passing = $this->makePassingBlock($globalIndex);
                if ($passing !== null) {
                    $items[] = $passing;
                }
            }
        }

        // Short last page (fewer posts than $limit) with no block yet — still
        // introduce products once so every feed tail carries a book block.
        if ($blockCount === 0 && count($posts) < $limit) {
            $items[] = $this->makeBooksBlock($offset + count($posts) - 1);
        }

        return $items;
    }

    /**
     * One interleaved block item: title + 3 books of a rotating shop.
     *
     * @return array{id: string, type: string, title: string, books: list<array<string, mixed>>}
     */
    private function makeBooksBlock(int $globalIndex): array
    {
        return [
            'id' => 'books-block-' . $globalIndex,
            'type' => 'books_block',
            'title' => 'Sách Mới & Nổi Bật',
            'books' => $this->bookBlockBooks(intdiv($globalIndex, 4)),
        ];
    }

    /**
     * Interleaved "Sách bán lại" block: up to 3 random books currently
     * listed for resell, in the same 3-card grid as the new-books block.
     * Skipped when the shelf provider is unavailable or no book is listed.
     *
     * @return array{id: string, type: string, title: string, books: list<array<string, mixed>>}|null
     */
    private function makePassingBlock(int $globalIndex): ?array
    {
        if ($this->shelf === null) {
            return null;
        }

        $books = [];
        foreach ($this->shelf->passingFeed(3) as $book) {
            $books[] = [
                'title' => (string) ($book['title'] ?? ''),
                'author' => (string) ($book['author'] ?? ''),
                'price' => (int) ($book['passPrice'] ?? $book['price'] ?? 0),
                'image' => (string) ($book['cover'] ?? ''),
                'slug' => (string) ($book['slug'] ?? ''),
                'token' => (string) ($book['token'] ?? ''),
                'condition' => (string) ($book['condition'] ?? 'used'),
            ];
        }

        if ($books === []) {
            return null;
        }

        return [
            'id' => 'passing-block-' . $globalIndex,
            'type' => 'passing_block',
            'title' => 'Sách bán lại',
            'books' => $books,
        ];
    }

    /**
     * Books for one block: 3 books of a single shop, shops rotating by block
     * index (product_masters.business_id). Falls back to the global featured
     * list, then to demo content, when shop data is unavailable.
     *
     * Data realities handled here: product status may be 'publish' or
     * 'active' depending on the import pipeline, and channel_products can
     * be empty (price then falls back to the standard default), so neither
     * is used as a hard SQL filter.
     *
     * @return list<array{id: string, title: string, author: string, price: int, image: string}>
     */
    private function bookBlockBooks(int $blockIndex): array
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $mastersTable = $prefix . 'product_masters';
        $channelTable = $prefix . 'channel_products';

        if ($this->db !== null) {
            try {
                if ($this->db->hasTable($mastersTable)) {
                    $shops = $this->blockShops($mastersTable);

                    if ($shops !== []) {
                        $hasChannel = $this->db->hasTable($channelTable);
                        $books = [];
                        $seen = [];
                        // Walk shops starting at the rotating one so a block
                        // prefers one shop but can borrow neighbours when it
                        // has fewer than 3 published products.
                        for ($step = 0; $step < count($shops) && count($books) < 3; $step++) {
                            $shop = $shops[($blockIndex + $step) % count($shops)];

                            $columns = ['pm.id', 'pm.slug', 'pm.title', 'pm.authors', 'pm.cover_image', 'pm.status'];
                            if ($hasChannel) {
                                $columns[] = 'cp.sale_price';
                            }
                            $query = $this->db->select(...$columns)
                                ->from($mastersTable . ' as pm');
                            if ($hasChannel) {
                                // Cycle: leftJoin(table, alias) + on(col, col).
                                $query = $query
                                    ->leftJoin($channelTable, 'cp')
                                    ->on('cp.master_id', 'pm.id');
                            }
                            $rows = $query
                                ->where('pm.business_id', $shop)
                                ->orderBy('pm.created_at', 'DESC')
                                ->orderBy('pm.id', 'DESC')
                                ->limit(50)
                                ->fetchAll();

                            $pool = [];
                            foreach ($rows as $row) {
                                if (in_array((string) ($row['status'] ?? ''), ['publish', 'active'], true)) {
                                    $pool[] = $row;
                                }
                            }
                            if ($pool === []) {
                                continue;
                            }

                            // Window that shifts with the block index so two
                            // blocks of the SAME shop still show different
                            // books (wraps around when the pool is small).
                            $start = ($blockIndex * 3) % count($pool);
                            for ($i = 0; $i < count($pool) && count($books) < 3; $i++) {
                                $row = $pool[($start + $i) % count($pool)];
                                $key = (string) ($row['id'] ?? ($row['title'] ?? ''));
                                if ($key === '' || isset($seen[$key])) {
                                    continue;
                                }
                                $seen[$key] = true;
                                $books[] = $this->mapMasterRow($row);
                            }
                        }

                        if ($books !== []) {
                            return $books;
                        }
                    }
                }
            } catch (\Throwable $e) {
                error_log('[feed-books-block] bookBlockBooks: ' . $e->getMessage());
                // Fall through to the global/demo lists below.
            }
        }

        return $this->blockFallbackBooks($prefix);
    }

    /**
     * Distinct shop IDs (business_id) of publishable products, cached per
     * request — several blocks share this list on one feed page.
     *
     * @return list<string>
     */
    private function blockShops(string $mastersTable): array
    {
        if (self::$blockShops !== null) {
            return self::$blockShops;
        }

        $shops = [];
        try {
            $rows = $this->db->select('business_id', 'status')
                ->from($mastersTable)
                ->limit(1000)
                ->fetchAll();
            foreach ($rows as $row) {
                if (!in_array((string) ($row['status'] ?? ''), ['publish', 'active'], true)) {
                    continue;
                }
                $businessId = trim((string) ($row['business_id'] ?? ''));
                if ($businessId !== '' && !in_array($businessId, $shops, true)) {
                    $shops[] = $businessId;
                }
            }
        } catch (\Throwable) {
            $shops = [];
        }

        self::$blockShops = $shops;

        return $shops;
    }

    /**
     * Global featured list (or demo content) used when no shop data exists.
     *
     * @return list<array{id: string, title: string, author: string, price: int, image: string}>
     */
    private function blockFallbackBooks(string $prefix): array
    {
        $books = array_slice($this->queryFeaturedBooks($prefix), 0, 3);
        if ($books !== []) {
            return $books;
        }

        return array_slice($this->demoHome()['featuredBooks'] ?? [], 0, 3);
    }

    /**
     * Map a product_masters (+ channel_products) row to a feed book card.
     *
     * @param array<string, mixed> $row
     * @return array{id: string, title: string, author: string, price: int, image: string}
     */
    private function mapMasterRow(array $row): array
    {
        $authors = (string) ($row['authors'] ?? '');
        $author = 'Tác giả';
        if ($authors !== '') {
            $decoded = json_decode($authors, true);
            if (is_array($decoded) && isset($decoded[0])) {
                $author = (string) $decoded[0];
            }
        }

        $price = (int) ($row['sale_price'] ?? 0);
        if ($price === 0) {
            $price = 169000;
        }

        $image = (string) ($row['cover_image'] ?? '');
        if ($image === '') {
            $image = 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400';
        }

        return [
            'id' => 'bk-' . (string) ($row['id'] ?? md5((string) ($row['title'] ?? ''))),
            'slug' => (string) ($row['slug'] ?? ''),
            'title' => (string) ($row['title'] ?? 'Sách mới'),
            'author' => $author,
            'price' => $price,
            'image' => $image,
        ];
    }

    /**
     * Search results (DB when available, demo content otherwise).
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query, int $limit = 10): array
    {
        $dbPosts = [];

        if ($query !== '' && $this->posts !== null) {
            try {
                $dbPosts = $this->mapDatabasePosts(
                    $this->posts->find([
                        'post_type' => 'post',
                        'status' => 'publish',
                        'search' => $query,
                        'per_page' => $limit,
                    ]),
                );
            } catch (\Throwable) {
                $dbPosts = [];
            }
        }

        if ($dbPosts !== []) {
            return $dbPosts;
        }

        if ($query === '') {
            return array_slice($this->demoPosts(), 0, $limit);
        }

        $needle = mb_strtolower($query);

        return array_values(array_filter(
            $this->demoPosts(),
            static function (array $post) use ($needle): bool {
                $haystack = mb_strtolower((string) ($post['content'] ?? ''));
                $bookCard = $post['bookCard'] ?? null;
                $title = is_array($bookCard) ? mb_strtolower((string) ($bookCard['title'] ?? '')) : '';

                return str_contains($haystack, $needle) || str_contains($title, $needle);
            },
        ));
    }

    /**
     * Find a single status post by its ID.
     * Checks the DB social_posts table first, then falls back to demo posts.
     *
     * @return array<string, mixed>|null
     */
    public function findStatus(string $id): ?array
    {
        // 1. Try database social_posts
        if ($this->db !== null) {
            $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
            $table = $prefix . 'social_posts';
            try {
                if ($this->db->hasTable($table)) {
                    // Ưu tiên UUID PK, fallback external_id, rồi legacy numeric id
                    $row = false;

                    if (\PrestoWorld\Core\Uuid::is($id)) {
                        $row = $this->db->select('*')
                            ->from($table)
                            ->where('id', $id)
                            ->run()
                            ->fetch();
                    }

                    if (!is_array($row) || empty($row)) {
                        $row = $this->db->select('*')
                            ->from($table)
                            ->where('external_id', $id)
                            ->run()
                            ->fetch();
                    }

                    if (!is_array($row) || empty($row)) {
                        // Fallback: legacy numeric id column
                        if (is_numeric($id)) {
                            $row = $this->db->select('*')
                                ->from($table)
                                ->where('id', $id)
                                ->run()
                                ->fetch();
                        }
                    }

                    if (is_array($row) && !empty($row)) {
                        return $this->mapSocialPostRow($row);
                    }
                }
            } catch (\Throwable) {
                // fall through to demo
            }
        }

        // 2. Fall back to demo posts
        foreach ($this->demoPosts() as $post) {
            if (isset($post['id']) && (string) $post['id'] === $id) {
                return $post;
            }
        }

        return null;
    }

    /**
     * Fetch comments for a given status post ID.
     * Returns DB comments when available, otherwise returns demo comments.
     *
     * @return list<array<string, mixed>>
     */
    public function commentsForStatus(string $id): array
    {
        if ($this->db !== null) {
            $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
            $table = $prefix . 'social_comments';
            try {
                if ($this->db->hasTable($table)) {
                    // comments lưu theo post_external_id — resolve external_id từ UUID PK trước.
                    $postExternalIds = [$id];
                    $post = $this->findStatus($id);
                    if ($post !== null && isset($post['external_id']) && $post['external_id'] !== '') {
                        $postExternalIds[] = (string) $post['external_id'];
                    }
                    $postExternalIds = array_values(array_unique($postExternalIds));

                    $rows = $this->db->select('*')
                        ->from($table)
                        ->where('post_external_id', 'IN', $postExternalIds)
                        ->where('status', 'published')
                        ->orderBy('created_at', 'ASC')
                        ->limit(50)
                        ->fetchAll();

                    $comments = [];
                    foreach ($rows as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $createdAt = $row['created_at'] ?? null;
                        if (is_numeric($createdAt)) {
                            $createdAt = date('c', (int) $createdAt);
                        }
                        $comments[] = [
                            'id' => (string) ($row['id'] ?? ('c-' . count($comments))),
                            'content' => (string) ($row['content'] ?? ''),
                            'timeAgo' => $this->timeAgo((string) $createdAt),
                            'author' => [
                                'id' => (string) ($row['user_id'] ?? ''),
                                'name' => (string) ($row['user_name'] ?? 'Bạn đọc'),
                                'avatar' => (string) ($row['user_avatar'] ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150'),
                            ],
                        ];
                    }

                    if ($comments !== []) {
                        return $comments;
                    }
                }
            } catch (\Throwable) {
                // fall through to demo
            }
        }

        // Demo comments — only returned when the ID matches a demo post
        if (in_array($id, ['post-1', 'post-2', 'post-3'], true)) {
            return $this->demoComments($id);
        }

        return [];
    }

    /**
     * Map a single bow_social_posts DB row to the feed post shape.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapSocialPostRow(array $row): array
    {
        $content = (string) ($row['content'] ?? '');
        $payload = is_string($row['payload'] ?? null) ? json_decode((string) $row['payload'], true) : ($row['payload'] ?? null);
        if (!is_array($payload)) {
            $payload = [];
        }
        $images = is_string($row['images'] ?? null) ? json_decode((string) $row['images'], true) : ($row['images'] ?? null);
        if (!is_array($images)) {
            $images = [];
        }
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $bookRef = $this->extractBookReference($payload, $images, $prefix);
        $bookCard = $bookRef;
        if ($bookCard === null && !empty($payload['book_title'])) {
            $bookCard = [
                'title' => (string) ($payload['book_title'] ?? ''),
                'author' => (string) ($payload['book_author'] ?? ''),
                'price' => (int) ($payload['book_price'] ?? 0),
                'image' => (string) ($images[0] ?? ($payload['book_image'] ?? 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400')),
            ];
        }
        $createdAt = $row['created_at'] ?? null;
        if (is_numeric($createdAt)) {
            $createdAt = date('c', (int) $createdAt);
        }

        $bookId = !empty($row['book_id']) ? (string) $row['book_id'] : '';

        return [
            'id' => $this->feedPostId($row),
            'external_id' => (string) ($row['external_id'] ?? ''),
            'type' => (string) ($row['type'] ?? 'status'),
            'book_id' => $bookId !== '' ? $bookId : null,
            'book' => $this->resolveBook($bookId, $payload, $images),
            'author' => [
                'id' => (string) ($row['user_id'] ?? ''),
                'name' => (string) ($row['user_name'] ?? 'Độc giả BookOwl'),
                'avatar' => (string) ($row['user_avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150'),
                'verified' => in_array((string) ($row['user_name'] ?? ''), ['Sách & Cuộc Sống', 'CLB Đọc Sách Nhã Nam', 'Quán Sách Tri Thức', 'BookOwl'], true),
                'badge' => $payload['badge'] ?? '',
            ],
            'timeAgo' => $this->timeAgo((string) $createdAt),
            'content' => $content,
            'rawContent' => $row['content'] ?? $content,
            'book' => $bookRef,
            'bookCard' => $bookCard,
            'quote_author' => (string) ($payload['quote_author'] ?? ''),
            'images' => $images,
            'media_url' => $row['media_url'] ?? null,
            'embed_url' => $row['embed_url'] ?? null,
            'thumbnail_url' => $row['thumbnail_url'] ?? ($images[0] ?? null),
            'payload' => $payload,
            'stats' => [
                'likes' => (int) ($row['like_count'] ?? 0),
                'commentsCount' => (int) ($row['comment_count'] ?? 0),
                'shares' => (int) ($row['share_count'] ?? 0),
                'isLiked' => false,
                'isSaved' => false,
            ],
        ];
    }

    /**
     * Resolve book cho một post: ưu tiên reference thật từ cột book_id (DB),
     * fallback sang payload (book object / book_id / book_title inline).
     *
     * @param array<string, mixed> $payload
     * @param list<string> $images
     * @return array{id: string, title: string, author: string, image: string, price: int, page: ?string, url: string}|null
     */
    private function resolveBook(string $bookId, array $payload, array $images): ?array
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';

        if ($bookId !== '') {
            $dbBook = $this->queryBookById($bookId, $prefix);
            if ($dbBook !== null) {
                if (isset($payload['book_page'])) {
                    $dbBook['page'] = (string) $payload['book_page'];
                } elseif (isset($payload['page'])) {
                    $dbBook['page'] = (string) $payload['page'];
                }

                return $dbBook;
            }
        }

        return $this->extractBookReference($payload, $images, $prefix);
    }

    /**
     * Feed post ID: Ưu tiên UUID PK. Không bao giờ lộ integer nội bộ —
     * bản ghi legacy (id numeric) fallback sang external_id (business key),
     * thiếu external_id thì derive UUID v5 ổn định từ id cũ.
     */
    private function feedPostId(array $row): string
    {
        $id = (string) ($row['id'] ?? '');
        if ($id !== '' && !is_numeric($id)) {
            // Đã là UUID (PK mới) — dùng luôn.
            return $id;
        }

        $externalId = (string) ($row['external_id'] ?? '');
        if ($externalId !== '') {
            return $externalId;
        }

        // Legacy integer id, không external_id: derive UUID v5 ổn định.
        return \PrestoWorld\Core\Uuid::v5(
            \PrestoWorld\Core\Uuid::NS_URL,
            'bow_social_posts:' . ($id !== '' ? $id : '0'),
        );
    }

    /**
     * Demo comments for seeded demo posts.
     *
     * @return list<array<string, mixed>>
     */
    private function demoComments(string $postId): array
    {
        $bank = [
            'post-1' => [
                [
                    'id' => 'c-1-1',
                    'content' => 'Cuốn này mình đọc xong thật sự bị ám ảnh. Đặng Hoàng Giang viết rất sâu sắc và đầy thấu cảm.',
                    'timeAgo' => '15 phút trước',
                    'author' => [
                        'name' => 'Minh Anh',
                        'avatar' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&q=80&w=150',
                    ],
                ],
                [
                    'id' => 'c-1-2',
                    'content' => 'Mình cũng đã đọc và chia sẻ với nhiều bạn bè. Rất đáng đọc cho ai đang trải qua giai đoạn khó khăn.',
                    'timeAgo' => '8 phút trước',
                    'author' => [
                        'name' => 'Thanh Hương',
                        'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150',
                    ],
                ],
            ],
            'post-2' => [
                [
                    'id' => 'c-2-1',
                    'content' => 'Bộ HP bìa cứng Minh Long đẹp lắm! Giá bao nhiêu vậy shop?',
                    'timeAgo' => '50 phút trước',
                    'author' => [
                        'name' => 'Hoàng Nam',
                        'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
                    ],
                ],
            ],
            'post-3' => [
                [
                    'id' => 'c-3-1',
                    'content' => 'Thầy Minh Niệm viết hay lắm. Mình đã đọc và thực hành được nhiều điều.',
                    'timeAgo' => '1 giờ trước',
                    'author' => [
                        'name' => 'Lan Anh',
                        'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=150',
                    ],
                ],
                [
                    'id' => 'c-3-2',
                    'content' => 'CLB có thể cho mình xin link đăng ký tham gia buổi giao lưu không ạ?',
                    'timeAgo' => '45 phút trước',
                    'author' => [
                        'name' => 'Văn Đức',
                        'avatar' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&q=80&w=150',
                    ],
                ],
            ],
        ];

        return $bank[$postId] ?? [];
    }

    /**
     * Fetch published posts from the database.
     *
     * @return list<array<string, mixed>>
     */
    private function databasePosts(int $limit, int $offset = 0): array
    {
        if ($this->posts === null) {
            return [];
        }

        try {
            $rows = $this->posts->find([
                'post_type' => 'post',
                'status' => 'publish',
                'per_page' => $limit,
                'offset' => $offset,
            ]);
        } catch (\Throwable) {
            return [];
        }

        return $this->mapDatabasePosts($rows);
    }

    /**
     * @param array<mixed> $rows
     * @return list<array<string, mixed>>
     */
    private function mapDatabasePosts(array $rows): array
    {
        $posts = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $title = (string) ($row['title'] ?? '');
            $content = strip_tags((string) ($row['content'] ?? ''));

            if ($title === '' && $content === '') {
                continue;
            }

            $posts[] = [
                'id' => 'post-' . (string) ($row['id'] ?? count($posts)),
                'author' => [
                    'id' => (string) ($row['user_id'] ?? ''),
                    'name' => (string) ($row['author_name'] ?? 'Độc giả BookOwl'),
                    'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
                    'verified' => false,
                    'badge' => '',
                ],
                'timeAgo' => $this->timeAgo((string) ($row['created_at'] ?? '')),
                'content' => $title !== '' && $content === '' ? $title : $content,
                'bookCard' => null,
                'stats' => [
                    'likes' => (int) ($row['like_count'] ?? 0),
                    'commentsCount' => (int) ($row['comment_count'] ?? 0),
                    'shares' => 0,
                    'isLiked' => false,
                    'isSaved' => false,
                ],
            ];
        }

        return $posts;
    }

    /**
     * Demo community posts ported from bookowl-nest mockData.ts.
     *
     * @return list<array<string, mixed>>
     */
    private function demoPosts(): array
    {
        return [
            [
                'id' => 'post-1',
                'author' => [
                    'id' => 'author-1',
                    'name' => 'Quán Sách Tri Thức',
                    'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
                    'verified' => true,
                    'badge' => 'Nhà sách uy tín',
                ],
                'timeAgo' => '20 phút trước',
                'content' => 'Tâm lý học người Việt & Hành trình chữa lành sâu sắc: "Đại Dương Đen" - Cuốn sách mở ra góc nhìn đầy thấu cảm về thế giới nội tâm của người trẻ 📖✨',
                'bookCard' => [
                    'title' => 'Đại Dương Đen - Những Câu Chuyện Về Trầm Cảm',
                    'author' => 'Đặng Hoàng Giang',
                    'price' => 125000,
                    'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300',
                ],
                'stats' => [
                    'likes' => 128,
                    'commentsCount' => 32,
                    'shares' => 5,
                    'isLiked' => false,
                    'isSaved' => false,
                ],
            ],
            [
                'id' => 'post-2',
                'author' => [
                    'id' => 'author-2',
                    'name' => 'Tiệm Sách Cũ BookHub',
                    'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150',
                    'verified' => false,
                    'badge' => 'Chợ sách cũ',
                ],
                'timeAgo' => '1 giờ trước',
                'content' => 'Thanh lý trọn bộ Harry Potter bản bìa cứng Minh Long mới 98%, bọc nylon bảo quản kỹ càng - Siêu phẩm cho bạn nào mê sưu tầm ⚡🧙‍♂️',
                'bookCard' => [
                    'title' => 'Harry Potter Trọn Bộ 7 Tập (Bìa Cứng Cũ 98%)',
                    'author' => 'J.K. Rowling',
                    'price' => 350000,
                    'image' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300',
                ],
                'stats' => [
                    'likes' => 89,
                    'commentsCount' => 15,
                    'shares' => 8,
                    'isLiked' => true,
                    'isSaved' => false,
                ],
            ],
            [
                'id' => 'post-3',
                'author' => [
                    'id' => 'author-3',
                    'name' => 'CLB Đọc Sách Nhã Nam',
                    'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=150',
                    'verified' => true,
                    'badge' => 'CLB Chính thức',
                ],
                'timeAgo' => '2 giờ trước',
                'content' => 'Xu hướng sách tâm lý & kỹ năng sống hot nhất 2026 🧘‍♀️✨ Buổi giao lưu tác giả & thảo luận cuốn "Hiểu Về Trái Tim" tuần này tại BookHub Cafe!',
                'bookCard' => [
                    'title' => 'Hiểu Về Trái Tim - Nghệ Thuật Sống Hạnh Phúc',
                    'author' => 'Thầy Minh Niệm',
                    'price' => 110000,
                    'image' => 'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&q=80&w=300',
                ],
                'stats' => [
                    'likes' => 245,
                    'commentsCount' => 56,
                    'shares' => 12,
                    'isLiked' => false,
                    'isSaved' => true,
                ],
            ],
        ];
    }

    /**
     * Return a time-aware greeting in Vietnamese.
     * Buckets: 05-11 sáng, 11-13 trưa, 13-18 chiều, 18-05 tối.
     */
    private function greetingByTime(): string
    {
        $hour = (int) date('G');

        if ($hour >= 5 && $hour < 11) {
            return 'Chào buổi sáng';
        }
        if ($hour >= 11 && $hour < 13) {
            return 'Chào buổi trưa';
        }
        if ($hour >= 13 && $hour < 18) {
            return 'Chào buổi chiều';
        }

        return 'Chào buổi tối';
    }

    /**
     * Format a future date $daysFromNow days ahead as a short Vietnamese date string.
     * e.g. "3 Th11, 2026"
     */
    private function upcomingDate(int $daysFromNow): string
    {
        $ts = strtotime('+' . $daysFromNow . ' days');
        if ($ts === false) {
            return 'Sắp diễn ra';
        }

        $day = (int) date('j', $ts);
        $month = (int) date('n', $ts);
        $year = (int) date('Y', $ts);

        return $day . ' Th' . $month . ', ' . $year;
    }

    private function timeAgo(string $createdAt): string
    {
        if ($createdAt === '') {
            return 'Vừa mới đăng';
        }

        $timestamp = strtotime($createdAt);

        if ($timestamp === false) {
            return 'Vừa mới đăng';
        }

        $diff = time() - $timestamp;

        if ($diff < 60) {
            return 'Vừa xong';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' phút trước';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' giờ trước';
        }

        return floor($diff / 86400) . ' ngày trước';
    }

    /**
     * Demo home page data (fallback when DB is unavailable).
     */
    private function demoHome(): array
    {
        return [
            'greeting' => $this->greetingByTime() . ', độc giả BookOwl!',
            'stats' => [
                ['icon' => 'Library', 'label' => 'Tủ sách', 'value' => '15 cuốn', 'href' => '/bookshelf'],
                ['icon' => 'Star', 'label' => 'Đánh giá', 'value' => '3 mới', 'href' => '#'],
                ['icon' => 'ShoppingBag', 'label' => 'Đơn hàng', 'value' => '1 đang giao', 'href' => '/orders'],
                ['icon' => 'BookOpen', 'label' => 'Đang đọc', 'value' => '2 cuốn', 'href' => '#'],
            ],
            'categories' => [
                ['code' => 'LIT000000', 'label' => 'Văn học', 'url' => '/the-loai/van-hoc', 'count' => 0],
                ['code' => 'BUS000000', 'label' => 'Kinh doanh', 'url' => '/the-loai/kinh-doanh', 'count' => 0],
                ['code' => 'PSY000000', 'label' => 'Tâm lý', 'url' => '/the-loai/tam-ly', 'count' => 0],
                ['code' => 'SCI000000', 'label' => 'Khoa học', 'url' => '/the-loai/khoa-hoc', 'count' => 0],
                ['code' => 'SEL000000', 'label' => 'Kỹ năng', 'url' => '/the-loai/ky-nang', 'count' => 0],
                ['code' => 'JUV000000', 'label' => 'Thiếu nhi', 'url' => '/the-loai/thieu-nhi', 'count' => 0],
                ['code' => 'HIS000000', 'label' => 'Lịch sử', 'url' => '/the-loai/lich-su', 'count' => 0],
                ['code' => 'EDU000000', 'label' => 'Giáo dục', 'url' => '/the-loai/giao-duc', 'count' => 0],
            ],
            'hashtags' => [
                '#SachMoiRaMat',
                '#ReviewSach',
                '#TacGiaTre',
                '#DocSachMoiNgay',
                '#KyNangSong',
            ],
            'stories' => [
                ['id' => 'u1', 'name' => 'Minh Anh', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u2', 'name' => 'Thanh Hương', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u3', 'name' => 'Hoàng Nam', 'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u4', 'name' => 'Lan Anh', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u5', 'name' => 'Văn Đức', 'avatar' => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u6', 'name' => 'Thu Thảo', 'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u7', 'name' => 'Quang Minh', 'avatar' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u8', 'name' => 'Ngọc Hà', 'avatar' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&q=80&w=150'],
            ],
            'hotBooks' => [
                ['id' => 'hot-1', 'title' => 'Đắc Nhân Tâm', 'author' => 'Dale Carnegie', 'price' => 169000, 'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-2', 'title' => 'Nhà Giả Kim', 'author' => 'Paulo Coelho', 'price' => 89000, 'image' => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-3', 'title' => 'Tư Duy Nhanh Và Chậm', 'author' => 'Daniel Kahneman', 'price' => 215000, 'image' => 'https://images.unsplash.com/photo-1509021436665-8f07dbf5bf1d?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-4', 'title' => 'Người Giàu Có Nhất Thành Babylon', 'author' => 'George S. Clason', 'price' => 149000, 'image' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-5', 'title' => 'Hiểu Về Trái Tim', 'author' => 'Thầy Minh Niệm', 'price' => 110000, 'image' => 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300'],
            ],
            'events' => [
                ['id' => 'ev-1', 'title' => 'Ra mắt sách "Nghệ Thuật Tinh Tế"', 'date' => $this->upcomingDate(3)],
                ['id' => 'ev-2', 'title' => 'Gặp gỡ tác giả Nguyễn Nhật Ánh', 'date' => $this->upcomingDate(7)],
                ['id' => 'ev-3', 'title' => 'Workshop đọc sách hiệu quả', 'date' => $this->upcomingDate(14)],
            ],
            'featuredBooks' => [
                ['title' => 'Đắc Nhân Tâm', 'author' => 'Dale Carnegie', 'price' => 169000, 'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400'],
                ['title' => 'Tư Duy Phản Biện', 'author' => 'Richard Paul', 'price' => 189000, 'image' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400'],
                ['title' => 'Người Giàu Có Nhất Thành Babylon', 'author' => 'George S. Clason', 'price' => 149000, 'image' => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400'],
            ],
        ];
    }

    /**
     * Query categories from bow_terms (taxonomy = 'category').
     */
    /**
     * Popular categories = BISAC subjects ranked by total product views.
     *
     * Each master carries subject_codes (BISAC JSON array, backfilled from
     * the title). We sum product view_count per BISAC code and return the
     * top subjects as Vietnamese labels (falling back to the BISAC name).
     */
    private function queryCategories(string $prefix): array
    {
        if ($this->db === null) {
            return [];
        }

        try {
            $mastersTable = $prefix . 'product_masters';
            $bisacTable = $prefix . 'bisac_categories';
            if (!$this->db->hasTable($mastersTable)) {
                return [];
            }

            $rows = $this->db->select('subject_codes', 'view_count')
                ->from($mastersTable)
                ->where('status', 'active')
                ->fetchAll();

            $views = [];
            $counts = [];
            foreach ($rows as $row) {
                $view = (int) ($row['view_count'] ?? 0);
                $codes = json_decode((string) ($row['subject_codes'] ?? ''), true);
                if (!is_array($codes)) {
                    continue;
                }
                foreach (array_unique($codes) as $code) {
                    $code = (string) $code;
                    if ($code === '') {
                        continue;
                    }
                    $views[$code] = ($views[$code] ?? 0) + $view;
                    $counts[$code] = ($counts[$code] ?? 0) + 1;
                }
            }

            if ($views === []) {
                return [];
            }

            $names = [];
            if ($this->db->hasTable($bisacTable)) {
                foreach ($this->db->select('code', 'name')->from($bisacTable)->fetchAll() as $r) {
                    $names[(string) ($r['code'] ?? '')] = (string) ($r['name'] ?? '');
                }
            }

            // Rank by total views, tie-break by number of books.
            $codes = array_keys($views);
            usort($codes, static function (string $a, string $b) use ($views, $counts): int {
                return ($views[$b] <=> $views[$a]) ?: ($counts[$b] <=> $counts[$a]);
            });

            $labels = \App\Support\Bisac::labels();
            $categories = [];
            foreach (array_slice($codes, 0, 20) as $code) {
                $label = $labels[$code] ?? ($names[$code] ?? $code);
                $categories[] = [
                    'code' => $code,
                    'label' => $label,
                    'url' => '/the-loai/' . \App\Support\Bisac::slug($code),
                    'count' => (int) ($counts[$code] ?? 0),
                ];
            }

            return $categories;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Query trending hashtags from bow_terms (taxonomy = 'post_tag').
     *
     * Trending score combines:
     * - Recent post count (last 7 days, exponential time decay)
     * - Engagement per post (likes + comments*2 + shares*3 + views*0.1)
     * - Velocity (posts in last 24h vs previous 24h)
     */
    private function queryHashtags(string $prefix): array
    {
        if ($this->db === null) {
            return [];
        }

        try {
            if (!$this->db->hasTable($prefix . 'terms')) {
                return [];
            }

            $now = time();
            $daySec = 86400;
            $weekAgo = $now - 7 * $daySec;

            // Check if term_relationships and social_posts exist
            $termsTable = $prefix . 'terms';
            $relTable = $prefix . 'term_relationships';
            $postsTable = $prefix . 'social_posts';

            if (!$this->db->hasTable($relTable) || !$this->db->hasTable($postsTable)) {
                // Fallback to simple count ordering
                return $this->queryHashtagsFallback($prefix);
            }

            // Calculate trending scores using a subquery approach
            // We compute per-hashtag scores from recent posts with time decay
            $columns = [
                't.id',
                't.name',
                't.slug',
                'COUNT(DISTINCT sp.id) as post_count',
                'SUM(sp.like_count + sp.comment_count * 2 + sp.share_count * 3 + sp.view_count * 0.1) as engagement_sum',
                'SUM(CASE WHEN sp.created_at >= ' . ($now - $daySec) . ' THEN 1 ELSE 0 END) as posts_24h',
                'SUM(CASE WHEN sp.created_at >= ' . ($now - 2 * $daySec) . ' AND sp.created_at < ' . ($now - $daySec) . ' THEN 1 ELSE 0 END) as posts_48h'
            ];

            $rows = $this->db->select(...$columns)
                ->from($termsTable . ' as t')
                ->leftJoin($relTable . ' as tr', 'tr')->on('tr.term_id', 't.id')
                ->leftJoin($postsTable . ' as sp', 'sp')->on('sp.id', 'tr.object_id')
                ->where('t.taxonomy', 'post_tag')
                ->where('sp.status', 'published')
                ->where('sp.created_at', '>=', $weekAgo)
                ->groupBy('t.id')
                ->having('post_count > 0')
                ->orderBy('post_count', 'DESC') // temporary, we'll sort in PHP
                ->limit(50)
                ->fetchAll();

            if ($rows === []) {
                return $this->queryHashtagsFallback($prefix);
            }

            // Calculate trending score in PHP for flexibility
            $scored = [];
            foreach ($rows as $row) {
                $postCount = (int) ($row['post_count'] ?? 0);
                $engagement = (float) ($row['engagement_sum'] ?? 0);
                $posts24h = (int) ($row['posts_24h'] ?? 0);
                $posts48h = (int) ($row['posts_48h'] ?? 0);

                // Time decay factor: exponential decay based on post age
                // We approximate by using engagement per post * recency boost
                $avgEngagement = $postCount > 0 ? $engagement / $postCount : 0;

                // Velocity: recent acceleration
                $velocity = $posts48h > 0 ? $posts24h / $posts48h : ($posts24h > 0 ? 2.0 : 0);

                // Recency boost: more weight to hashtags with recent posts
                $recencyBoost = 1.0 + min(1.0, $posts24h / 10.0);

                // Trending score = engagement_per_post * recency_boost * velocity_factor
                $score = $avgEngagement * $recencyBoost * (1.0 + log1p($velocity));

                $name = (string) ($row['name'] ?? '');
                if ($name !== '') {
                    $scored[] = [
                        'name' => '#' . ltrim($name, '#'),
                        'score' => $score,
                    ];
                }
            }

            // Sort by score descending
            usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

            // Return top 10 hashtag names
            return array_slice(array_column($scored, 'name'), 0, 10);

        } catch (\Throwable) {
            return $this->queryHashtagsFallback($prefix);
        }
    }

    /**
     * Fallback: simple count-based ordering when trending calc fails.
     */
    private function queryHashtagsFallback(string $prefix): array
    {
        try {
            $rows = $this->db->select('name')
                ->from($prefix . 'terms')
                ->where('taxonomy', 'post_tag')
                ->orderBy('count', 'DESC')
                ->limit(10)
                ->fetchAll();

            $hashtags = [];
            foreach ($rows as $row) {
                $name = (string) ($row['name'] ?? '');
                if ($name !== '') {
                    $hashtags[] = '#' . ltrim($name, '#');
                }
            }
            return $hashtags;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Query hot books from bow_product_masters + bow_product_variants.
     *
     * "Hot" = most product views (bow_product_masters.view_count), falling
     * back to newest active titles when no views have been recorded yet.
     * Price/cover come from the master's first priced variant — the public
     * catalog keeps price on the variant, not the master. channel_products is
     * intentionally NOT used (it is empty in this install).
     */
    private function queryHotBooks(string $prefix): array
    {
        if ($this->db === null) {
            return [];
        }

        try {
            $mastersTable = $prefix . 'product_masters';
            $variantsTable = $prefix . 'product_variants';

            if (!$this->db->hasTable($mastersTable)) {
                return [];
            }

            $hasViews = $this->tableHasColumn($mastersTable, 'view_count');

            $hasVariants = $this->db->hasTable($variantsTable);

            $select = ['pm.id', 'pm.slug', 'pm.title', 'pm.authors', 'pm.cover_image'];
            if ($hasViews) {
                $select[] = 'pm.view_count';
            }
            if ($hasVariants) {
                $select[] = 'v.price AS variant_price';
                $select[] = 'v.cover_price AS variant_cover_price';
            }

            $query = $this->db->select(...$select)
                ->from($mastersTable . ' as pm')
                ->where('pm.status', 'active');

            if ($hasVariants) {
                $query->leftJoin($variantsTable, 'v')->on('v.master_id', 'pm.id');
            }

            if ($hasViews) {
                $query->orderBy('pm.view_count', 'DESC')->orderBy('pm.created_at', 'DESC');
            } else {
                $query->orderBy('pm.created_at', 'DESC');
            }

            $rows = $query->limit(5)->fetchAll();

            $books = [];
            foreach ($rows as $row) {
                $author = $this->firstAuthor((string) ($row['authors'] ?? ''));

                $price = (int) ($row['variant_price'] ?? 0);
                if ($price <= 0) {
                    $price = (int) ($row['variant_cover_price'] ?? 0);
                }

                $image = (string) ($row['cover_image'] ?? '');
                if ($image === '') {
                    $image = self::FALLBACK_BOOK_COVER;
                }

                $slug = trim((string) ($row['slug'] ?? ''));

                $books[] = [
                    'id' => 'hot-' . (string) ($row['id'] ?? count($books)),
                    'title' => (string) ($row['title'] ?? 'Sách hot'),
                    'author' => $author,
                    'price' => $price,
                    'image' => $image,
                    'url' => $slug !== '' ? '/books/' . $slug : '',
                ];
            }

            return $books;
        } catch (\Throwable) {
            return [];
        }
    }

    /** Whether a table has a given column (schema introspection, cached). */
    private function tableHasColumn(string $table, string $column): bool
    {
        if ($this->db === null) {
            return false;
        }

        static $cache = [];

        $key = $table . '.' . $column;
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $has = false;
        try {
            if ($this->db->hasTable($table)) {
                $t = $this->db->table($table);
                if ($t instanceof \Cycle\Database\Table) {
                    $has = $t->getSchema()->hasColumn($column);
                }
            }
        } catch (\Throwable) {
            $has = false;
        }

        return $cache[$key] = $has;
    }

    /** First author name from a JSON authors array (or a plain string). */
    private function firstAuthor(string $raw): string
    {
        if ($raw === '') {
            return 'Nhiều tác giả';
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded) && isset($decoded[0])) {
            $first = $decoded[0];
            if (is_array($first)) {
                $name = trim((string) ($first['name'] ?? ''));

                return $name !== '' ? $name : 'Nhiều tác giả';
            }
            if (is_string($first) && trim($first) !== '') {
                return trim($first);
            }
        }

        return mb_substr(trim($raw), 0, 60);
    }

    /**
     * Query featured books from bow_social_posts (payload.books) or product tables.
     *
     * @return list<array{title: string, author: string, price: int, image: string, id?: string}>
     */
    private function queryFeaturedBooks(string $prefix): array
    {
        if ($this->db === null) {
            return [];
        }

        try {
            // 1. Try finding books payload from bow_social_posts (e.g. social-books-1)
            $socialTable = $prefix . 'social_posts';
            if ($this->db->hasTable($socialTable)) {
                // NB: SelectQuery has no fetch() (that is a statement method —
                // the codebase pattern is ->run()->fetch()); calling it here
                // threw and made this whole method return [] silently.
                $rows = $this->db->select('payload', 'content')
                    ->from($socialTable)
                    ->where('external_id', 'social-books-1')
                    ->where('status', 'published')
                    ->limit(1)
                    ->fetchAll();
                $row = $rows[0] ?? null;

                if ($row && !empty($row['payload'])) {
                    $payload = is_string($row['payload']) ? json_decode($row['payload'], true) : $row['payload'];
                    if (is_array($payload) && !empty($payload['books']) && is_array($payload['books'])) {
                        return $payload['books'];
                    }
                }
            }

            // 2. Query product_masters + channel_products if tables exist and have rows
            $mastersTable = $prefix . 'product_masters';
            $channelTable = $prefix . 'channel_products';

            if ($this->db->hasTable($mastersTable)) {
                $hasChannel = $this->db->hasTable($channelTable);
                $columns = ['pm.id', 'pm.slug', 'pm.title', 'pm.authors', 'pm.cover_image', 'pm.status'];
                if ($hasChannel) {
                    $columns[] = 'cp.sale_price';
                }
                $query = $this->db->select(...$columns)
                    ->from($mastersTable . ' as pm');
                if ($hasChannel) {
                    // Cycle signature is leftJoin(table, alias)->on(col, col);
                    // the old 3-arg call emitted invalid SQL and always threw,
                    // silently making this method return [] in production.
                    $query = $query
                        ->leftJoin($channelTable, 'cp')
                        ->on('cp.master_id', 'pm.id');
                }
                $rows = $query
                    ->orderBy('pm.created_at', 'DESC')
                    ->orderBy('pm.id', 'DESC')
                    ->limit(50)
                    ->fetchAll();

                $books = [];
                foreach ($rows as $row) {
                    // Import pipelines write either 'publish' or 'active'.
                    if (!in_array((string) ($row['status'] ?? ''), ['publish', 'active'], true)) {
                        continue;
                    }
                    $authors = (string) ($row['authors'] ?? '');
                    $author = 'Tác giả';
                    if ($authors !== '') {
                        $decoded = json_decode($authors, true);
                        if (is_array($decoded) && isset($decoded[0])) {
                            $author = (string) $decoded[0];
                        }
                    }

                    $price = (int) ($row['sale_price'] ?? 0);
                    if ($price === 0) {
                        $price = 169000;
                    }

                    $image = (string) ($row['cover_image'] ?? '');
                    if ($image === '') {
                        $image = 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400';
                    }

                    $books[] = [
                        'id' => 'bk-' . (string) ($row['id'] ?? count($books)),
                        'title' => (string) ($row['title'] ?? 'Sách mới'),
                        'author' => $author,
                        'price' => $price,
                        'image' => $image,
                    ];
                    if (count($books) === 3) {
                        break;
                    }
                }
                if ($books !== []) {
                    return $books;
                }
            }

            return [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Extract or query referenced book data (nullable).
     * Supports:
     * - $payload['book']: explicit book object {id, title, author, image, price, page, url}
     * - $payload['book_id']: query from product_masters / channel_products
     * - $payload['book_title']: inline book details
     *
     * @param array<string, mixed> $payload
     * @param list<string> $images
     * @return array{id: string, title: string, author: string, image: string, price: int, page: ?string, url: string}|null
     */
    private function extractBookReference(array $payload, array $images = [], string $prefix = 'bow_'): ?array
    {
        // 1. Explicit book object in payload
        if (!empty($payload['book']) && is_array($payload['book'])) {
            $book = $payload['book'];
            $id = (string) ($book['id'] ?? ($payload['book_id'] ?? ''));
            return [
                'id' => $id,
                'title' => (string) ($book['title'] ?? ''),
                'author' => (string) ($book['author'] ?? ($payload['quote_author'] ?? '')),
                'image' => (string) ($book['image'] ?? ($book['cover_image'] ?? ($images[0] ?? 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400'))),
                'price' => (int) ($book['price'] ?? ($book['sale_price'] ?? 0)),
                'page' => isset($book['page']) ? (string) $book['page'] : (isset($payload['book_page']) ? (string) $payload['book_page'] : (isset($payload['page']) ? (string) $payload['page'] : null)),
                'url' => (string) ($book['url'] ?? ($id !== '' ? '/book/' . $id : '')),
            ];
        }

        // 2. Referenced by book_id in database
        if (!empty($payload['book_id'])) {
            $bookId = (string) $payload['book_id'];
            $dbBook = $this->queryBookById($bookId, $prefix);
            if ($dbBook !== null) {
                if (isset($payload['book_page'])) {
                    $dbBook['page'] = (string) $payload['book_page'];
                } elseif (isset($payload['page'])) {
                    $dbBook['page'] = (string) $payload['page'];
                }
                return $dbBook;
            }
        }

        // 3. Inline book fields
        if (!empty($payload['book_title'])) {
            $id = (string) ($payload['book_id'] ?? '');
            return [
                'id' => $id,
                'title' => (string) $payload['book_title'],
                'author' => (string) ($payload['book_author'] ?? ($payload['quote_author'] ?? '')),
                'image' => (string) ($images[0] ?? ($payload['book_image'] ?? 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400')),
                'price' => (int) ($payload['book_price'] ?? 0),
                'page' => isset($payload['book_page']) ? (string) $payload['book_page'] : (isset($payload['page']) ? (string) $payload['page'] : null),
                'url' => $id !== '' ? '/book/' . $id : '',
            ];
        }

        return null;
    }

    /**
     * Query a single book by ID from product_masters / channel_products.
     *
     * @return array{id: string, title: string, author: string, image: string, price: int, page: ?string, url: string}|null
     */
    private function queryBookById(string $bookId, string $prefix): ?array
    {
        if ($this->db === null) {
            return null;
        }

        try {
            $mastersTable = $prefix . 'product_masters';
            $channelTable = $prefix . 'channel_products';

            if ($this->db->hasTable($mastersTable)) {
                $query = $this->db->select(
                    'pm.id',
                    'pm.title',
                    'pm.authors',
                    'pm.cover_image',
                    'cp.sale_price',
                )
                    ->from($mastersTable . ' as pm')
                    ->leftJoin($channelTable . ' as cp', 'cp.master_id', 'pm.id')
                    ->where('pm.id', $bookId);

                if ($this->db->hasTable($channelTable)) {
                    $query->where('cp.status', 'publish');
                }

                $row = $query->limit(1)->fetch();
                if ($row && !empty($row['title'])) {
                    $authors = (string) ($row['authors'] ?? '');
                    $author = 'Tác giả';
                    if ($authors !== '') {
                        $decoded = json_decode($authors, true);
                        if (is_array($decoded) && isset($decoded[0])) {
                            $author = (string) $decoded[0];
                        }
                    }

                    $image = (string) ($row['cover_image'] ?? '');
                    if ($image === '') {
                        $image = 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400';
                    }

                    return [
                        'id' => (string) ($row['id'] ?? $bookId),
                        'title' => (string) $row['title'],
                        'author' => $author,
                        'image' => $image,
                        'price' => (int) ($row['sale_price'] ?? 0),
                        'page' => null,
                        'url' => '/book/' . $bookId,
                    ];
                }
            }

            // Check bow_posts if product_masters didn't have it
            $postsTable = $prefix . 'posts';
            if ($this->db->hasTable($postsTable)) {
                $row = $this->db->select('id', 'title')
                    ->from($postsTable)
                    ->where('id', $bookId)
                    ->where('status', 'publish')
                    ->limit(1)
                    ->fetch();

                if ($row && !empty($row['title'])) {
                    return [
                        'id' => (string) $row['id'],
                        'title' => (string) $row['title'],
                        'author' => 'Tác giả',
                        'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                        'price' => 0,
                        'page' => null,
                        'url' => '/book/' . $bookId,
                    ];
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function socialFeedPosts(int $limit, int $offset = 0, ?array $followingIds = null, ?string $authorId = null): array
    {
        if ($this->db === null) {
            return [];
        }
        // Following feed when the reader follows nobody → empty, never fall
        // back to the global feed.
        if ($followingIds !== null && $followingIds === []) {
            return [];
        }
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $table = $prefix . 'social_posts';
        try {
            if (!$this->db->hasTable($table)) {
                return [];
            }
            $fetch = max($limit + $offset + 10, ($limit + $offset) * 2);
            $query = $this->db->select('*')
                ->from($table)
                ->where('status', 'published')
                ->where('business_id', '');
            if ($followingIds !== null) {
                // Restrict to posts authored by followed users (social_posts.user_id).
                $query->where('user_id', 'IN', $followingIds);
            }
            if ($authorId !== null && $authorId !== '') {
                // Author profile feed: only this author's posts.
                $query->where('user_id', $authorId);
            }
            $rows = $query
                ->orderBy('created_at', 'DESC')
                ->limit($fetch)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }
        // Demo posts map for fallback author / content
        $demoMap = [];
        foreach ($this->demoPosts() as $dp) {
            $demoMap[(string) $dp['id']] = $dp;
        }

        $posts = [];
        $skipped = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $extId = (string) ($row['external_id'] ?? '');
            $rawContent = (string) ($row['content'] ?? '');
            $content = strip_tags($rawContent);
            $payload = is_string($row['payload'] ?? null) ? json_decode((string) $row['payload'], true) : ($row['payload'] ?? null);
            if (!is_array($payload)) {
                $payload = [];
            }
            $images = is_string($row['images'] ?? null) ? json_decode((string) $row['images'], true) : ($row['images'] ?? null);
            if (!is_array($images)) {
                $images = [];
            }

            $rowBookId = !empty($row['book_id']) ? (string) $row['book_id'] : '';
            $bookRef = $this->resolveBook($rowBookId, $payload, $images);
            $bookCard = $bookRef;
            if ($bookCard === null && !empty($payload['book_title'])) {
                $bookCard = [
                    'title' => (string) ($payload['book_title'] ?? ''),
                    'author' => (string) ($payload['book_author'] ?? ''),
                    'price' => (int) ($payload['book_price'] ?? 0),
                    'image' => (string) ($images[0] ?? ($payload['book_image'] ?? 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400')),
                ];
            }

            // Fallback for empty stub rows
            $demoFallback = $demoMap[$extId] ?? null;
            if ($content === '' && $demoFallback !== null) {
                $content = (string) ($demoFallback['content'] ?? '');
                if ($bookCard === null && !empty($demoFallback['bookCard'])) {
                    $bookCard = $demoFallback['bookCard'];
                    $bookRef = $bookRef ?? $demoFallback['bookCard'];
                }
            }

            if ($content === '' && $bookCard !== null) {
                $content = 'Review & chia sẻ cảm nhận cuốn sách "' . $bookCard['title'] . '" của tác giả ' . $bookCard['author'] . ' 📖✨';
            }

            $hasBooks = !empty($payload['books']) || $extId === 'social-books-1';
            $hasAudio = !empty($payload['audio_title']) || $extId === 'social-audio-1';
            $hasQuote = ($row['type'] ?? '') === 'quote' || !empty($payload['quote_author']) || $extId === 'social-quote-1';
            $hasVideo = ($row['type'] ?? '') === 'video' || !empty($payload['subtitle']) || $extId === 'social-video-1';

            // "Sách Mới & Nổi Bật" is a curated collection block, not a feed post.
            if ($extId === 'social-books-1' || $hasBooks) {
                continue;
            }

            // Skip stub rows with no meaningful display data
            if ($content === '' && $bookCard === null && !$hasAudio && !$hasQuote && !$hasVideo) {
                continue;
            }

            $postType = (string) ($row['type'] ?? 'status');
            if ($hasAudio) {
                $postType = 'audio';
            } elseif ($hasQuote) {
                $postType = 'quote';
            } elseif ($hasVideo) {
                $postType = 'video';
            }

            $userName = (string) ($row['user_name'] ?? '');
            $userAvatar = (string) ($row['user_avatar'] ?? '');
            if ($userName === '' && $demoFallback !== null && isset($demoFallback['author']['name'])) {
                $userName = $demoFallback['author']['name'];
                $userAvatar = $demoFallback['author']['avatar'] ?? $userAvatar;
            }
            if ($userName === '') {
                $userName = 'Độc giả BookOwl';
            }
            if ($userAvatar === '') {
                $userAvatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150';
            }

            $authorId = (string) ($row['user_id'] ?? '');
            if ($authorId === '' && $demoFallback !== null && isset($demoFallback['author']['id'])) {
                $authorId = (string) $demoFallback['author']['id'];
            }

            $createdAt = $row['created_at'] ?? null;
            if (is_numeric($createdAt)) {
                $createdAt = date('c', (int) $createdAt);
            }

            $posts[] = [
                'id' => $this->feedPostId($row),
                'type' => $postType,
                'book_id' => $rowBookId !== '' ? $rowBookId : null,
                'author' => [
                    'id' => $authorId,
                    'name' => $userName,
                    'avatar' => $userAvatar,
                    'verified' => in_array($userName, ['Sách & Cuộc Sống', 'CLB Đọc Sách Nhã Nam', 'Quán Sách Tri Thức', 'BookOwl'], true),
                    'badge' => $payload['badge'] ?? ($demoFallback['author']['badge'] ?? ''),
                ],
                'timeAgo' => $this->timeAgo((string) $createdAt),
                'content' => $content,
                'rawContent' => $rawContent !== '' ? $rawContent : $content,
                'title' => (string) ($row['content'] ?? ($hasBooks ? 'Sách Mới & Nổi Bật' : '')),
                'books' => $payload['books'] ?? [],
                'book' => $bookRef,
                'bookCard' => $bookCard,
                'quote_author' => (string) ($payload['quote_author'] ?? ''),
                'images' => $images,
                'media_url' => $row['media_url'] ?? null,
                'embed_url' => $row['embed_url'] ?? null,
                'thumbnail_url' => $row['thumbnail_url'] ?? ($images[0] ?? null),
                'payload' => $payload,
                'stats' => [
                    'likes' => (int) ($row['like_count'] ?? ($demoFallback['stats']['likes'] ?? 0)),
                    'commentsCount' => (int) ($row['comment_count'] ?? ($demoFallback['stats']['commentsCount'] ?? 0)),
                    'shares' => (int) ($row['share_count'] ?? ($demoFallback['stats']['shares'] ?? 0)),
                    'isLiked' => (bool) ($demoFallback['stats']['isLiked'] ?? false),
                    'isSaved' => (bool) ($demoFallback['stats']['isSaved'] ?? false),
                ],
            ];

            if ($skipped < $offset) {
                array_pop($posts);
                $skipped++;
                continue;
            }

            if (count($posts) >= $limit) {
                break;
            }
        }
        return $posts;
    }
    private function queryEvents(string $prefix): array
    {
        static $cached = null;

        if ($cached !== null) {
            return $cached;
        }

        $cached = [];

        if ($this->db === null) {
            return $cached;
        }

        try {
            if (!$this->db->hasTable($prefix . 'social_posts')) {
                return $cached;
            }

            $rows = $this->db->select('external_id', 'title', 'content', 'created_at')
                ->from($prefix . 'social_posts')
                ->where('type', 'event')
                ->where('status', 'published')
                ->orderBy('created_at', 'DESC')
                ->limit(5)
                ->fetchAll();

            foreach ($rows as $row) {
                $cached[] = [
                    'id' => 'ev-' . (string) ($row['external_id'] ?? count($cached)),
                    'title' => (string) ($row['title'] ?? 'Sự kiện'),
                    'date' => $this->formatEventDate((string) ($row['created_at'] ?? '')),
                ];
            }

            return $cached;
        } catch (\Throwable) {
            return $cached;
        }
    }

    /**
     * Query unread notification count for current user.
     */
    private function queryNotificationCount(string $prefix): int
    {
        if ($this->db === null) {
            return 0;
        }

        try {
            $tables = [
                $prefix . 'social_posts',
                $prefix . 'social_comments',
            ];

            foreach ($tables as $table) {
                if (!$this->db->hasTable($table)) {
                    continue;
                }

                $count = $this->db->select('COUNT(*) as cnt')
                    ->from($table)
                    ->where('status', 'published')
                    ->run()
                    ->fetch();

                if ($count && isset($count['cnt'])) {
                    return (int) $count['cnt'];
                }
            }

            return 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Query cart item count for current user from bow_carts.
     */
    private function queryCartCount(string $prefix): int
    {
        if ($this->cart === null) {
            return 0;
        }

        // Key by the current reader (user id) or guest (cart_id cookie) so the
        // badge reflects THIS visitor's cart, not the globally-latest row.
        $userId = '';
        if (function_exists('auth_user')) {
            $user = auth_user();
            $userId = is_array($user) ? trim((string) ($user['user_id'] ?? '')) : '';
        }
        if ($userId === '' && isset($_COOKIE['token']) && is_string($_COOKIE['token']) && $_COOKIE['token'] !== '') {
            try {
                $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $tokenStorage->load($_COOKIE['token']);
                if ($token !== null && is_array($payload = $token->getPayload())) {
                    $userId = trim((string) ($payload['user_id'] ?? ''));
                }
            } catch (\Throwable) {
                $userId = '';
            }
        }

        $guest = '';
        if ($userId === '' && isset($_COOKIE['cart_id']) && is_string($_COOKIE['cart_id'])) {
            $cookie = trim($_COOKIE['cart_id']);
            if ($cookie !== '' && preg_match('/^[a-f0-9]{32}$/', $cookie)) {
                $guest = $cookie;
            }
        }

        $key = $this->cart->resolveKey($userId !== '' ? $userId : null, $guest !== '' ? $guest : null);

        return $key !== '' ? $this->cart->count($key) : 0;
    }

    /**
     * Current reader identity (most recent active bow_users row).
     *
     * Public wrapper over queryCurrentUser for controllers that need to
     * attribute user-generated content (e.g. the feed post composer).
     *
     * @return array{id: string, name: string, avatar: string}
     */
    public function currentUser(): array
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';

        return $this->queryCurrentUser($prefix);
    }

    /**
     * Query current user info from bow_users.
     */
    private function queryCurrentUser(string $prefix): array
    {
        if ($this->db === null) {
            return ['id' => '', 'name' => '', 'avatar' => ''];
        }

        try {
            if (!$this->db->hasTable($prefix . 'users')) {
                return ['id' => '', 'name' => '', 'avatar' => ''];
            }

            $row = $this->db->select('id', 'display_name', 'username', 'avatar_attachment')
                ->from($prefix . 'users')
                ->where('status', 'active')
                ->orderBy('created_at', 'DESC')
                ->limit(1)
                ->run()
                ->fetch();

            if (!$row) {
                return ['id' => '', 'name' => '', 'avatar' => ''];
            }

            $name = (string) ($row['display_name'] ?? $row['username'] ?? '');
            if ($name === '') {
                return ['id' => '', 'name' => '', 'avatar' => ''];
            }

            $avatar = (string) ($row['avatar_attachment'] ?? '');
            if ($avatar !== '' && is_numeric($avatar)) {
                $avatar = '/api/media/' . $avatar;
            } elseif ($avatar === '') {
                $avatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120';
            }

            return [
                'id' => (string) ($row['id'] ?? ''),
                'name' => $name,
                'avatar' => $avatar,
            ];
        } catch (\Throwable) {
            return ['id' => '', 'name' => '', 'avatar' => ''];
        }
    }

    /**
     * Format a Unix timestamp (seconds) into a Vietnamese event date string.
     */
    private function formatEventDate(string $createdAt): string
    {
        if ($createdAt === '') {
            return 'Sắp diễn ra';
        }

        $ts = (int) $createdAt;
        if ($ts === 0) {
            // Try parsing as datetime string
            $ts = strtotime($createdAt);
            if ($ts === false) {
                return 'Sắp diễn ra';
            }
        }

        $now = time();
        $diff = $ts - $now;

        if ($diff < 0) {
            return 'Đã diễn ra';
        }

        $days = floor($diff / 86400);
        if ($days > 0) {
            return $days . ' ngày nữa';
        }

        $hours = floor($diff / 3600);
        if ($hours > 0) {
            return $hours . ' giờ nữa';
        }

        return 'Sắp diễn ra';
    }

    /**
     * Query 4 Quick Stat Cards for the current user, cached per request by user ID.
     *
     * @return list<array{icon: string, label: string, value: string, href: string}>
     */
    private function queryStats(string $userId, string $prefix): array
    {
        $cacheKey = $userId !== '' ? $userId : '__guest__';

        if (isset(self::$statsCache[$cacheKey])) {
            return self::$statsCache[$cacheKey];
        }

        $demo = $this->demoHome();
        $stats = $demo['stats'];

        if ($this->db !== null && $userId !== '') {
            try {
                $bookshelfCount = $this->queryBookshelfCount($prefix);
                $reviewCount = $this->queryReviewCount($prefix);
                $orderCount = $this->queryOrderCount($prefix);
                $readingCount = $this->queryReadingCount($prefix);

                if ($bookshelfCount > 0 || $reviewCount > 0 || $orderCount > 0 || $readingCount > 0) {
                    $stats = [
                        ['icon' => 'Library', 'label' => 'Tủ sách', 'value' => $bookshelfCount . ' cuốn', 'href' => '/bookshelf'],
                        ['icon' => 'Star', 'label' => 'Đánh giá', 'value' => $reviewCount . ' mới', 'href' => '/reviews'],
                        ['icon' => 'ShoppingBag', 'label' => 'Đơn hàng', 'value' => $orderCount . ' đang giao', 'href' => '/orders'],
                        ['icon' => 'BookOpen', 'label' => 'Đang đọc', 'value' => $readingCount . ' cuốn', 'href' => '/reading'],
                    ];
                }
            } catch (\Throwable) {
                // Fall back to demo stats
            }
        }

        self::$statsCache[$cacheKey] = $stats;

        return $stats;
    }

    /**
     * Count books on user's shelf from bow_channel_products.
     */
    private function queryBookshelfCount(string $prefix): int
    {
        if (!$this->db->hasTable($prefix . 'channel_products')) {
            return 0;
        }

        try {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($prefix . 'channel_products')
                ->where('status', 'publish')
                ->run()
                ->fetch();

            return (int) ($row['cnt'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Count new reviews from bow_posts (type = 'review' or posts with review content).
     */
    private function queryReviewCount(string $prefix): int
    {
        if (!$this->db->hasTable($prefix . 'posts')) {
            return 0;
        }

        try {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($prefix . 'posts')
                ->where('type', 'review')
                ->where('status', 'publish')
                ->run()
                ->fetch();

            return (int) ($row['cnt'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Count orders currently shipping from bow_orders.
     */
    private function queryOrderCount(string $prefix): int
    {
        if (!$this->db->hasTable($prefix . 'orders')) {
            return 0;
        }

        try {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($prefix . 'orders')
                ->where('status', 'IN', ['processing', 'shipped'])
                ->run()
                ->fetch();

            return (int) ($row['cnt'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Count books currently reading from bow_channel_products (recently published).
     */
    private function queryReadingCount(string $prefix): int
    {
        if (!$this->db->hasTable($prefix . 'channel_products')) {
            return 0;
        }

        try {
            $row = $this->db->select('COUNT(*) as cnt')
                ->from($prefix . 'channel_products')
                ->where('status', 'publish')
                ->where('publish_status', 'published')
                ->limit(3)
                ->run()
                ->fetch();

            return (int) ($row['cnt'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Query Active Users / Stories from followed users.
     * Returns list of users the current user follows, with avatar and name.
     * Cached per request by user ID. Falls back to demo stories when the
     * follows table doesn't exist or user is not logged in.
     *
     * @return list<array{id: string, name: string, avatar: string}>
     */
    private function queryFollowedStories(string $userId, string $prefix): array
    {
        $cacheKey = $userId !== '' ? $userId : '__guest__';

        if (isset(self::$storiesCache[$cacheKey])) {
            return self::$storiesCache[$cacheKey];
        }

        $demo = $this->demoHome();
        $stories = $demo['stories'];

        if ($this->db !== null && $userId !== '' && $this->db->hasTable($prefix . 'user_follows')) {
            try {
                $followedIds = $this->queryFollowedUserIds($userId, $prefix);

                if ($followedIds !== []) {
                    $placeholders = implode(',', array_fill(0, count($followedIds), '?'));
                    $rows = $this->db->select('id', 'display_name', 'username', 'avatar_attachment')
                        ->from($prefix . 'users')
                        ->where('id', 'IN', $followedIds)
                        ->where('status', 'active')
                        ->limit(8)
                        ->fetchAll();

                    $stories = [];
                    foreach ($rows as $row) {
                        $name = (string) ($row['display_name'] ?? $row['username'] ?? '');
                        if ($name === '') {
                            continue;
                        }

                        $avatar = (string) ($row['avatar_attachment'] ?? '');
                        if ($avatar !== '' && is_numeric($avatar)) {
                            $avatar = '/api/media/' . $avatar;
                        } elseif ($avatar === '') {
                            $avatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120';
                        }

                        $stories[] = [
                            'id' => 'u-' . (string) ($row['id'] ?? count($stories)),
                            'name' => $name,
                            'avatar' => $avatar,
                        ];
                    }

                    if ($stories === []) {
                        $stories = $demo['stories'];
                    }
                }
            } catch (\Throwable) {
                // Fall back to demo stories
            }
        }

        self::$storiesCache[$cacheKey] = $stories;

        return $stories;
    }

    /**
     * Get IDs of users that $userId is following from bow_user_follows.
     *
     * @return list<string>
     */
    private function queryFollowedUserIds(string $userId, string $prefix): array
    {
        try {
            $rows = $this->db->select('following_id')
                ->from($prefix . 'user_follows')
                ->where('follower_id', $userId)
                ->fetchAll();

            $ids = [];
            foreach ($rows as $row) {
                if (isset($row['following_id']) && $row['following_id'] !== '') {
                    $ids[] = (string) $row['following_id'];
                }
            }

            return $ids;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Find an author by their ID across all posts (demo + DB).
     *
     * @return array<string, mixed>|null
     */
    public function findAuthor(string $id): ?array
    {
        $id = trim($id);
        if ($id === '') {
            return null;
        }

        // Check demo posts first
        foreach ($this->demoPosts() as $post) {
            $author = is_array($post['author'] ?? null) ? $post['author'] : [];
            if (isset($author['id']) && (string) $author['id'] === $id) {
                return $author;
            }
        }

        // Check database posts
        if ($this->db !== null) {
            $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
            if ($this->db->hasTable($prefix . 'social_posts')) {
                try {
                    $rows = $this->db->select('user_id', 'user_name', 'user_avatar')
                        ->from($prefix . 'social_posts')
                        ->where('user_id', $id)
                        ->where('status', 'published')
                        ->limit(1)
                        ->fetchAll();

                    foreach ($rows as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $name = (string) ($row['user_name'] ?? '');
                        if ($name === '') {
                            continue;
                        }
                        $avatar = (string) ($row['user_avatar'] ?? '');
                        if ($avatar === '') {
                            $avatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150';
                        }

                        return [
                            'id' => $id,
                            'name' => $name,
                            'avatar' => $avatar,
                            'verified' => in_array($name, ['Sách & Cuộc Sống', 'CLB Đọc Sách Nhã Nam', 'Quán Sách Tri Thức', 'BookOwl'], true),
                            'badge' => '',
                        ];
                    }
                } catch (\Throwable) {
                    // fall through
                }
            }
        }

        return null;
    }

    /**
     * Author profile page data: identity, counts, follow state and the
     * author's own feed (same post shape and first page size as home).
     *
     * Identity comes from findAuthor() (demo / bow_social_posts user_id);
     * when the id matches a bow_users row its display name, avatar and
     * join date enrich the profile. There is no bio/cover column anywhere,
     * so bio stays empty and the cover falls back to the author's latest
     * post media, then the shared book-cover placeholder.
     *
     * @return array{
     *     id: string, name: string, avatar: string, verified: bool, badge: string,
     *     cover: string, bio: string, joinedLabel: string,
     *     postCount: int, followerCount: int, followingCount: int,
     *     isFollowing: bool, isSelf: bool,
     *     posts: list<array<string, mixed>>, feedOffset: int,
     * }|null
     */
    public function authorProfile(string $id): ?array
    {
        $author = $this->findAuthor($id);
        if ($author === null) {
            return null;
        }

        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $currentUser = $this->queryCurrentUser($prefix);

        $joinedLabel = '';
        if ($this->db !== null && $this->db->hasTable($prefix . 'users')) {
            try {
                $rows = $this->db->select('id', 'display_name', 'username', 'avatar_attachment', 'created_at')
                    ->from($prefix . 'users')
                    ->where('id', ctype_digit((string) $author['id']) ? (int) $author['id'] : $author['id'])
                    ->limit(1)
                    ->fetchAll();
                $row = $rows[0] ?? null;
                if (is_array($row)) {
                    $joined = (string) ($row['created_at'] ?? '');
                    $ts = $joined !== '' ? strtotime($joined) : false;
                    if ($ts !== false) {
                        $joinedLabel = 'Tham gia tháng ' . date('m/Y', $ts);
                    }
                }
            } catch (\Throwable) {
                // Keep the social_posts identity as-is.
            }
        }

        $posts = $this->feed(8, 0, null, (string) $author['id']);
        $cover = self::FALLBACK_BOOK_COVER;
        $firstPost = $posts[0] ?? null;
        if (is_array($firstPost)) {
            $images = is_array($firstPost['images'] ?? null) ? $firstPost['images'] : [];
            $bookCard = is_array($firstPost['bookCard'] ?? null) ? $firstPost['bookCard'] : [];
            $cover = (string) ($images[0] ?? ($bookCard['image'] ?? ($firstPost['thumbnail_url'] ?? '')));
            if ($cover === '') {
                $cover = self::FALLBACK_BOOK_COVER;
            }
        }

        $postCount = $this->authorPostCount((string) $author['id'], $prefix);
        $followerCount = $this->authorFollowerCount((string) $author['id'], $prefix);
        $followingCount = $this->authorFollowingCount((string) $author['id'], $prefix);
        $isSelf = ($currentUser['id'] ?? '') !== '' && ($currentUser['id'] ?? '') === (string) $author['id'];

        return [
            'id' => (string) $author['id'],
            'name' => (string) ($author['name'] ?? 'Độc giả'),
            'avatar' => (string) ($author['avatar'] ?? ''),
            'verified' => !empty($author['verified']),
            'badge' => (string) ($author['badge'] ?? ''),
            'cover' => $cover,
            'bio' => '',
            'joinedLabel' => $joinedLabel,
            'postCount' => $postCount,
            'followerCount' => $followerCount,
            'followingCount' => $followingCount,
            'isFollowing' => !$isSelf && in_array((string) $author['id'], $this->currentFollowingIds(), true),
            'isSelf' => $isSelf,
            'posts' => $posts,
            'feedOffset' => count($posts),
        ];
    }

    /**
     * Toggle following the given author for the current reader.
     *
     * Writes to bow_user_follows (business_id = '') with the same identity
     * the "Theo dõi" feed uses (queryCurrentUser). Idempotent per state:
     * following an already-followed author keeps the single row.
     *
     * @return array{ok: bool, status: int, following: bool, followers: int, error: string}
     */
    public function toggleFollow(string $authorId): array
    {
        $fail = static fn (int $status, string $error, bool $following = false, int $followers = 0): array => [
            'ok' => false,
            'status' => $status,
            'following' => $following,
            'followers' => $followers,
            'error' => $error,
        ];

        if ($this->findAuthor($authorId) === null) {
            return $fail(404, 'Không tìm thấy tác giả.');
        }

        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        if ($this->db === null || !$this->db->hasTable($prefix . 'user_follows')) {
            return $fail(503, 'Chức năng theo dõi hiện chưa khả dụng.');
        }

        $currentUser = $this->queryCurrentUser($prefix);
        $followerId = (string) ($currentUser['id'] ?? '');
        if ($followerId === '') {
            return $fail(401, 'Bạn cần đăng nhập để theo dõi tác giả.');
        }
        if ($followerId === $authorId) {
            return $fail(422, 'Không thể tự theo dõi mình.');
        }

        $table = $prefix . 'user_follows';
        try {
            $existing = $this->db->select('id')
                ->from($table)
                ->where('follower_id', $followerId)
                ->where('following_id', $authorId)
                ->run()
                ->fetch();

            if ($existing !== false) {
                $this->db->delete($table)
                    ->where('follower_id', $followerId)
                    ->where('following_id', $authorId)
                    ->run();
                $following = false;
            } else {
                $this->db->insert($table)->values([
                    'external_id' => 'follow_' . bin2hex(random_bytes(8)),
                    'business_id' => '',
                    'follower_id' => $followerId,
                    'following_id' => $authorId,
                    'created_at' => time(),
                ])->run();
                $following = true;
            }
        } catch (\Throwable) {
            return $fail(500, 'Không cập nhật được trạng thái theo dõi. Vui lòng thử lại.');
        }

        return [
            'ok' => true,
            'status' => 200,
            'following' => $following,
            'followers' => $this->authorFollowerCount($authorId, $prefix),
            'error' => '',
        ];
    }

    private function authorPostCount(string $authorId, string $prefix): int
    {
        if ($this->db !== null && $this->db->hasTable($prefix . 'social_posts')) {
            try {
                $rows = $this->db->select('id')
                    ->from($prefix . 'social_posts')
                    ->where('user_id', $authorId)
                    ->where('status', 'published')
                    ->where('business_id', '')
                    ->fetchAll();
                if ($rows !== []) {
                    return count($rows);
                }
            } catch (\Throwable) {
                // Fall through to the demo count.
            }
        }

        return count($this->demoPostsByAuthor($authorId));
    }

    private function authorFollowerCount(string $authorId, string $prefix): int
    {
        if ($this->db === null || !$this->db->hasTable($prefix . 'user_follows')) {
            return 0;
        }

        try {
            $rows = $this->db->select('id')
                ->from($prefix . 'user_follows')
                ->where('following_id', $authorId)
                ->fetchAll();

            return count($rows);
        } catch (\Throwable) {
            return 0;
        }
    }

    private function authorFollowingCount(string $authorId, string $prefix): int
    {
        if ($this->db === null || !$this->db->hasTable($prefix . 'user_follows')) {
            return 0;
        }

        try {
            $rows = $this->db->select('id')
                ->from($prefix . 'user_follows')
                ->where('follower_id', $authorId)
                ->fetchAll();

            return count($rows);
        } catch (\Throwable) {
            return 0;
        }
    }
}
