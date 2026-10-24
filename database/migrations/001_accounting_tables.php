<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 001_accounting_tables
 *
 * Tạo bảng cho module Accounting:
 * - accounting_transactions: bút toán
 * - accounting_accounts: tài khoản kế toán
 * - debts: công nợ khách hàng / nhà cung cấp
 */
return new class implements MigrationInterface {
    public function up(DatabaseInterface $db, string $prefix): void
    {
        $this->accountingTransactions($db, $prefix);
        $this->accountingAccounts($db, $prefix);
        $this->debts($db, $prefix);
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $tables = [
            'accounting_transactions',
            'accounting_accounts',
            'debts',
        ];

        foreach ($tables as $name) {
            $full = $prefix . $name;
            if ($db->hasTable($full)) {
                $schema = $this->schema($db, $full);
                $schema->declareDropped();
                $schema->save();
            }
        }
    }

    private function accountingTransactions(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'accounting_transactions';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('date')->string(10);
            $schema->column('type')->integer()->defaultValue(1);
            $schema->column('mode')->integer()->defaultValue(1);
            $schema->column('amount')->bigInteger()->defaultValue(0);
            $schema->column('item_type')->integer()->defaultValue(0);
            $schema->column('item_id')->bigInteger()->defaultValue(0);
            $schema->column('document_code')->string(64)->defaultValue('');
            $schema->column('description')->text()->nullable();
            $schema->column('items')->text()->nullable();
            $schema->column('depot')->text()->nullable();
            $schema->column('contact')->text()->nullable();
            $schema->column('created')->text()->nullable();
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['type']);
            $schema->index(['mode']);
            $schema->index(['item_type', 'item_id']);
            $schema->index(['created_at']);
            $schema->save();
        }
    }

    private function accountingAccounts(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'accounting_accounts';

        if (!$db->hasTable($table)) {
            $t = $db->table($table);
            if (!$t instanceof Table) {
                return;
            }
            $schema = $t->getSchema();
            $schema->primary('id');
            $schema->column('business_id')->string(64);
            $schema->column('parent_id')->bigInteger()->nullable();
            $schema->column('type')->integer()->defaultValue(1);
            $schema->column('code')->string(64)->defaultValue('');
            $schema->column('name')->string(255)->defaultValue('');
            $schema->column('status')->integer()->defaultValue(1);
            $schema->column('label')->string(255)->defaultValue('');
            $schema->column('level')->integer()->defaultValue(0);
            $schema->column('depot_id')->bigInteger()->nullable();
            $schema->column('created_by_id')->bigInteger()->nullable();
            $schema->column('created_at')->string(50)->nullable();
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['code']);
            $schema->index(['type']);
            $schema->index(['status']);
            $schema->index(['parent_id']);
            $schema->save();
        }
    }

    private function debts(DatabaseInterface $db, string $prefix): void
    {
        $table = $prefix . 'debts';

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
            $schema->column('mobile')->string(32)->defaultValue('');
            $schema->column('address')->string(255)->defaultValue('');
            $schema->column('first_debit')->bigInteger()->defaultValue(0);
            $schema->column('first_credit')->bigInteger()->defaultValue(0);
            $schema->column('debit')->bigInteger()->defaultValue(0);
            $schema->column('credit')->bigInteger()->defaultValue(0);
            $schema->column('receive')->bigInteger()->defaultValue(0);
            $schema->column('pay')->bigInteger()->defaultValue(0);
            $schema->column('debt_limit')->bigInteger()->defaultValue(0);
            $schema->column('item_sub_type')->integer()->defaultValue(0);
            $schema->column('debt_type')->integer()->defaultValue(0);
            $schema->column('last_remain')->text()->nullable();
            $schema->column('created_at')->bigInteger()->defaultValue(0);
            $schema->column('updated_at')->bigInteger()->defaultValue(0);
            $schema->column('payload')->text()->nullable();
            $schema->index(['business_id']);
            $schema->index(['code']);
            $schema->index(['item_sub_type']);
            $schema->index(['debt_type']);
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
