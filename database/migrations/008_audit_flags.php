<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 008_audit_flags
 *
 * Adds ai_audit & manual_audit flags to BookCatalog tables.
 * Both default to false. manual_audit takes precedence: when true, the record
 * is excluded from AI tools and is reserved for manual editing only.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->addAuditColumns($db, $prefix, 'product_masters');
        $this->addAuditColumns($db, $prefix, 'product_variants');
        $this->addAuditColumns($db, $prefix, 'product_variant_options');
        $this->addAuditColumns($db, $prefix, 'channel_products');
        $this->addAuditColumns($db, $prefix, 'product_authors');
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['product_masters', 'product_variants', 'product_variant_options', 'channel_products', 'product_authors'] as $name) {
            $full = $prefix . $name;
            if (!$db->hasTable($full)) {
                continue;
            }
            try {
                $db->query("ALTER TABLE `{$full}` DROP COLUMN IF EXISTS `ai_audit`");
            } catch (\Throwable $e) {
            }
            try {
                $db->query("ALTER TABLE `{$full}` DROP COLUMN IF EXISTS `manual_audit`");
            } catch (\Throwable $e) {
            }
        }
    }

    private function addAuditColumns(DatabaseInterface $db, string $prefix, string $tableName): void
    {
        $full = $prefix . $tableName;
        if (!$db->hasTable($full)) {
            return;
        }

        try {
            $db->query("ALTER TABLE `{$full}` ADD COLUMN `ai_audit` TINYINT(1) NOT NULL DEFAULT 0");
        } catch (\Throwable $e) {
        }
        try {
            $db->query("ALTER TABLE `{$full}` ADD COLUMN `manual_audit` TINYINT(1) NOT NULL DEFAULT 0");
        } catch (\Throwable $e) {
        }
    }
};