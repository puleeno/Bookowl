<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->createProductAuthors($db, $prefix);
        $this->createProductMasterAuthors($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['product_master_authors', 'product_authors'] as $name) {
            $full = $prefix . $name;
            try {
                $db->query("DROP TABLE IF EXISTS `{$full}`");
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    private function createProductAuthors(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_authors';
        if ($db->hasTable($name)) {
            return;
        }
        $db->query("
            CREATE TABLE `{$name}` (
                `id` BIGINT NOT NULL AUTO_INCREMENT,
                `business_id` VARCHAR(64) NOT NULL,
                `external_id` VARCHAR(64) NOT NULL,
                `name` VARCHAR(255) NOT NULL,
                `slug` VARCHAR(600) DEFAULT NULL,
                `bio` TEXT DEFAULT NULL,
                `avatar` VARCHAR(500) DEFAULT NULL,
                `birth_date` DATE DEFAULT NULL,
                `nationality` VARCHAR(100) DEFAULT NULL,
                `gender` VARCHAR(20) DEFAULT NULL,
                `language` VARCHAR(50) DEFAULT NULL,
                `social_links` TEXT DEFAULT NULL,
                `awards` TEXT DEFAULT NULL,
                `representative_works` TEXT DEFAULT NULL,
                `meta_title` VARCHAR(255) DEFAULT NULL,
                `meta_description` TEXT DEFAULT NULL,
                `meta_keywords` TEXT DEFAULT NULL,
                `status` VARCHAR(32) NOT NULL DEFAULT 'active',
                `payload` LONGTEXT DEFAULT NULL,
                `created_at` BIGINT NOT NULL DEFAULT 0,
                `updated_at` BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_pa_biz_ext` (`business_id`, `external_id`),
                KEY `idx_pa_biz_slug` (`business_id`, `slug`),
                KEY `idx_pa_biz_status` (`business_id`, `status`),
                KEY `idx_pa_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function createProductMasterAuthors(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_master_authors';
        if ($db->hasTable($name)) {
            return;
        }
        $db->query("
            CREATE TABLE `{$name}` (
                `id` BIGINT NOT NULL AUTO_INCREMENT,
                `business_id` VARCHAR(64) NOT NULL,
                `master_id` BIGINT NOT NULL,
                `author_id` BIGINT NOT NULL,
                `author_order` INT NOT NULL DEFAULT 0,
                `role` VARCHAR(50) DEFAULT NULL,
                `created_at` BIGINT NOT NULL DEFAULT 0,
                `updated_at` BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_pma_biz_master_author` (`business_id`, `master_id`, `author_id`),
                KEY `idx_pma_biz_author` (`business_id`, `author_id`),
                KEY `idx_pma_master` (`master_id`),
                KEY `idx_pma_biz_master_order` (`business_id`, `master_id`, `author_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
};
