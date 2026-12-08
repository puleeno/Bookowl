<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->createBookIdentifiers($db, $prefix);
        $this->createCrawlState($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach ([
            $prefix . 'book_identifiers',
            $prefix . 'crawl_state',
        ] as $name) {
            if (!$db->hasTable($name)) {
                continue;
            }
            $table = $db->table($name);
            if ($table instanceof Table) {
                $schema = $table->getSchema();
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function createBookIdentifiers(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'book_identifiers';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('business_id')->string(64)->nullable(false);
        $schema->column('master_id')->bigInteger()->nullable(false);
        $schema->column('code_type')->string(32)->nullable(false); // isbn_13, isbn_10, issn, qd_xb, xn_dk_xb, etc.
        $schema->column('code_value')->string(100)->nullable(false);
        $schema->column('is_primary')->boolean()->nullable(false)->defaultValue(false);
        $schema->column('source')->string(64)->nullable(); // 'ppdvn', 'manual', etc.
        $schema->column('source_ref')->string(100)->nullable(); // reference to source system
        $schema->column('payload')->type('longText')->nullable(); // JSON for extra metadata
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->index(['business_id', 'master_id'], ['name' => 'idx_bi_biz_master']);
        $schema->index(['business_id', 'code_type', 'code_value'], ['name' => 'idx_bi_biz_type_value']);
        $schema->index(['code_type', 'code_value'], ['name' => 'idx_bi_type_value']);
        $schema->index(['source', 'source_ref'], ['name' => 'idx_bi_source_ref']);
        $schema->save();
    }

    private function createCrawlState(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'crawl_state';
        if ($db->hasTable($name)) {
            return;
        }

        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }

        $schema = $table->getSchema();
        $schema->primary('id');
        $schema->column('source')->string(64)->nullable(false); // e.g. 'ppdvn'
        $schema->column('source_type')->string(64)->nullable(false); // e.g. 'luu_chieu'
        $schema->column('last_processed_date')->date()->nullable();
        $schema->column('status')->string(32)->nullable(false)->defaultValue('active'); // active, paused, completed
        $schema->column('total_records')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('error_message')->text()->nullable();
        $schema->column('payload')->type('longText')->nullable();
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->index(['source', 'source_type'], ['name' => 'idx_cs_source_type'])->unique();
        $schema->save();
    }
};
