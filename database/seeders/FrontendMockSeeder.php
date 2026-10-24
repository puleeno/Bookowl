<?php

declare(strict_types=1);

namespace Database\Seeders;

use Cycle\Database\DatabaseInterface;

class FrontendMockSeeder
{
    public function __construct(protected DatabaseInterface $db) {}

    public function run(): void
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $postsTable = $prefix . 'posts';
        $termsTable = $prefix . 'terms';
        $relationsTable = $prefix . 'term_relationships';

        if (!$this->db->hasTable($postsTable)) {
            return;
        }

        $categories = ['Văn học', 'Kinh doanh', 'Tâm lý', 'Khoa học', 'Tiểu thuyết', 'Kỹ năng', 'Thiếu nhi', 'Lịch sử'];
        foreach ($categories as $cat) {
            $slug = trim(strtolower(preg_replace('/[^a-z0-9]+/u', '-', $cat)), '-');
            $existing = $this->db->select('id')->from($termsTable)->where('slug', $slug)->where('taxonomy', 'category')->run()->fetch();
            if (!$existing) {
                $this->db->insert($termsTable)->values(['name' => $cat, 'slug' => $slug, 'taxonomy' => 'category'])->run();
            }
        }

        $posts = [
            'Vừa đọc xong cuốn "Atomic Habits" của James Clear. Thực sự là một cuốn sách đáng đọc về việc xây dựng thói quen!',
            'Cùng thảo luận về những thói quen nhỏ tạo nên sự thay đổi lớn trong cuốn sách bestseller của James Clear.',
            'Cùng khám phá những bài học thú vị từ cuốn sách của Mark Manson về nghệ thuật sống hạnh phúc.',
        ];
        foreach ($posts as $i => $content) {
            $slug = 'post-frontend-' . ($i + 1);
            $existing = $this->db->select('id')->from($postsTable)->where('slug', $slug)->where('type', 'post')->run()->fetch();
            if ($existing) {
                continue;
            }
            $this->db->insert($postsTable)->values([
                'type' => 'post',
                'title' => 'Bài viết mẫu ' . ($i + 1),
                'slug' => $slug,
                'content' => $content,
                'status' => 'publish',
                'author_id' => 1,
            ])->run();
        }
    }
}
