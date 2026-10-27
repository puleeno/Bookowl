<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 002_sync_scope
 *
 * Adds per-scope isolation to the generic sync storage:
 *
 * - scope_type ('global' | 'account') + scope_id (auth user id for account
 *   scope) on sync_settings, sync_jobs and sync_mappings;
 * - the unique keys widen accordingly so every scope owns its own settings
 *   row and its own external-id mapping namespace;
 * - sync_records stays unscoped on purpose: a record belongs to one job and
 *   the job already carries the scope (avoids duplicating scope columns and
 *   keeps the record ledger append-only).
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->settings($db, $prefix);
        $this->jobs($db, $prefix);
        $this->mappings($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $this->restoreSettingsIndex($db, $prefix);
        $this->restoreMappingsIndex($db, $prefix);

        foreach (['sync_settings' => ['scope_id', 'scope_type'], 'sync_jobs' => ['scope_id', 'scope_type'], 'sync_mappings' => ['scope_id', 'scope_type']] as $name => $columns) {
            $table = $this->table($db, $prefix, $name);
            foreach ($columns as $column) {
                if ($table->hasColumn($column)) {
                    $table->dropColumn($column);
                }
            }
            $table->save();
        }
    }

    private function settings(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'sync_settings');

        if (!$table->hasColumn('scope_type')) {
            $table->column('scope_type')->string(16)->defaultValue('global');
        }
        if (!$table->hasColumn('scope_id')) {
            $table->column('scope_id')->string(64)->defaultValue('');
        }

        // platform alone was unique; now (platform, scope) is.
        if ($table->hasIndex(['platform'])) {
            $table->dropIndex(['platform']);
        }
        if (!$table->hasIndex(['platform', 'scope_type', 'scope_id'])) {
            $table->index(['platform', 'scope_type', 'scope_id'])->unique();
        }

        $table->save();
    }

    private function jobs(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'sync_jobs');

        if (!$table->hasColumn('scope_type')) {
            $table->column('scope_type')->string(16)->defaultValue('global');
        }
        if (!$table->hasColumn('scope_id')) {
            $table->column('scope_id')->string(64)->defaultValue('');
        }
        if (!$table->hasIndex(['scope_type', 'scope_id'])) {
            $table->index(['scope_type', 'scope_id']);
        }

        $table->save();
    }

    private function mappings(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'sync_mappings');

        if (!$table->hasColumn('scope_type')) {
            $table->column('scope_type')->string(16)->defaultValue('global');
        }
        if (!$table->hasColumn('scope_id')) {
            $table->column('scope_id')->string(64)->defaultValue('');
        }

        // (platform, resource, external_id) was unique; every scope now keeps
        // its own mapping namespace for the same external id.
        if ($table->hasIndex(['platform', 'resource', 'external_id'])) {
            $table->dropIndex(['platform', 'resource', 'external_id']);
        }
        if (!$table->hasIndex(['platform', 'scope_type', 'scope_id', 'resource', 'external_id'])) {
            $table->index(['platform', 'scope_type', 'scope_id', 'resource', 'external_id'])->unique();
        }

        $table->save();
    }

    private function restoreSettingsIndex(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'sync_settings');

        if ($table->hasIndex(['platform', 'scope_type', 'scope_id'])) {
            $table->dropIndex(['platform', 'scope_type', 'scope_id']);
        }
        if (!$table->hasIndex(['platform'])) {
            $table->index(['platform'])->unique();
        }

        $table->save();
    }

    private function restoreMappingsIndex(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'sync_mappings');

        if ($table->hasIndex(['platform', 'scope_type', 'scope_id', 'resource', 'external_id'])) {
            $table->dropIndex(['platform', 'scope_type', 'scope_id', 'resource', 'external_id']);
        }
        if (!$table->hasIndex(['platform', 'resource', 'external_id'])) {
            $table->index(['platform', 'resource', 'external_id'])->unique();
        }

        $table->save();
    }

    private function table(DatabaseInterface $db, string $prefix, string $name): \Cycle\Database\Schema\AbstractTable
    {
        $table = $db->table($prefix . $name);
        if (!$table instanceof Table) {
            throw new \RuntimeException(sprintf(
                'Expected concrete Cycle table for %s, got %s',
                $prefix . $name,
                $table::class,
            ));
        }

        return $table->getSchema();
    }
};
