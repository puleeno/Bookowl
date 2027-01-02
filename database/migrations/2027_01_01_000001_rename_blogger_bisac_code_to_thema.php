<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 2027_01_01_000001_rename_blogger_bisac_code_to_thema
 *
 * The Blogger site code on bow_media_relations is now a Thema code.
 * Adds blogger_thema_code, copies the old blogger_bisac_code values and
 * drops the legacy column when the driver supports it.
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'media_relations';
        if (!$db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        if (!$schema->hasColumn('blogger_thema_code')) {
            $schema->column('blogger_thema_code')->string(16)->nullable();
            $schema->save();
        }

        if ($schema->hasColumn('blogger_bisac_code')) {
            $rows = $db->select('id', 'blogger_bisac_code')->from($name)->run()->fetchAll();
            foreach ($rows as $row) {
                $row = (array) $row;
                $code = $row['blogger_bisac_code'] ?? null;
                if ($code !== null && $code !== '') {
                    $db->update($name, ['blogger_thema_code' => $code], ['id' => (int) $row['id']])->run();
                }
            }

            try {
                $schema = $table->getSchema();
                $schema->dropColumn('blogger_bisac_code');
                $schema->save();
            } catch (\Throwable) {
                // Giữ cột cũ nếu driver không hỗ trợ dropColumn.
            }
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'media_relations';
        if (!$db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        if ($schema->hasColumn('blogger_thema_code')) {
            $schema->declareDropped('blogger_thema_code');
        }
        $schema->save();
    }
};
