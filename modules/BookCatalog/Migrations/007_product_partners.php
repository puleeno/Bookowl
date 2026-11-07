<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->createProductPartners($db, $prefix);
        $this->createProductMasterPartners($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['product_master_partners', 'product_partners'] as $name) {
            $full = $prefix . $name;
            try {
                $db->query("DROP TABLE IF EXISTS `{$full}`");
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }

    private function createProductPartners(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_partners';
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
                UNIQUE KEY `idx_ppn_biz_ext` (`business_id`, `external_id`),
                KEY `idx_ppn_biz_slug` (`business_id`, `slug`),
                KEY `idx_ppn_biz_status` (`business_id`, `status`),
                KEY `idx_ppn_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function createProductMasterPartners(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_master_partners';
        if ($db->hasTable($name)) {
            return;
        }
        $db->query("
            CREATE TABLE `{$name}` (
                `id` BIGINT NOT NULL AUTO_INCREMENT,
                `business_id` VARCHAR(64) NOT NULL,
                `master_id` BIGINT NOT NULL,
                `partner_id` BIGINT NOT NULL,
                `created_at` BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_pmpn_biz_master_partner` (`business_id`, `master_id`, `partner_id`),
                KEY `idx_pmpn_biz_partner` (`business_id`, `partner_id`),
                KEY `idx_pmpn_master` (`master_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
};
