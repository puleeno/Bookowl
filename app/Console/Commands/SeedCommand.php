<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Witals\Framework\Console\Command;
use Witals\Framework\Support\ConfigFileWriter;
use Cycle\Database\DatabaseInterface;
use App\Config\ConfigManager;
use PrestoWorld\Modules\Schema\PostRepository;

class SeedCommand extends Command
{
    protected string $name = 'seed';
    protected string $description = 'Seed demo content (pages, posts) with EN + VI translations';

    public function handle(array $args): int
    {
        $this->info('Seeding demo content...');

        $db = app(DatabaseInterface::class);
        $repo = new PostRepository($db);

        $prefix = app(ConfigManager::class)->getTablePrefix();
        $postsTable = $prefix . 'posts';
        $termsTable = $prefix . 'terms';
        $relationsTable = $prefix . 'term_relationships';
        $usersTable = $prefix . 'users';

        if (!$db->hasTable($postsTable)) {
            $this->error("Database not initialized. Table {$postsTable} is missing.");
            return 1;
        }

        $this->line('  Creating admin user...');
        if (!$db->hasTable($usersTable)) {
            $this->error("  {$usersTable} table missing. Run migration first.");
        } else {
            $firstUser = $db->select('id')
                ->from($usersTable)
                ->orderBy('id', 'asc')
                ->limit(1)
                ->run()
                ->fetch();

            $adminEmail = getenv('ADMIN_EMAIL') ?: 'admin@example.com';
            $existing = $db->select('id')
                ->from($usersTable)
                ->where('email', $adminEmail)
                ->run()
                ->fetch();

            if ($existing) {
                $this->line("  - {$adminEmail}: already exists, skipping.");
            } else {
                $now = new \DateTimeImmutable();
                $db->insert($usersTable)->values([
                    'email' => $adminEmail,
                    'username' => getenv('ADMIN_USERNAME') ?: 'admin',
                    'password_hash' => password_hash(getenv('ADMIN_PASSWORD') ?: 'admin123', PASSWORD_DEFAULT),
                    'display_name' => 'Administrator',
                    'role' => 'administrator',
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->run();
                $this->line("  - {$adminEmail}: created.");
            }

            if (!$firstUser && !$existing) {
                $firstUser = $db->select('id')
                    ->from($usersTable)
                    ->where('email', $adminEmail)
                    ->run()
                    ->fetch();
            }
            if (!$firstUser && $existing) {
                $firstUser = $existing;
            }
            if (is_array($firstUser) && isset($firstUser['id'])) {
                (new \PrestoWorld\AccessControl\FirstUserRootAssigner($db, $prefix))
                    ->assign((string) $firstUser['id']);
                $this->line("  - Root role assigned to first user (ID {$firstUser['id']}).");
            }
        }

        $this->line('  Creating pages...');

        $pages = [
            'home' => [
                'en' => ['title' => 'Home', 'slug' => 'home', 'content' => '<p>Welcome to PrestoWorld. This is a demo site built with the PrestoWorld CMS.</p>'],
                'vi' => ['title' => 'Trang chủ', 'slug' => 'trang-chu', 'content' => '<p>Chào mừng đến với PrestoWorld. Đây là trang web demo được xây dựng với PrestoWorld CMS.</p>'],
            ],
            'about' => [
                'en' => ['title' => 'About Us', 'slug' => 'about', 'content' => '<p>PrestoWorld is a modern, WordPress-compatible content management system built for performance and multilingual support.</p>'],
                'vi' => ['title' => 'Về chúng tôi', 'slug' => 've-chung-toi', 'content' => '<p>PrestoWorld là hệ thống quản lý nội dung hiện đại, tương thích WordPress, được xây dựng cho hiệu suất cao và hỗ trợ đa ngôn ngữ.</p>'],
            ],
        ];

        foreach ($pages as $key => $locales) {
            $slug = $locales['en']['slug'];

            $existing = $db->select('id')
                ->from($postsTable)
                ->where('slug', $slug)
                ->where('type', 'page')
                ->run()
                ->fetch();

            if ($existing) {
                $this->line("  - {$locales['en']['title']}: already exists, skipping.");
                continue;
            }

            $db->insert($postsTable)->values([
                'type' => 'page',
                'title' => $locales['en']['title'],
                'slug' => $slug,
                'content' => $locales['en']['content'],
                'status' => 'publish',
                'author_id' => 1,
            ])->run();

            $post = $db->select('id')
                ->from($postsTable)
                ->where('slug', $slug)
                ->run()
                ->fetch();

            $postId = (int) $post['id'];

            // Save EN "translation" (marks source language)
            $repo->saveTranslation($postId, 'en', [
                'title' => $locales['en']['title'],
                'slug' => $slug,
                'content' => $locales['en']['content'],
                'element_type' => 'post_page',
            ]);

            // Save VI translation
            $repo->saveTranslation($postId, 'vi', [
                'title' => $locales['vi']['title'],
                'slug' => $locales['vi']['slug'],
                'content' => $locales['vi']['content'],
                'element_type' => 'post_page',
            ]);

            $this->line("  - {$locales['en']['title']} / {$locales['vi']['title']}: created.");
        }

        // Map homepage via config
        $this->line('  Setting homepage mapping...');
        $templatesFile = $this->app->basePath('config/templates.php');
        if (file_exists($templatesFile)) {
            $config = include $templatesFile;
            if (!isset($config['mapping']['/'])) {
                $config['mapping']['/'] = 'page';
                $config['mapping']['/home'] = 'page';
                ConfigFileWriter::write($templatesFile, $config);
                $this->line('  - config/templates.php updated safely.');
            }
        }

        // Create categories
        $this->line('  Creating categories...');
        $categories = [
            ['name' => 'Tin Game', 'slug' => 'tin-game'],
            ['name' => 'Công Nghệ', 'slug' => 'cong-nghe'],
            ['name' => 'Esports', 'slug' => 'esports'],
        ];

        foreach ($categories as $cat) {
            $existing = $db->select('id')
                ->from($termsTable)
                ->where('slug', $cat['slug'])
                ->where('taxonomy', 'category')
                ->run()
                ->fetch();

            if ($existing) {
                $this->line("  - {$cat['name']}: already exists, skipping.");
                continue;
            }

            $db->insert($termsTable)->values([
                'name' => $cat['name'],
                'slug' => $cat['slug'],
                'taxonomy' => 'category',
            ])->run();

            $this->line("  - {$cat['name']}: created.");
        }

        // Seed demo posts to bow_posts to match bookowl-nest mockData for home feed
        $this->line('  Creating demo posts (bookowl-nest style)...');
        $nowTs = time();
        $demoHomePosts = [
            [
                'title' => 'Tâm lý học người Việt & Hành trình chữa lành sâu sắc: "Đại Dương Đen"',
                'slug' => 'tam-ly-hoc-nguoi-viet-dai-duong-den',
                'content' => '<p>Tâm lý học người Việt & Hành trình chữa lành sâu sắc: "Đại Dương Đen" - Cuốn sách mở ra góc nhìn đầy thấu cảm về thế giới nội tâm của người trẻ 📖✨</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 20 * 60),
            ],
            [
                'title' => 'Thanh lý trọn bộ Harry Potter bản bìa cứng Minh Long',
                'slug' => 'thanh-ly-tron-bo-harry-potter-bia-cung',
                'content' => '<p>Thanh lý trọn bộ Harry Potter bản bìa cứng Minh Long mới 98%, bọc nylon bảo quản kỹ càng - Siêu phẩm cho bạn nào mê sưu tầm ⚡🧙‍♂️</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 60 * 60),
            ],
            [
                'title' => 'Xu hướng sách tâm lý & kỹ năng sống hot nhất 2026',
                'slug' => 'xu-huong-sach-tam-ly-ky-nang-song-hot-nhat-2026',
                'content' => '<p>Xu hướng sách tâm lý & kỹ năng sống hot nhất 2026 🧘‍♀️✨ Buổi giao lưu tác giả & thảo luận cuốn "Hiểu Về Trái Tim" tuần này tại BookHub Cafe!</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 2 * 60 * 60),
            ],
            [
                'title' => 'Review Sapiens: Lược Sử Loài Người',
                'slug' => 'review-sapiens-luoc-su-loai-nguoi',
                'content' => '<p>Vừa hoàn thành xong "Sapiens - Lược Sử Loài Người". Thật sự choáng ngợp bởi tư duy của Yuval Noah Harari. Ai có cuốn "Homo Deus" đổi đọc chung không ạ? 🧠📚</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 4 * 60 * 60),
            ],
            [
                'title' => 'Giảm giá sớm đến 50% cho bộ sách kỹ năng sống',
                'slug' => 'giam-gia-sach-ky-nang-song',
                'content' => '<p>Giảm giá sớm đến 50% cho bộ sách kỹ năng sống tuần này. Nhanh tay sắm trước khi hết hàng! 🎁📚</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 6 * 60 * 60),
            ],
            [
                'title' => 'Sách cổ hiếm: Người Giàu Có Nhất Thành Babylon',
                'slug' => 'sach-co-hiem-nguoi-giau-co-nhat-thanh-babylon',
                'content' => '<p>Tìm thấy cuốn "Người Giàu Có Nhất Thành Babylon" bản in đầu 1938, bảo tồn tuyệt đẹp. Dành cho collector đam mê sách cổ. 🏺</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 9 * 60 * 60),
            ],
            [
                'title' => 'Review cuốn Sapiens thay đổi cách nhìn về nhân loại',
                'slug' => 'review-sapiens-thay-doi-cach-nhin-nhan-loai',
                'content' => '<p>Review cuốn "Sapiens: Lược Sử Loài Người" - một cuốn sách thay đổi cách nhìn về nhân loại. Bạn đã đọc chưa? 🧠</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 12 * 60 * 60),
            ],
            [
                'title' => 'CLB Sách Cổ Việt Nam: Gặp gỡ tác giả cuối tuần',
                'slug' => 'clb-sach-co-viet-nam-gap-go-tac-gia-cuoi-tuan',
                'content' => '<p>Buổi gặp gỡ tác giả cuối tuần này tại BookHub Cafe. Gần 50 thành viên đã đăng ký tham gia. Hẹn gặp các bạn! ☕📖</p>',
                'created_at' => date('Y-m-d H:i:s', $nowTs - 18 * 60 * 60),
            ],
        ];
        try {
            $db->execute("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (\Throwable $e) {
        }
        foreach ($demoHomePosts as $dp) {
            $existing = $db->select('id')->from($postsTable)->where('slug', $dp['slug'])->where('type', 'post')->run()->fetch();
            if ($existing) {
                continue;
            }
            $db->insert($postsTable)->values([
                'type' => 'post',
                'title' => $dp['title'],
                'slug' => $dp['slug'],
                'content' => $dp['content'],
                'status' => 'publish',
                'author_id' => 1,
                'created_at' => $dp['created_at'],
                'updated_at' => $dp['created_at'],
            ])->run();
            $this->line("  - {$dp['title']}: created.");
        }
        $this->line("  - Home feed demo posts seeded (bookowl-nest style).");

        // Seed social feed posts (home page social news feed reads bow_social_posts)
        // Demo data ported from bookowl-nest src/data/mockData.ts (INITIAL_POSTS)
        $this->line('  Seeding social feed posts...');
        $socialPostsTable = $prefix . 'social_posts';
        if ($db->hasTable($socialPostsTable)) {
            try {
                $db->execute("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (\Throwable $e) {
            }
            $now = time();
            $socialPosts = [
                [
                    'external_id' => 'post-1',
                    'user_id' => 'user-1',
                    'user_name' => 'Quán Sách Tri Thức',
                    'user_avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Tâm lý học người Việt & Hành trình chữa lành sâu sắc: "Đại Dương Đen" - Cuốn sách mở ra góc nhìn đầy thấu cảm về thế giới nội tâm của người trẻ 📖✨',
                    'images' => json_encode(['https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=800']),
                    'status' => 'published',
                    'like_count' => 128,
                    'comment_count' => 32,
                    'share_count' => 5,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'book_title' => 'Đại Dương Đen - Những Câu Chuyện Về Trầm Cảm',
                        'book_author' => 'Đặng Hoàng Giang',
                        'book_price' => 125000,
                        'category_tag' => 'banchay',
                        'action_type' => 'buy_direct',
                    ]),
                    'created_at' => $now - 20 * 60,
                    'updated_at' => $now - 20 * 60,
                ],
                [
                    'external_id' => 'post-2',
                    'user_id' => 'user-2',
                    'user_name' => 'Tiệm Sách Cũ BookHub',
                    'user_avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Thanh lý trọn bộ Harry Potter bản bìa cứng Minh Long mới 98%, bọc nylon bảo quản kỹ càng - Siêu phẩm cho bạn nào mê sưu tầm ⚡🧙‍♂️',
                    'images' => json_encode(['https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=800']),
                    'status' => 'published',
                    'like_count' => 89,
                    'comment_count' => 15,
                    'share_count' => 8,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'book_title' => 'Harry Potter Trọn Bộ 7 Tập (Bìa Cứng Cũ 98%)',
                        'book_author' => 'J.K. Rowling',
                        'book_price' => 350000,
                        'category_tag' => 'sachcu',
                        'action_type' => 'buy_marketplace',
                    ]),
                    'created_at' => $now - 60 * 60,
                    'updated_at' => $now - 60 * 60,
                ],
                [
                    'external_id' => 'post-3',
                    'user_id' => 'user-3',
                    'user_name' => 'CLB Đọc Sách Nhã Nam',
                    'user_avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Xu hướng sách tâm lý & kỹ năng sống hot nhất 2026 🧘‍♀️✨ Buổi giao lưu tác giả & thảo luận cuốn "Hiểu Về Trái Tim" tuần này tại BookHub Cafe!',
                    'images' => json_encode(['https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&q=80&w=800']),
                    'status' => 'published',
                    'like_count' => 245,
                    'comment_count' => 56,
                    'share_count' => 12,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'book_title' => 'Hiểu Về Trái Tim - Nghệ Thuật Sống Hạnh Phúc',
                        'book_author' => 'Thầy Minh Niệm',
                        'book_price' => 110000,
                        'category_tag' => 'clb',
                        'action_type' => 'follow_club',
                    ]),
                    'created_at' => $now - 2 * 60 * 60,
                    'updated_at' => $now - 2 * 60 * 60,
                ],
                [
                    'external_id' => 'post-4',
                    'user_id' => 'user-4',
                    'user_name' => 'Minh Anh Đọc Sách',
                    'user_avatar' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Vừa hoàn thành xong "Sapiens - Lược Sử Loài Người". Thật sự choáng ngợp bởi tư duy của Yuval Noah Harari. Ai có cuốn "Homo Deus" đổi đọc chung không ạ? 🧠📚',
                    'images' => json_encode(['https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=800']),
                    'status' => 'published',
                    'like_count' => 172,
                    'comment_count' => 41,
                    'share_count' => 19,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'book_title' => 'Sapiens: Lược Sử Loài Người',
                        'book_author' => 'Yuval Noah Harari',
                        'book_price' => 168000,
                        'category_tag' => 'review',
                        'action_type' => 'read_sample',
                    ]),
                    'created_at' => $now - 4 * 60 * 60,
                    'updated_at' => $now - 4 * 60 * 60,
                ],
                [
                    'external_id' => 'post-5',
                    'user_id' => 'user-5',
                    'user_name' => 'Nhà Sách Phương Nam',
                    'user_avatar' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Giảm giá sớm até 50% cho bộ sách kỹ năng sống tuần này. Nhanh tay sắm trước khi hết hàng! 🎁📚',
                    'images' => json_encode(['https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=800']),
                    'status' => 'published',
                    'like_count' => 64,
                    'comment_count' => 18,
                    'share_count' => 4,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'book_title' => 'Tâm Lý Học Về Tiền',
                        'book_author' => 'Morgan Housel',
                        'book_price' => 148000,
                        'category_tag' => 'banchay',
                        'action_type' => 'buy_direct',
                    ]),
                    'created_at' => $now - 6 * 60 * 60,
                    'updated_at' => $now - 6 * 60 * 60,
                ],
                [
                    'external_id' => 'post-6',
                    'user_id' => 'user-1',
                    'user_name' => 'Sách Cũ Hà Nội',
                    'user_avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Tìm thấy cuốn "Người Giàu Có Nhất Thành Babylon" bản in đầu 1938, bảo tồn tuyệt đẹp. Dành cho collector đam mê sách cổ. 🏺',
                    'images' => json_encode(['https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=800']),
                    'status' => 'published',
                    'like_count' => 310,
                    'comment_count' => 84,
                    'share_count' => 22,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'book_title' => 'Cây Cam Ngọt Của Tôi',
                        'book_author' => 'José Mauro de Vasconcelos',
                        'book_price' => 95000,
                        'category_tag' => 'sachcu',
                        'action_type' => 'read_sample',
                    ]),
                    'created_at' => $now - 9 * 60 * 60,
                    'updated_at' => $now - 9 * 60 * 60,
                ],
                [
                    'external_id' => 'post-7',
                    'user_id' => 'user-4',
                    'user_name' => 'Trần Hương',
                    'user_avatar' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Review cuốn "Sapiens: Lược Sử Loài Người" - một cuốn sách thay đổi cách nhìn về nhân loại. Bạn đã đọc chưa? 🧠',
                    'images' => json_encode(['https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=800']),
                    'status' => 'published',
                    'like_count' => 512,
                    'comment_count' => 134,
                    'share_count' => 38,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'book_title' => 'Sapiens: Lược Sử Loài Người',
                        'book_author' => 'Yuval Noah Harari',
                        'book_price' => 168000,
                        'category_tag' => 'review',
                        'action_type' => 'buy_direct',
                    ]),
                    'created_at' => $now - 12 * 60 * 60,
                    'updated_at' => $now - 12 * 60 * 60,
                ],
                [
                    'external_id' => 'post-8',
                    'user_id' => 'user-3',
                    'user_name' => 'CLB Sách Cổ Việt Nam',
                    'user_avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Buổi gặp gỡ tác giả cuối tuần này tại BookHub Cafe. Gần 50 thành viên đã đăng ký tham gia. Hẹn gặp các bạn! ☕📖',
                    'images' => null,
                    'status' => 'published',
                    'like_count' => 189,
                    'comment_count' => 45,
                    'share_count' => 15,
                    'save_count' => 0,
                    'view_count' => 0,
                    'payload' => json_encode([
                        'category_tag' => 'clb',
                        'action_type' => 'follow_club',
                    ]),
                    'created_at' => $now - 18 * 60 * 60,
                    'updated_at' => $now - 18 * 60 * 60,
                ],
            ];
            foreach ($socialPosts as $sp) {
                $existing = $db->select('id')->from($socialPostsTable)->where('external_id', $sp['external_id'])->run()->fetch();
                if ($existing) {
                    continue;
                }
                // PK là UUID string (không còn auto-increment). Dùng UUID v5
                // deterministic theo external_id để re-run không tạo trùng.
                $uuid = \PrestoWorld\Core\Uuid::v5(
                    \PrestoWorld\Core\Uuid::NS_URL,
                    'bow_social_posts:' . $sp['external_id'],
                );
                $db->insert($socialPostsTable)->values(array_merge($sp, [
                    'id' => $uuid,
                    'business_id' => '',
                    'created_at' => $sp['created_at'],
                    'updated_at' => $sp['updated_at'],
                ]))->run();
                $this->line("  - {$sp['external_id']} ({$uuid}): created.");
            }
            $this->line('  - Social feed posts seeded.');
        } else {
            $this->line('  - bow_social_posts table missing, skipping.');
        }

        // Seed AccessControl (RBAC + module permissions + user groups)
        $this->line('  Seeding access control...');
        try {
            $access = app(\PrestoWorld\AccessControl\AccessControlManager::class);
            $modulePerm = app(\PrestoWorld\AccessControl\ModulePermissionManager::class);
            $seeder = new \Database\Seeders\AccessControlSeeder(app(\Witals\Framework\Application::class), $access, $modulePerm);
            $seeder->run();
            $this->line('  - Access control seeded.');
        } catch (\Throwable $e) {
            $this->error('  Access control seeding failed: ' . $e->getMessage());
        }

        // Seed dashboard mock data (posts/categories from mockData.ts)
        $this->line('  Seeding dashboard mock data...');
        try {
            $seeder = new \Database\Seeders\DashboardMockSeeder($db);
            $seeder->run();
            $this->line('  - Dashboard mock data seeded.');
        } catch (\Throwable $e) {
            $this->error('  Dashboard mock seeding failed: ' . $e->getMessage());
        }

        // Seed frontend mock data
        $this->line('  Seeding frontend mock data...');
        try {
            $seeder = new \Database\Seeders\FrontendMockSeeder($db);
            $seeder->run();
            $this->line('  - Frontend mock data seeded.');
        } catch (\Throwable $e) {
            $this->error('  Frontend mock seeding failed: ' . $e->getMessage());
        }

        // Seed BookPress demo store + subsite (multi-tenancy: 1 store owner → 1 demo bookpress)
        $this->line('  Seeding BookPress demo...');
        try {
            $seeder = new \Database\Seeders\BookPressDemoSeeder($db);
            $seeder->run();
            $this->line('  - BookPress demo store + subsite seeded (http://localhost/bookpress/demo-bookpress).');
        } catch (\Throwable $e) {
            $this->error('  BookPress demo seeding failed: ' . $e->getMessage());
        }

        $this->info('Seed complete!');
        $this->line('Created:');
        $this->line('  - Home / Trang chủ');
        $this->line('  - About Us / Về chúng tôi');
        $this->line('  - Categories: Tin Game, Công Nghệ, Esports');
        $this->line('  - Posts: 3 demo posts');

        return 0;
    }
}
