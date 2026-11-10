<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 003_sync_payload_versions
 *
 * Versioned raw payloads captured on every sync pull — one row per version:
 *
 * - the reference lives in sync_mappings (mapping_id points at it); the
 *   platform/scope/resource/external_id columns are denormalised so stats
 *   and the sheet export never need a join and survive mapping deletion;
 * - version increments per reference on every sync (1, 2, 3, ...);
 * - synced_at powers processing/statistics, expires_at = synced_at + 90 days;
 * - once expired, `php witals sync:archive-expired` writes the payload to
 *   the sheet backup (archive_ref), clears it from the DB and flags the row
 *   archived (payload becomes NULL — the sheet is the backup of record).
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $table = $this->table($db, $prefix, 'sync_payload_versions');

        $table->primary('id');
        $table->column('mapping_id')->bigInteger()->defaultValue(0);
        $table->column('platform')->string(48)->defaultValue('');
        $table->column('scope_type')->string(16)->defaultValue('global');
        $table->column('scope_id')->string(64)->defaultValue('');
        $table->column('resource')->string(96)->defaultValue('');
        $table->column('external_id')->string(96)->defaultValue('');
        $table->column('version')->integer()->defaultValue(1);
        $table->column('payload')->longText()->nullable();
        $table->column('synced_at')->bigInteger()->defaultValue(0);
        $table->column('expires_at')->bigInteger()->defaultValue(0);
        $table->column('status')->string(16)->defaultValue('active');
        $table->column('archived_at')->bigInteger()->nullable();
        $table->column('archive_ref')->string(512)->nullable();
        $table->column('created_at')->bigInteger()->defaultValue(0);

        // One version per reference per sync (mirrors the sync_mappings key).
        $table->index(['platform', 'scope_type', 'scope_id', 'resource', 'external_id', 'version'])->unique();
        $table->index(['mapping_id']);
        $table->index(['status', 'expires_at']);
        $table->index(['synced_at']);

        $table->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        if ($db->hasTable($prefix . 'sync_payload_versions')) {
            $schema = $db->table($prefix . 'sync_payload_versions')->getSchema();
            $schema->declareDropped();
            $schema->save();
        }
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
