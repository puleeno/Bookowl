<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 005_thema_categories
 *
 * Creates the Thema subject catalog (bow_thema_categories, level 1-2 from
 * resources/thema.csv), converts existing BISAC subject_codes to Thema codes
 * and drops the legacy BISAC tables. Thema has 20 root subjects and short
 * prefix codes, so the catalog is much smaller than the 5,128 BISAC headings.
 */
return new class implements MigrationInterface {
    /** Legacy BISAC root code => Thema code. */
    private const BISAC_TO_THEMA = [
        'MAT000000' => 'PB',
        'EDU000000' => 'JN',
        'LAN000000' => 'DS',
        'LIT000000' => 'F',
        'SCI000000' => 'P',
        'HIS000000' => 'N',
        'NAT000000' => 'R',
        'COM000000' => 'U',
        'BUS000000' => 'K',
        'SOC000000' => 'J',
        'PSY000000' => 'JM',
        'PHI000000' => 'QD',
        'JUV000000' => 'Y',
        'ART000000' => 'A',
        'TEC000000' => 'T',
        'HEA000000' => 'V',
        'TRV000000' => 'WT',
        'REF000000' => 'G',
        'SEL000000' => 'VS',
        'FAM000000' => 'VF',
        'FOR000000' => 'CJ',
    ];

    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->themaCategories($db, $prefix);
        $this->convertSubjectCodes($db, $prefix);
        $this->dropLegacyTables($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'thema_categories';
        if ($db->hasTable($table)) {
            $instance = $db->table($table);
            if ($instance instanceof Table) {
                $schema = $instance->getSchema();
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function themaCategories(DatabaseInterface $db, string $prefix): void
    {
        $tableName = $prefix . 'thema_categories';
        if ($db->hasTable($tableName)) {
            return;
        }

        $table = $db->table($tableName);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('code')->string(16)->nullable(false);
        $schema->column('name')->string(255)->nullable(false)->defaultValue('');
        $schema->column('parent_code')->string(16)->nullable();
        $schema->column('level')->integer()->nullable(false)->defaultValue(0);
        $schema->column('description')->text()->nullable();
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->index(['code'])->unique();
        $schema->index(['parent_code']);
        $schema->index(['level']);
        $schema->save();

        $now = time();
        foreach ($this->rows() as [$code, $description]) {
            $parts = array_values(array_filter(array_map('trim', explode(' / ', $description))));
            $label = $parts === [] ? $description : $parts[count($parts) - 1];
            $level = strlen($code);
            $parent = $level > 1 ? substr($code, 0, -1) : null;

            $db->insert($tableName)->values([
                'code' => $code,
                'name' => $label,
                'parent_code' => $parent,
                'level' => $level,
                'description' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ])->run();
        }
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function rows(): array
    {
        $candidates = [
            dirname(__DIR__, 2) . '/resources/thema.csv',
            dirname(__DIR__, 4) . '/resources/thema.csv',
            dirname(__DIR__, 3) . '/resources/thema.csv',
            getcwd() . '/resources/thema.csv',
        ];

        $file = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $file = $candidate;
                break;
            }
        }
        if ($file === null) {
            return [];
        }

        $handle = fopen($file, 'rb');
        if ($handle === false) {
            return [];
        }

        $rows = [];
        $first = true;
        while (($data = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($first) {
                $first = false;
                continue;
            }
            $code = strtoupper(trim((string) ($data[0] ?? '')));
            $description = trim((string) ($data[1] ?? ''));
            if ($code === '' || $description === '') {
                continue;
            }
            $rows[] = [$code, $description];
        }
        fclose($handle);

        return $rows;
    }

    private function convertSubjectCodes(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_masters';
        if (!$db->hasTable($name)) {
            return;
        }

        $rows = $db->select('id', 'subject_codes')->from($name)->run()->fetchAll();
        foreach ($rows as $row) {
            $row = (array) $row;
            $raw = (string) ($row['subject_codes'] ?? '');
            if (trim($raw) === '') {
                continue;
            }
            $codes = json_decode($raw, true);
            if (!is_array($codes)) {
                continue;
            }
            $mapped = [];
            foreach ($codes as $code) {
                $code = strtoupper(trim((string) $code));
                if ($code === '') {
                    continue;
                }
                $mapped[] = self::BISAC_TO_THEMA[$code] ?? $code;
            }
            $mapped = array_values(array_unique($mapped));
            $encoded = json_encode($mapped, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded !== false) {
                $db->update($name, ['subject_codes' => $encoded], ['id' => (int) $row['id']])->run();
            }
        }
    }

    private function dropLegacyTables(DatabaseInterface $db, string $prefix): void
    {
        foreach (['bisac_categories', 'bisac_category_translations', 'product_master_categories'] as $legacy) {
            $full = $prefix . $legacy;
            if (!$db->hasTable($full)) {
                continue;
            }
            $table = $db->table($full);
            if ($table instanceof Table) {
                $schema = $table->getSchema();
                $schema->declareDropped();
                $schema->save();
            }
        }
    }
};
