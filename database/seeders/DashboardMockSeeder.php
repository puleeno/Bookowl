<?php

declare(strict_types=1);

namespace Database\Seeders;

use Cycle\Database\DatabaseInterface;

class DashboardMockSeeder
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

        $categories = ['Development', 'Performance', 'E-Commerce', 'Design', 'Security'];
        foreach ($categories as $cat) {
            $slug = strtolower(str_replace([' ', '-'], ['-', ''], $cat));
            // normalize slug like development
            $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $cat));
            $slug = trim($slug, '-');
            $existing = $this->db->select('id')->from($termsTable)->where('slug', $slug)->where('taxonomy', 'category')->run()->fetch();
            if (!$existing) {
                $this->db->insert($termsTable)->values([
                    'name' => $cat,
                    'slug' => $slug,
                    'taxonomy' => 'category',
                ])->run();
            }
        }

        $posts = [
            ['title' => 'Introducing SolidJS and Reactive Paradigms', 'author' => 'admin', 'category' => 'Development', 'status' => 'Published', 'date' => '2026-06-12 10:30', 'comments' => 12],
            ['title' => 'Optimizing Web Vitals with PurgeCSS in WordPress', 'author' => 'fuctonoc', 'category' => 'Performance', 'status' => 'Published', 'date' => '2026-06-14 14:15', 'comments' => 5],
            ['title' => 'WooCommerce Modular Architectural Blueprint', 'author' => 'admin', 'category' => 'E-Commerce', 'status' => 'Scheduled', 'date' => '2026-06-20 08:00', 'comments' => 0],
            ['title' => 'Designing the Ultimate Admin Control Console', 'author' => 'editor_lee', 'category' => 'Design', 'status' => 'Draft', 'date' => '2026-06-15 11:22', 'comments' => 2],
            ['title' => 'Securing Headless WordPress: CORS and JWT Best Practices', 'author' => 'fuctonoc', 'category' => 'Security', 'status' => 'Published', 'date' => '2026-06-10 16:45', 'comments' => 18],
        ];

        $statusMap = ['Published' => 'publish', 'Scheduled' => 'future', 'Draft' => 'draft'];

        foreach ($posts as $p) {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $p['title']));
            $slug = trim($slug, '-');
            $existing = $this->db->select('id')->from($postsTable)->where('slug', $slug)->where('type', 'post')->run()->fetch();
            if ($existing) {
                continue;
            }
            $this->db->insert($postsTable)->values([
                'type' => 'post',
                'title' => $p['title'],
                'slug' => $slug,
                'content' => '',
                'status' => $statusMap[$p['status']] ?? 'publish',
                'author_id' => 1,
                'created_at' => $p['date'],
            ])->run();

            $post = $this->db->select('id')->from($postsTable)->where('slug', $slug)->run()->fetch();
            $postId = (int) $post['id'];

            $catSlug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $p['category']));
            $catSlug = trim($catSlug, '-');
            $term = $this->db->select('id')->from($termsTable)->where('slug', $catSlug)->where('taxonomy', 'category')->run()->fetch();
            if ($term) {
                $this->db->insert($relationsTable)->values([
                    'object_id' => $postId,
                    'term_id' => (int) $term['id'],
                ])->run();
            }
        }
    }
}
