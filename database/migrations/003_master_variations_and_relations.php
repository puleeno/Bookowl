<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->createMasterTaxonomy($db, $prefix);
        $this->createMasterVariations($db, $prefix);
        $this->updateProductMasters($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        foreach (['product_master_tags', 'product_master_categories', 'product_master_variations'] as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $table = $db->table($full);
                if ($table instanceof Table) {
                    $schema = $table->getSchema();
                    $schema->declareDropped();
                    $schema->save();
                }
            }
        }
    }

    private function createMasterTaxonomy(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_master_categories';
        if (!$db->hasTable($name)) {
            $table = $db->table($name);
            if ($table instanceof Table) {
                $schema = $table->getSchema();
                $schema->primary('id');
                $schema->column('business_id')->string(64)->nullable(false);
                $schema->column('master_id')->bigInteger()->nullable(false);
                $schema->column('category_id')->string(64)->nullable(false);
                $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
                $schema->index(['business_id', 'master_id', 'category_id'], ['name' => 'idx_pm_cats_biz_master_cat'])->unique();
                $schema->index(['business_id', 'category_id'], ['name' => 'idx_pm_cats_biz_cat']);
                $schema->index(['master_id'], ['name' => 'idx_pm_cats_master']);
                $schema->save();
            }
        }

        $name = $prefix . 'product_master_tags';
        if (!$db->hasTable($name)) {
            $table = $db->table($name);
            if ($table instanceof Table) {
                $schema = $table->getSchema();
                $schema->primary('id');
                $schema->column('business_id')->string(64)->nullable(false);
                $schema->column('master_id')->bigInteger()->nullable(false);
                $schema->column('tag_id')->string(64)->nullable(false);
                $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
                $schema->index(['business_id', 'master_id', 'tag_id'], ['name' => 'idx_pm_tags_biz_master_tag'])->unique();
                $schema->index(['business_id', 'tag_id'], ['name' => 'idx_pm_tags_biz_tag']);
                $schema->index(['master_id'], ['name' => 'idx_pm_tags_master']);
                $schema->save();
            }
        }
    }

    private function createMasterVariations(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_master_variations';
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
        $schema->column('external_id')->string(64)->nullable(false);
        $schema->column('master_id')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('sku')->string(64)->nullable(false)->defaultValue('');
        $schema->column('barcode')->string(64)->nullable();
        $schema->column('edition')->integer()->nullable(false)->defaultValue(1);
        $schema->column('edition_name')->string(255)->nullable();
        $schema->column('publication_year')->integer()->nullable();
        $schema->column('publisher')->string(255)->nullable();
        $schema->column('print_run')->integer()->nullable();
        $schema->column('print_date')->date()->nullable();
        $schema->column('cover_price')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('wholesale_price')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('cost_price')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('currency')->string(8)->nullable(false)->defaultValue('VND');
        $schema->column('stock_on_hand')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('stock_reserved')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('stock_available')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('reorder_point')->integer()->nullable(false)->defaultValue(0);
        $schema->column('reorder_qty')->integer()->nullable(false)->defaultValue(0);
        $schema->column('location')->string(255)->nullable();
        $schema->column('supplier_id')->string(64)->nullable();
        $schema->column('supplier_sku')->string(64)->nullable();
        $schema->column('weight')->integer()->nullable();
        $schema->column('dimensions')->string(100)->nullable();
        $schema->column('cover_image')->string(500)->nullable();
        $schema->column('status')->string(32)->nullable(false)->defaultValue('active');
        $schema->column('is_default')->boolean()->nullable(false)->defaultValue(false);
        $schema->column('payload')->type('longText')->nullable();
        $schema->column('created_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->column('updated_at')->bigInteger()->nullable(false)->defaultValue(0);
        $schema->index(['business_id', 'external_id'], ['name' => 'idx_pmv_biz_ext'])->unique();
        $schema->index(['business_id', 'master_id'], ['name' => 'idx_pmv_biz_master']);
        $schema->index(['business_id', 'sku'], ['name' => 'idx_pmv_biz_sku']);
        $schema->index(['business_id', 'status'], ['name' => 'idx_pmv_biz_status']);
        $schema->index(['master_id', 'is_default'], ['name' => 'idx_pmv_master_default']);
        $schema->save();
    }

    private function updateProductMasters(DatabaseInterface $db, string $prefix): void
    {
        $name = $prefix . 'product_masters';
        if (!$db->hasTable($name)) {
            return;
        }
        $table = $db->table($name);
        if ($table instanceof Table) {
            $schema = $table->getSchema();
            $schema->save();
        }
    }
};
