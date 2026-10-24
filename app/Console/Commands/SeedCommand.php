<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Witals\Framework\Console\Command;
use Witals\Framework\Support\ConfigFileWriter;
use Cycle\Database\DatabaseInterface;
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

        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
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

        // Create demo posts
        $this->line('  Creating demo posts...');
        $posts = [
            [
                'title' => 'Tin Game Mới Nhất 2026',
                'slug' => 'tin-game-moi-nhat-2026',
                'content' => '<p>Cập nhật tin tức game mới nhất trong năm 2026.</p>',
                'category' => 'tin-game',
            ],
            [
                'title' => 'Công Nghệ AI Trong Game',
                'slug' => 'cong-nghe-ai-trong-game',
                'content' => '<p>AI đang thay đổi ngành công nghiệp game như thế nào.</p>',
                'category' => 'cong-nghe',
            ],
            [
                'title' => 'Giải Đấu Esports Quốc Tế',
                'slug' => 'giai-dau-esports-quoc-te',
                'content' => '<p>Tổng hợp các giải đấu esports quốc tế lớn nhất.</p>',
                'category' => 'esports',
            ],
        ];

        foreach ($posts as $postData) {
            $existing = $db->select('id')
                ->from($postsTable)
                ->where('slug', $postData['slug'])
                ->where('type', 'post')
                ->run()
                ->fetch();

            if ($existing) {
                $this->line("  - {$postData['title']}: already exists, skipping.");
                continue;
            }

            $db->insert($postsTable)->values([
                'type' => 'post',
                'title' => $postData['title'],
                'slug' => $postData['slug'],
                'content' => $postData['content'],
                'status' => 'publish',
                'author_id' => 1,
            ])->run();

            $post = $db->select('id')
                ->from($postsTable)
                ->where('slug', $postData['slug'])
                ->run()
                ->fetch();

            $postId = (int) $post['id'];

            // Get category term id
            $term = $db->select('id')
                ->from($termsTable)
                ->where('slug', $postData['category'])
                ->where('taxonomy', 'category')
                ->run()
                ->fetch();

            if ($term) {
                $db->insert($relationsTable)->values([
                    'object_id' => $postId,
                    'term_id' => (int) $term['id'],
                ])->run();
            }

            $this->line("  - {$postData['title']}: created.");
        }

        // Seed social feed posts (home page social news feed reads bow_social_posts)
        $this->line('  Seeding social feed posts...');
        $socialPostsTable = $prefix . 'social_posts';
        if ($db->hasTable($socialPostsTable)) {
            $socialPosts = [
                [
                    'external_id' => 'social-1',
                    'user_id' => 'user-1',
                    'user_name' => 'Admin',
                    'user_avatar' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&q=80&w=150',
                    'type' => 'status',
                    'content' => 'Chào mừng đến với BookOwl - cộng đồng đọc sách & mạng xã hội!',
                    'status' => 'published',
                    'like_count' => 12,
                    'comment_count' => 3,
                ],
                [
                    'external_id' => 'social-2',
                    'user_id' => 'user-2',
                    'user_name' => 'Biên tập viên',
                    'type' => 'book_review',
                    'content' => 'Vừa đọc xong "Dėl tội và trừng phạt" của Dostoievsky. Một tác phẩm kinh điển không thể bỏ qua.',
                    'status' => 'published',
                    'like_count' => 25,
                    'comment_count' => 7,
                ],
                [
                    'external_id' => 'social-3',
                    'user_id' => 'user-3',
                    'user_name' => 'Tác giả',
                    'type' => 'status',
                    'content' => 'Sắp ra mắt cuốn sách mới về công nghệ AI trong game. Đang chốt bản trình bày.',
                    'status' => 'published',
                    'like_count' => 8,
                    'comment_count' => 2,
                ],
            ];
            $now = time();
            foreach ($socialPosts as $sp) {
                $existing = $db->select('id')->from($socialPostsTable)->where('external_id', $sp['external_id'])->run()->fetch();
                if ($existing) {
                    continue;
                }
                $db->insert($socialPostsTable)->values(array_merge($sp, [
                    'business_id' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]))->run();
                $this->line("  - {$sp['external_id']}: created.");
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
