<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->facebookWarehouses($db, $prefix);
        $this->addWarehouseIdToProfiles($db, $prefix);
        $this->addWarehouseIdToPosts($db, $prefix);
        $this->addWarehouseIdToCrawlJobs($db, $prefix);
        $this->addWarehouseIdToCrawlJobResults($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        // Drop warehouse_id columns and indexes where present, then drop warehouses table.
        $this->dropColumnIfExists($db, $prefix, 'facebook_crawl_job_results', 'warehouse_id');
        $this->dropColumnIfExists($db, $prefix, 'facebook_crawl_jobs', 'warehouse_id');
        $this->dropColumnIfExists($db, $prefix, 'facebook_posts', 'warehouse_id');
        $this->dropColumnIfExists($db, $prefix, 'facebook_profiles', 'warehouse_id');

        $name = $prefix . 'facebook_warehouses';
        if ($db->hasTable($name)) {
            $table = $db->table($name);
            if ($table instanceof Table) {
                $schema = $table->getSchema();
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function facebookWarehouses(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_warehouses';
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
        $schema->column('name')->string(255)->nullable(false);          // tên kho hàng
        $schema->column('code')->string(64)->nullable();                // mã kho (tùy chọn)
        $schema->column('description')->type('longText')->nullable();   // mô tả
        $schema->column('is_active')->boolean()->nullable(false)->defaultValue(true);
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);

        $schema->index(['business_id']);
        $schema->index(['business_id', 'name'], ['name' => 'idx_fw_biz_name'])->unique();
        $schema->save();
    }

    private function addWarehouseIdToProfiles(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_profiles';
        if (!$db->hasTable($name)) {
            return;
        }
        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }
        $schema = $table->getSchema();
        if (!$schema->hasColumn('warehouse_id')) {
            $schema->column('warehouse_id')->bigInteger()->nullable();
            $schema->index(['business_id', 'warehouse_id']);
        }
        $schema->save();
    }

    private function addWarehouseIdToPosts(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_posts';
        if (!$db->hasTable($name)) {
            return;
        }
        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }
        $schema = $table->getSchema();
        if (!$schema->hasColumn('warehouse_id')) {
            $schema->column('warehouse_id')->bigInteger()->nullable();
            $schema->index(['business_id', 'warehouse_id']);
            $schema->index(['warehouse_id', 'status']);
        }
        $schema->save();
    }

    private function addWarehouseIdToCrawlJobs(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_crawl_jobs';
        if (!$db->hasTable($name)) {
            return;
        }
        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }
        $schema = $table->getSchema();
        if (!$schema->hasColumn('warehouse_id')) {
            $schema->column('warehouse_id')->bigInteger()->nullable();
            $schema->index(['business_id', 'warehouse_id']);
        }
        $schema->save();
    }

    private function addWarehouseIdToCrawlJobResults(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'facebook_crawl_job_results';
        if (!$db->hasTable($name)) {
            return;
        }
        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }
        $schema = $table->getSchema();
        if (!$schema->hasColumn('warehouse_id')) {
            $schema->column('warehouse_id')->bigInteger()->nullable();
            $schema->index(['business_id', 'warehouse_id']);
        }
        $schema->save();
    }

    private function dropColumnIfExists(DatabaseInterface $db, string $prefix, string $tableName, string $columnName): void
    {
        $name = $prefix . $tableName;
        if (!$db->hasTable($name)) {
            return;
        }
        $table = $db->table($name);
        if (!$table instanceof Table) {
            return;
        }
        $schema = $table->getSchema();
        if ($schema->hasColumn($columnName)) {
            $schema->dropColumn($columnName);
            $schema->save();
        }
    }
};
