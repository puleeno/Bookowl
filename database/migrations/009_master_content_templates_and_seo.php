<?php

declare(strict_types=1);

use App\Support\Slug;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\Database\MigrationInterface;

/**
 * 009_master_content_templates_and_seo
 *
 * 1. product_masters.content_templates — JSON list of content blocks that a
 *    BookPress site clones into its bow_products when it imports this master
 *    into stock.
 * 2. product_variants.binding_type + item_condition — edition-level "bìa"
 *    (binding) and "tình trạng" (condition). The column is named
 *    item_condition because `condition` is a MySQL reserved word.
 * 3. Data: normalize every product master slug to lowercase ASCII
 *    (no diacritics), collapse "--" artifacts and deduplicate collisions
 *    with -2/-3 suffixes, so /books/{slug} URLs are stable and SEO-clean.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->addColumn($db, $prefix . 'product_masters', 'content_templates', 'LONGTEXT NULL');
        $this->addColumn($db, $prefix . 'product_variants', 'binding_type', 'VARCHAR(100) NULL');
        $this->addColumn($db, $prefix . 'product_variants', 'item_condition', 'VARCHAR(50) NULL');

        $this->normalizeSlugs($db, $prefix . 'product_masters');
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $this->dropColumn($db, $prefix . 'product_masters', 'content_templates');
        $this->dropColumn($db, $prefix . 'product_variants', 'binding_type');
        $this->dropColumn($db, $prefix . 'product_variants', 'item_condition');
        // Slug normalization is intentionally not reversible.
    }

    private function addColumn(DatabaseInterface $db, string $table, string $column, string $definition): void
    {
        if (!$db->hasTable($table)) {
            return;
        }

        try {
            $db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        } catch (\Throwable $e) {
            // 1060 = Duplicate column name (already migrated).
            if (!str_contains($e->getMessage(), '1060')) {
                throw $e;
            }
        }
    }

    private function dropColumn(DatabaseInterface $db, string $table, string $column): void
    {
        if (!$db->hasTable($table)) {
            return;
        }

        try {
            $db->query("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
        } catch (\Throwable $e) {
            // 1091 = Can't DROP; column does not exist.
            if (!str_contains($e->getMessage(), '1091')) {
                throw $e;
            }
        }
    }

    /**
     * Rewrite every master slug to its canonical ASCII form. Ordered by id so
     * the result is deterministic; duplicates get -2, -3, … suffixes.
     */
    private function normalizeSlugs(DatabaseInterface $db, string $table): void
    {
        if (!$db->hasTable($table)) {
            return;
        }

        $rows = $db->select('id', 'slug', 'title')
            ->from($table)
            ->orderBy('id', 'ASC')
            ->fetchAll();

        $used = [];
        foreach ($rows as $row) {
            $slug = Slug::make((string) ($row['slug'] ?? ''));
            if ($slug === '') {
                $slug = Slug::make((string) ($row['title'] ?? ''));
            }
            if ($slug === '') {
                $slug = 'sach-' . (int) $row['id'];
            }

            $slug = Slug::unique($slug, $used);

            if ($slug !== (string) ($row['slug'] ?? '')) {
                $db->update($table, ['slug' => $slug], ['id' => (int) $row['id']])->run();
            }
        }
    }
};
