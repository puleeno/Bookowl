<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->createProductPublishers($db, $prefix);
        $this->createProductMasterPublishers($db, $prefix);
        $this->createProductPrintPlaces($db, $prefix);
        $this->createProductMasterPrintPlaces($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['product_master_print_places', 'product_print_places', 'product_master_publishers', 'product_publishers'] as $name) {
            $full = $prefix . $name;
            try {
                $db->query("DROP TABLE IF EXISTS `{$full}`");
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    private function createProductPublishers(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_publishers';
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
                `address` TEXT DEFAULT NULL,
                `phone` VARCHAR(50) DEFAULT NULL,
                `email` VARCHAR(255) DEFAULT NULL,
                `website` VARCHAR(500) DEFAULT NULL,
                `tax_code` VARCHAR(100) DEFAULT NULL,
                `description` TEXT DEFAULT NULL,
                `logo` VARCHAR(500) DEFAULT NULL,
                `meta_title` VARCHAR(255) DEFAULT NULL,
                `meta_description` TEXT DEFAULT NULL,
                `meta_keywords` TEXT DEFAULT NULL,
                `status` VARCHAR(32) NOT NULL DEFAULT 'active',
                `payload` LONGTEXT DEFAULT NULL,
                `created_at` BIGINT NOT NULL DEFAULT 0,
                `updated_at` BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_pp_biz_ext` (`business_id`, `external_id`),
                KEY `idx_pp_biz_slug` (`business_id`, `slug`),
                KEY `idx_pp_biz_status` (`business_id`, `status`),
                KEY `idx_pp_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function createProductMasterPublishers(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_master_publishers';
        if ($db->hasTable($name)) {
            return;
        }
        $db->query("
            CREATE TABLE `{$name}` (
                `id` BIGINT NOT NULL AUTO_INCREMENT,
                `business_id` VARCHAR(64) NOT NULL,
                `master_id` BIGINT NOT NULL,
                `publisher_id` BIGINT NOT NULL,
                `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_pmp_biz_master_pub` (`business_id`, `master_id`, `publisher_id`),
                KEY `idx_pmp_biz_pub` (`business_id`, `publisher_id`),
                KEY `idx_pmp_master` (`master_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function createProductPrintPlaces(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_print_places';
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
                `address` TEXT DEFAULT NULL,
                `phone` VARCHAR(50) DEFAULT NULL,
                `city` VARCHAR(100) DEFAULT NULL,
                `province` VARCHAR(100) DEFAULT NULL,
                `description` TEXT DEFAULT NULL,
                `meta_title` VARCHAR(255) DEFAULT NULL,
                `meta_description` TEXT DEFAULT NULL,
                `meta_keywords` TEXT DEFAULT NULL,
                `status` VARCHAR(32) NOT NULL DEFAULT 'active',
                `payload` LONGTEXT DEFAULT NULL,
                `created_at` BIGINT NOT NULL DEFAULT 0,
                `updated_at` BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_ppl_biz_ext` (`business_id`, `external_id`),
                KEY `idx_ppl_biz_slug` (`business_id`, `slug`),
                KEY `idx_ppl_biz_status` (`business_id`, `status`),
                KEY `idx_ppl_name` (`name`),
                KEY `idx_ppl_city` (`city`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function createProductMasterPrintPlaces(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_master_print_places';
        if ($db->hasTable($name)) {
            return;
        }
        $db->query("
            CREATE TABLE `{$name}` (
                `id` BIGINT NOT NULL AUTO_INCREMENT,
                `business_id` VARCHAR(64) NOT NULL,
                `master_id` BIGINT NOT NULL,
                `print_place_id` BIGINT NOT NULL,
                `created_at` BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_pmpl_biz_master_place` (`business_id`, `master_id`, `print_place_id`),
                KEY `idx_pmpl_biz_place` (`business_id`, `print_place_id`),
                KEY `idx_pmpl_master` (`master_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
};
