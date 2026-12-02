<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->facebookCrawlJobs($db, $prefix);
        $this->facebookCrawlJobResults($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['facebook_crawl_job_results', 'facebook_crawl_jobs'] as $name) {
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

    private function facebookCrawlJobs(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_crawl_jobs';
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
        $schema->column('profile_id')->bigInteger()->nullable();       // linked bow_facebook_profiles.id
        $schema->column('profile_url')->string(500)->nullable(false);  // Facebook profile/page URL
        $schema->column('store_id')->string(64)->nullable();           // linked BookPress store
        $schema->column('store_name')->string(255)->nullable();
        $schema->column('crawl_method')->string(32)->nullable(false)->defaultValue('cdp'); // cdp, graph_api
        $schema->column('headless')->boolean()->nullable(false)->defaultValue(true);
        $schema->column('max_posts')->bigInteger()->nullable(false)->defaultValue(20);
        $schema->column('status')->string(32)->nullable(false)->defaultValue('pending'); // pending, running, completed, error, cancelled
        $schema->column('posts_found')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('posts_saved')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('posts_skipped_sold')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('posts_skipped_no_image')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('posts_skipped_no_book')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('error_message')->text()->nullable();
        $schema->column('started_at')->bigInteger()->nullable()->defaultValue(0);
        $schema->column('finished_at')->bigInteger()->nullable()->defaultValue(0);
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);

        $schema->index(['business_id', 'status']);
        $schema->index(['business_id', 'profile_id']);
        $schema->index(['status']);
        $schema->save();
    }

    private function facebookCrawlJobResults(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_crawl_job_results';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('job_id')->bigInteger()->nullable(false);
        $schema->column('business_id')->string(64)->nullable(false);
        $schema->column('post_id')->string(64)->nullable(false);       // Facebook post ID
        $schema->column('post_url')->string(1000)->nullable();
        $schema->column('post_text')->type('longtext')->nullable();
        $schema->column('timestamp')->bigInteger()->nullable()->defaultValue(0);
        $schema->column('images')->type('longtext')->nullable();        // JSON array of image URLs
        $schema->column('comments')->type('longtext')->nullable();      // JSON array of comments
        $schema->column('is_sold')->boolean()->nullable(false)->defaultValue(false);
        $schema->column('gemini_title')->string(500)->nullable();       // Gemini extracted title
        $schema->column('gemini_author')->string(255)->nullable();
        $schema->column('gemini_publisher')->string(255)->nullable();
        $schema->column('gemini_price')->bigInteger()->nullable();      // VND
        $schema->column('gemini_isbn')->string(32)->nullable();
        $schema->column('gemini_confidence')->string(16)->nullable();   // 0-1
        $schema->column('master_id')->bigInteger()->nullable();         // linked bow_product_masters.id
        $schema->column('linked')->boolean()->nullable(false)->defaultValue(false);
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);

        $schema->index(['job_id']);
        $schema->index(['business_id', 'post_id'], ['name' => 'idx_fcjr_biz_post'])->unique();
        $schema->index(['master_id']);
        $schema->index(['linked']);
        $schema->save();
    }
};
