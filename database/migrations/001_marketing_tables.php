<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_marketing_tables
 *
 * Tạo bảng cho module MarketingCampaign:
 * - promotions: khuyến mãi / chiến dịch
 * - coupons: mã giảm giá
 * - price_lists: bảng giá sản phẩm
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->promotions($db, $prefix);
        $this->coupons($db, $prefix);
        $this->priceLists($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = ['price_lists', 'coupons', 'promotions'];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function promotions(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'promotions';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('name')->string(255)->defaultValue('');
            $schema->column('type')->integer()->defaultValue(1);
            $schema->column('value')->bigInteger()->defaultValue(0);
            $schema->column('min_order')->bigInteger()->defaultValue(0);
            $schema->column('max_discount')->bigInteger()->defaultValue(0);
            $schema->column('start_at')->bigInteger()->defaultValue(0);
            $schema->column('end_at')->bigInteger()->defaultValue(0);
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('usage_limit')->integer()->defaultValue(0);
            $schema->column('used_count')->integer()->defaultValue(0);
            $schema->column('note')->text()->nullable();
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['code']);
            $schema->index(['status']);
            $schema->save();
        }
    }

    private function coupons(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'coupons';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('promotion_id')->integer()->defaultValue(0);
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('usage_limit')->integer()->defaultValue(1);
            $schema->column('used_count')->integer()->defaultValue(0);
            $schema->column('customer_id')->integer()->defaultValue(0);
            $schema->column('start_at')->bigInteger()->defaultValue(0);
            $schema->column('end_at')->bigInteger()->defaultValue(0);
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['promotion_id']);
            $schema->index(['code']);
            $schema->save();
        }
    }

    private function priceLists(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'price_lists';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('name')->string(255)->defaultValue('');
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('start_at')->bigInteger()->defaultValue(0);
            $schema->column('end_at')->bigInteger()->defaultValue(0);
            $schema->column('note')->text()->nullable();
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['code']);
            $schema->index(['status']);
            $schema->save();
        }
    }

    private function schema(DatabaseInterface $db, string $name): \Cycle\Database\Schema\AbstractTable
    {
        $table = $db->table($name);

        if (!$table instanceof Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
