<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_book_rental_tables
 *
 * Tạo bảng cho module BookRental (Cho thuê sách):
 * - book_rental_price_tiers: ngạch giá theo số ngày
 * - book_rentals: phiếu thuê sách (cọc, giao, thu về)
 * - book_rental_items: chi tiết quyển sách trong phiếu thuê
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->priceTiers($db, $prefix);
        $this->rentals($db, $prefix);
        $this->rentalItems($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = ['book_rental_items', 'book_rentals', 'book_rental_price_tiers'];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function priceTiers(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'book_rental_price_tiers';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('min_days')->integer()->defaultValue(1);
            $schema->column('max_days')->integer()->nullable(); // null = không giới hạn tối đa
            $schema->column('daily_fee')->bigInteger()->defaultValue(0); // phí thuê / ngày
            $schema->column('deposit_percent')->integer()->defaultValue(100); // % giá bán làm tiền cọc
            $schema->column('is_active')->boolean()->defaultValue(true);
            $schema->column('sort_order')->integer()->defaultValue(0);
            $schema->column('note')->text()->nullable();
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->index(['business_id']);
            $schema->index(['business_id', 'is_active']);
            $schema->save();
        }
    }

    private function rentals(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'book_rentals';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('customer_name')->string(255)->defaultValue('');
            $schema->column('customer_phone')->string(32)->defaultValue('');
            $schema->column('customer_address')->text()->nullable();
            $schema->column('rental_date')->bigInteger()->defaultValue(0); // ngày giao sách
            $schema->column('due_date')->bigInteger()->defaultValue(0); // hẹn trả
            $schema->column('returned_date')->bigInteger()->nullable(); // ngày thu về thực tế
            $schema->column('total_days')->integer()->defaultValue(0); // số ngày thuê thực tế
            $schema->column('sale_price_total')->bigInteger()->defaultValue(0); // tổng giá bán (để tính cọc)
            $schema->column('deposit_amount')->bigInteger()->defaultValue(0); // tiền cọc đã nhận
            $schema->column('rental_fee_total')->bigInteger()->defaultValue(0); // tổng tiền thuê
            $schema->column('refund_amount')->bigInteger()->defaultValue(0); // tiền hoàn lại khách (cọc - thuê)
            $schema->column('status')->string(32)->defaultValue('renting'); // renting, returned, closed
            $schema->column('note')->text()->nullable();
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['business_id', 'status']);
            $schema->index(['code']);
            $schema->index(['customer_phone']);
            $schema->save();
        }
    }

    private function rentalItems(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'book_rental_items';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('rental_id')->integer()->defaultValue(0);
            $schema->column('product_master_id')->bigInteger()->defaultValue(0);
            $schema->column('product_variant_id')->bigInteger()->defaultValue(0);
            $schema->column('product_variant_option_id')->bigInteger()->defaultValue(0);
            $schema->column('product_code')->string(64)->defaultValue('');
            $schema->column('product_name')->string(255)->defaultValue('');
            $schema->column('isbn')->string(32)->defaultValue('');
            $schema->column('quantity')->integer()->defaultValue(1);
            $schema->column('sale_price')->bigInteger()->defaultValue(0); // giá bán quyển
            $schema->column('daily_fee')->bigInteger()->defaultValue(0); // phí thuê/ngày quyển
            $schema->column('deposit_amount')->bigInteger()->defaultValue(0); // cọc quyển
            $schema->column('rental_fee')->bigInteger()->defaultValue(0); // tiền thuê quyển
            $schema->column('refund_amount')->bigInteger()->defaultValue(0); // hoàn quyển
            $schema->column('status')->string(32)->defaultValue('renting'); // renting, returned, lost, damaged
            $schema->column('damage_fee')->bigInteger()->defaultValue(0); // phí hư hỏng (nếu có)
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['rental_id']);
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
