<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 003_facebook_crawler_tables
 *
 * Creates tables for Facebook profile book crawling + inventory management:
 *
 *   bow_facebook_profiles   — profiles to crawl, linked to a store, access tokens
 *   bow_facebook_posts      — crawled posts, linked to a product master, stock status
 *   bow_facebook_post_logs  — comment/stock update audit log per post
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->facebookProfiles($db, $prefix);
        $this->facebookPosts($db, $prefix);
        $this->facebookPostLogs($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['facebook_post_logs', 'facebook_posts', 'facebook_profiles'] as $name) {
            $full = $prefix . $name;
            if (!$db->hasTable($full)) {
                continue;
            }
            $table = $db->table($full);
            if ($table instanceof Table) {
                $schema = $table->getSchema();
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function facebookProfiles(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_profiles';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('business_id')->string(64)->nullable(false);
        $schema->column('profile_url')->string(500)->nullable(false);
        $schema->column('page_id')->string(64)->nullable();          // Facebook page ID (from Graph API)
        $schema->column('access_token')->text()->nullable();          // Page access token (encrypted at rest ideally)
        $schema->column('store_id')->string(64)->nullable();          // linked BookPress store
        $schema->column('store_name')->string(255)->nullable();       // denormalized for UI
        $schema->column('crawl_status')->string(32)->nullable(false)->defaultValue('idle'); // idle, crawling, error
        $schema->column('last_crawled_at')->bigInteger()->nullable()->defaultValue(0);
        $schema->column('total_posts')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('total_sold')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('error_message')->text()->nullable();
        $schema->column('payload')->type('longtext')->nullable();     // JSON extra (page name, category, etc.)
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);

        $schema->index(['business_id', 'profile_url'], ['name' => 'idx_fp_biz_url'])->unique();
        $schema->index(['business_id', 'store_id']);
        $schema->index(['crawl_status']);
        $schema->save();
    }

    private function facebookPosts(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_posts';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('business_id')->string(64)->nullable(false);
        $schema->column('profile_id')->bigInteger()->nullable(false);
        $schema->column('post_id')->string(64)->nullable(false);      // Facebook post ID
        $schema->column('master_id')->bigInteger()->nullable();       // linked bow_product_masters.id
        $schema->column('book_title')->string(500)->nullable();       // denormalized from Gemini
        $schema->column('post_url')->string(1000)->nullable();        // facebook.com/.../posts/...
        $schema->column('post_text')->type('longtext')->nullable();   // raw post text
        $schema->column('cover_url')->string(1000)->nullable();       // first image URL
        $schema->column('quantity_on_hand')->bigInteger()->nullable(false)->defaultValue(0); // stock from crawler
        $schema->column('quantity_available')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('price')->bigInteger()->nullable();           // VND
        $schema->column('status')->string(32)->nullable(false)->defaultValue('active'); // active, sold, out_of_stock, draft
        $schema->column('comments_locked')->boolean()->nullable(false)->defaultValue(false);
        $schema->column('sold_comment_posted')->boolean()->nullable(false)->defaultValue(false);
        $schema->column('crawled_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);

        $schema->index(['business_id', 'post_id'], ['name' => 'idx_fposts_biz_post'])->unique();
        $schema->index(['business_id', 'profile_id']);
        $schema->index(['business_id', 'master_id']);
        $schema->index(['status']);
        $schema->index(['comments_locked']);
        $schema->save();
    }

    private function facebookPostLogs(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_post_logs';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('business_id')->string(64)->nullable(false);
        $schema->column('post_id')->string(64)->nullable(false);      // Facebook post ID
        $schema->column('action')->string(32)->nullable(false);       // crawl, mark_sold, lock_comments, update_stock, comment_sold
        $schema->column('old_value')->text()->nullable();
        $schema->column('new_value')->text()->nullable();
        $schema->column('reason')->string(500)->nullable();
        $schema->column('metadata')->type('longtext')->nullable();    // JSON
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);

        $schema->index(['business_id', 'post_id', 'created_at']);
        $schema->index(['action']);
        $schema->save();
    }
};
