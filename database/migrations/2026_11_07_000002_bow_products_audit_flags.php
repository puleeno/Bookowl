<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2026_11_07_000002_bow_products_audit_flags
 *
 * Adds the validation/audit state columns to bow_products (mirrors
 * BookCatalog 008_audit_flags):
 *
 * - ai_audit / manual_audit — both default false = pending audit (same
 *   semantics as BookCatalog: manual_audit=true = reserved for manual
 *   editing, excluded from AI tools);
 * - validation_errors — JSON {field: [messages]} written by the Nhanh.vn
 *   import validator. A product failing validation is still inserted, but
 *   locked (is_active=false, status='locked') until ai_audit or
 *   manual_audit clears it.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'products';
        if (!$db->hasTable($table)) {
            return;
        }

        $this->addColumn($db, $table, '`ai_audit` TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn($db, $table, '`manual_audit` TINYINT(1) NOT NULL DEFAULT 0');
        $this->addColumn($db, $table, '`validation_errors` TEXT NULL');
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'products';
        if (!$db->hasTable($table)) {
            return;
        }

        foreach (['ai_audit', 'manual_audit', 'validation_errors'] as $column) {
            try {
                $db->query("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
            } catch (\Throwable $e) {
            }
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
