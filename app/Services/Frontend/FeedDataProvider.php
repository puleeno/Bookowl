<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use PrestoWorld\Modules\Schema\PostRepository;

/**
 * Data provider for the BookOwl SSR frontend.
 *
 * Feed content comes from the database when posts are available; otherwise
 * it falls back to the demo content ported from bookowl-nest's mock data.
 */
final class FeedDataProvider
{
    public function __construct(
        private readonly ?PostRepository $posts = null,
    ) {}

    /**
     * Home page feed data.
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
     * }
     */
    public function home(): array
    {
        return [
            'greeting' => 'Chào buổi sáng, Minh Anh!',
            'stats' => [
                ['icon' => 'Library', 'label' => 'Tủ sách', 'value' => '15 cuốn', 'href' => '#'],
                ['icon' => 'Star', 'label' => 'Đánh giá', 'value' => '3 mới', 'href' => '#'],
                ['icon' => 'ShoppingBag', 'label' => 'Đơn hàng', 'value' => '1 đang giao', 'href' => '#'],
                ['icon' => 'BookOpen', 'label' => 'Đang đọc', 'value' => '2 cuốn', 'href' => '#'],
            ],
            'categories' => [
                'Văn học',
                'Kinh doanh',
                'Tâm lý học',
                'Khoa học',
                'Tiểu thuyết',
                'Kỹ năng sống',
                'Thiếu nhi',
                'Lịch sử',
            ],
            'hashtags' => [
                '#SachMoiRaMat',
                '#ReviewSach',
                '#TacGiaTre',
                '#DocSachMoiNgay',
                '#KyNangSong',
            ],
            'stories' => [
                ['id' => 'u1', 'name' => 'User 1', 'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u2', 'name' => 'User 2', 'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u3', 'name' => 'User 3', 'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u4', 'name' => 'User 4', 'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u5', 'name' => 'User 5', 'avatar' => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u6', 'name' => 'User 6', 'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u7', 'name' => 'User 7', 'avatar' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&q=80&w=150'],
                ['id' => 'u8', 'name' => 'User 8', 'avatar' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&q=80&w=150'],
            ],
            'hotBooks' => [
                ['id' => 'hot-1', 'title' => 'Sách hot 1', 'author' => 'Tác giả 1', 'price' => 199000, 'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-2', 'title' => 'Sách hot 2', 'author' => 'Tác giả 2', 'price' => 199000, 'image' => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-3', 'title' => 'Sách hot 3', 'author' => 'Tác giả 3', 'price' => 199000, 'image' => 'https://images.unsplash.com/photo-1509021436665-8f07dbf5bf1d?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-4', 'title' => 'Sách hot 4', 'author' => 'Tác giả 4', 'price' => 199000, 'image' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=300'],
                ['id' => 'hot-5', 'title' => 'Sách hot 5', 'author' => 'Tác giả 5', 'price' => 199000, 'image' => 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=300'],
            ],
            'events' => [
                ['id' => 'ev-1', 'title' => 'Ra mắt sách "Khởi nghiệp 4.0"', 'date' => '28 Th2, 2024'],
                ['id' => 'ev-2', 'title' => 'Gặp gỡ tác giả Nguyễn Nhật Ánh', 'date' => '28 Th2, 2024'],
                ['id' => 'ev-3', 'title' => 'Workshop đọc sách hiệu quả', 'date' => '28 Th2, 2024'],
            ],
            'featuredBooks' => [
                ['title' => 'Đắc Nhân Tâm', 'author' => 'Dale Carnegie', 'price' => 169000, 'image' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400'],
                ['title' => 'Tư Duy Phản Biện', 'author' => 'Richard Paul', 'price' => 189000, 'image' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400'],
                ['title' => 'Người Giàu Có Nhất Thành Babylon', 'author' => 'George S. Clason', 'price' => 149000, 'image' => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400'],
            ],
            'posts' => $this->feed(3),
        ];
    }

    /**
     * Community feed posts (DB when available, demo content otherwise).
     *
     * @return list<array<string, mixed>>
     */
    public function feed(int $limit = 3): array
    {
        $dbPosts = $this->databasePosts($limit);

        if ($dbPosts !== []) {
            return $dbPosts;
        }

        return array_slice($this->demoPosts(), 0, $limit);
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
     * Fetch published posts from the database.
     *
     * @return list<array<string, mixed>>
     */
    private function databasePosts(int $limit): array
    {
        if ($this->posts === null) {
            return [];
        }

        try {
            $rows = $this->posts->find([
                'post_type' => 'post',
                'status' => 'publish',
                'per_page' => $limit,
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
            $content = (string) ($row['content'] ?? '');

            if ($title === '' && $content === '') {
                continue;
            }

            $posts[] = [
                'id' => 'post-' . (string) ($row['id'] ?? count($posts)),
                'author' => [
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
}
