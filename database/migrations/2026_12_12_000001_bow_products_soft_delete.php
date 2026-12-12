<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_12_12_000001_bow_products_soft_delete
 *
 * Adds the soft-delete flag to bow_products.
 *
 * A product whose Nhanh category is excluded by the sub-site's import
 * settings (BookPressProductImportExtension) is still imported and kept —
 * order history must keep resolving it accurately — but flagged
 * is_deleted=true so storefront listings, product detail and search
 * exclude it. Re-enabling the category clears the flag on the next
 * import. Repositories write the column only when it exists, so installs
 * that have not run this migration yet keep working.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'products';
        if (!$db->hasTable($table)) {
            return;
        }

        $this->addColumn($db, $table, '`is_deleted` TINYINT(1) NOT NULL DEFAULT 0');
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'products';
        if (!$db->hasTable($table)) {
            return;
        }

        try {
            $db->query("ALTER TABLE `{$table}` DROP COLUMN `is_deleted`");
        } catch (\Throwable $e) {
        }
    }

    private function addColumn(DatabaseInterface $db, string $table, string $definition): void
    {
        try {
            $db->query("ALTER TABLE `{$table}` ADD COLUMN {$definition}");
        } catch (\Throwable $e) {
            // Column already exists — migrations must stay idempotent.
        }
    }
};
