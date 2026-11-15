<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 009_merge_stores_into_subsites
 *
 * bow_bookpress_stores và bow_bookpress_subsites là CÙNG một thực thể
 * (1 subsite = 1 cửa hàng) nhưng bị tách làm hai bảng, nên:
 *   - SiteContextResolver phải join hai bước chỉ để lấy owner_id;
 *   - SiteSettingsController::updateSite() ghi hai bảng khác nhau cho một
 *     screen, mỗi bảng một external_id (demo_store_1 / demo_subsite_1).
 *
 * Gộp vào bow_bookpress_subsites — bảng resolve theo site_id, giữ nguyên:
 *   1. thêm 14 cột cửa hàng (hasColumn guard, idempotent);
 *   2. backfill theo subsites.store_id → stores.id. Dùng vòng lặp PHP thay vì
 *      UPDATE...JOIN vì cú pháp đó là riêng của MySQL, migration phải chạy
 *      được trên cả SQLite (tests);
 *   3. đổi ý nghĩa store_id của các bảng tenant (products/categories/...)
 *      từ stores.id sang subsites.id;
 *   4. bỏ cột subsites.store_id cùng index của nó — FK trỏ sang bảng sắp xoá;
 *   5. xoá bow_bookpress_stores.
 *
 * Bước 3-5 chạy sau khi backfill, nên dữ liệu không bị mất. Với demo hiện tại
 * stores.id = subsites.id = 1 nên bước 3 là no-op, nhưng bước này bắt buộc nếu
 * ngoài demo có store và subsite khác id.
 */
return new class implements MigrationInterface {
    /** Các bảng tenant đang giữ store_id (= stores.id) cần đổi sang subsites.id. */
    private const TENANT_TABLES = [
        'bookpress_categories',
        'bookpress_contexts',
        'bookpress_products',
        'bookpress_tags',
        'bookpress_themes',
        'bookpress_vouchers',
        'products',
    ];

    public function up(DatabaseInterface $db, string $prefix): void
    {
        $subsites = $prefix . 'bookpress_subsites';
        $stores = $prefix . 'bookpress_stores';

        if (!$db->hasTable($subsites)) {
            return;
        }

        // ---------- 1. thêm 14 cột cửa hàng ----------
        $schema = $this->schema($db, $subsites);

        $add = [
            'owner_id' => fn ($c) => $c->string(64)->nullable(),
            'store_name' => fn ($c) => $c->string(500)->nullable(),
            'slogan' => fn ($c) => $c->string(500)->defaultValue(''),
            'logo' => fn ($c) => $c->string(500)->nullable(),
            'banner' => fn ($c) => $c->string(500)->nullable(),
            'rating' => fn ($c) => $c->integer()->defaultValue(0),
            'reviews_count' => fn ($c) => $c->bigInteger()->defaultValue(0),
            'followers_count' => fn ($c) => $c->bigInteger()->defaultValue(0),
            'sales_count' => fn ($c) => $c->bigInteger()->defaultValue(0),
            'location' => fn ($c) => $c->string(255)->nullable(),
            'phone' => fn ($c) => $c->string(50)->nullable(),
            'email' => fn ($c) => $c->string(255)->nullable(),
            'status' => fn ($c) => $c->string(32)->defaultValue('draft'),
            'verified_at' => fn ($c) => $c->bigInteger()->nullable(),
        ];

        foreach ($add as $name => $declare) {
            if (!$schema->hasColumn($name)) {
                $declare($schema->column($name));
            }
        }

        // Các index mà StoreRepository::findByOwnerId()/search() dùng.
        foreach ([['business_id', 'owner_id'], ['business_id', 'status']] as $columns) {
            if (!$this->hasIndex($schema, $columns)) {
                $schema->index($columns);
            }
        }

        $schema->save();

        // ---------- 2. backfill từ bảng stores ----------
        if ($db->hasTable($stores)) {
            $this->backfillStoreColumns($db, $subsites, $stores, array_keys($add));
        }

        // ---------- 3. đổi ý nghĩa store_id của các bảng tenant ----------
        $this->remapTenantKeys($db, $prefix, $subsites);

        // ---------- 4. bỏ cột store_id (đã trỏ sang bảng sắp bị xoá) ----------
        $schema = $this->schema($db, $subsites);

        if ($this->hasIndex($schema, ['business_id', 'store_id'])) {
            $schema->dropIndex(['business_id', 'store_id']);
        }
        if ($schema->hasColumn('store_id')) {
            $schema->dropColumn('store_id');
        }
        $schema->save();

        // ---------- 5. xoá bảng stores ----------
        if ($db->hasTable($stores)) {
            $storesSchema = $this->schema($db, $stores);
            $storesSchema->declareDropped();
            $storesSchema->save();
        }
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $subsites = $prefix . 'bookpress_subsites';
        $stores = $prefix . 'bookpress_stores';

        if (!$db->hasTable($subsites)) {
            return;
        }

        // 5'. dựng lại bảng stores theo đúng schema của 001_bookpress_stores
        if (!$db->hasTable($stores)) {
            $table = $this->schema($db, $stores);
            $table->primary('id');
            $table->column('business_id')->string(64);
            $table->column('external_id')->string(64);
            $table->column('owner_id')->string(64);
            $table->column('store_name')->string(500);
            $table->column('slug')->string(200);
            $table->column('slogan')->string(500)->defaultValue('');
            $table->column('description')->longText()->nullable();
            $table->column('logo')->string(500)->nullable();
            $table->column('banner')->string(500)->nullable();
            $table->column('theme')->string(50)->defaultValue('amber');
            $table->column('rating')->integer()->defaultValue(0);
            $table->column('reviews_count')->bigInteger()->defaultValue(0);
            $table->column('followers_count')->bigInteger()->defaultValue(0);
            $table->column('sales_count')->bigInteger()->defaultValue(0);
            $table->column('location')->string(255)->nullable();
            $table->column('phone')->string(50)->nullable();
            $table->column('email')->string(255)->nullable();
            $table->column('status')->string(32)->defaultValue('draft');
            $table->column('verified_at')->bigInteger()->nullable();
            $table->column('payload')->text()->nullable();
            $table->column('created_at')->bigInteger()->defaultValue(0);
            $table->column('updated_at')->bigInteger()->defaultValue(0);
            $table->index(['business_id', 'external_id'])->unique();
            $table->index(['business_id', 'slug']);
            $table->index(['business_id', 'owner_id']);
            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'theme']);
            $table->index(['business_id', 'sales_count']);
            $table->save();
        }

        // 3'. trả store_id về cho subsites
        $schema = $this->schema($db, $subsites);
        if (!$schema->hasColumn('store_id')) {
            $schema->column('store_id')->string(64)->nullable();
            if (!$this->hasIndex($schema, ['business_id', 'store_id'])) {
                $schema->index(['business_id', 'store_id']);
            }
            $schema->save();
        }

        // 2'. đẩy dữ liệu cửa hàng trở lại bảng stores
        $rows = $db->select('*')->from($subsites)->run()->fetchAll();
        foreach ($rows as $row) {
            $subsiteId = (string) ($row['id'] ?? '');
            $externalId = (string) ($row['external_id'] ?? '');
            if ($externalId === '') {
                continue;
            }

            $values = [
                'business_id' => (string) ($row['business_id'] ?? ''),
                'external_id' => $externalId,
                'owner_id' => (string) ($row['owner_id'] ?? ''),
                'store_name' => (string) ($row['store_name'] ?? ''),
                'slug' => (string) ($row['slug'] ?? ''),
                'slogan' => (string) ($row['slogan'] ?? ''),
                'description' => $row['description'] ?? null,
                'logo' => $row['logo'] ?? null,
                'banner' => $row['banner'] ?? null,
                'theme' => (string) ($row['theme'] ?? 'amber'),
                'rating' => (int) ($row['rating'] ?? 0),
                'reviews_count' => (int) ($row['reviews_count'] ?? 0),
                'followers_count' => (int) ($row['followers_count'] ?? 0),
                'sales_count' => (int) ($row['sales_count'] ?? 0),
                'location' => $row['location'] ?? null,
                'phone' => $row['phone'] ?? null,
                'email' => $row['email'] ?? null,
                'status' => (string) ($row['status'] ?? 'draft'),
                'verified_at' => $row['verified_at'] ?? null,
                'payload' => $row['payload'] ?? null,
                'created_at' => (int) ($row['created_at'] ?? 0),
                'updated_at' => (int) ($row['updated_at'] ?? 0),
            ];

            $existing = $db->select('id')->from($stores)
                ->where('business_id', $values['business_id'])
                ->where('external_id', $externalId)
                ->run()->fetch();

            if ($existing === false) {
                $db->insert($stores)->values($values)->run();
            } else {
                $db->update($stores, $values, ['id' => (int) $existing['id']])->run();
            }

            // store_id của subsites trỏ về id của cửa hàng vừa dựng lại
            $db->update($subsites, ['store_id' => $subsiteId], ['id' => (int) $subsiteId])->run();
        }
    }

    /**
     * Copy 14 cột cửa hàng từ stores sang subsites theo subsites.store_id.
     *
     * @param list<string> $columns
     */
    private function backfillStoreColumns(DatabaseInterface $db, string $subsites, string $stores, array $columns): void
    {
        $storeRows = [];
        foreach ($db->select('*')->from($stores)->run()->fetchAll() as $row) {
            $storeRows[(string) ($row['id'] ?? '')] = $row;
        }

        if ($storeRows === []) {
            return;
        }

        $subsiteRows = $db->select('id, store_id')->from($subsites)->run()->fetchAll();
        foreach ($subsiteRows as $subsite) {
            $storeId = (string) ($subsite['store_id'] ?? '');
            if ($storeId === '' || !isset($storeRows[$storeId])) {
                continue;
            }

            $store = $storeRows[$storeId];
            $values = [];
            foreach ($columns as $column) {
                $values[$column] = $store[$column] ?? null;
            }

            $db->update($subsites, $values, ['id' => (int) $subsite['id']])->run();
        }
    }

    /**
     * store_id của products/categories/... đang là stores.id. Sau khi gộp,
     * subsites.id là khoá tenant duy nhất → đổi mọi giá trị cũ sang id mới.
     */
    private function remapTenantKeys(DatabaseInterface $db, string $prefix, string $subsites): void
    {
        $pairs = [];
        foreach ($db->select('id, store_id')->from($subsites)->run()->fetchAll() as $row) {
            $old = (string) ($row['store_id'] ?? '');
            $new = (string) ($row['id'] ?? '');
            if ($old === '' || $new === '' || $old === $new) {
                continue;
            }
            $pairs[$old] = $new;
        }

        if ($pairs === []) {
            return;
        }

        foreach (self::TENANT_TABLES as $name) {
            $table = $prefix . $name;
            if (!$db->hasTable($table)) {
                continue;
            }
            foreach ($pairs as $old => $new) {
                $db->update($table, ['store_id' => $new], ['store_id' => $old])->run();
            }
        }

        // owlroyalty_linked_sites.bookpress_store_id cùng khoá tenant đó.
        $linked = $prefix . 'owlroyalty_linked_sites';
        if ($db->hasTable($linked)) {
            foreach ($pairs as $old => $new) {
                $db->update($linked, ['bookpress_store_id' => $new], ['bookpress_store_id' => $old])->run();
            }
        }
    }

    /**
     * @param list<string> $columns
     */
    private function hasIndex(AbstractTable $schema, array $columns): bool
    {
        foreach ($schema->getIndexes() as $index) {
            if ($index->getColumns() === $columns) {
                return true;
            }
        }

        return false;
    }

    /**
     * DatabaseInterface only promises TableInterface, but schema editing lives on the
     * concrete Cycle Table — fail loudly if the runtime instance is anything else.
     *
     * @param non-empty-string $name
     */
    private function schema(DatabaseInterface $db, string $name): AbstractTable
    {
        $table = $db->table($name);

        if (!$table instanceof Table) {
            throw new \RuntimeException("Expected concrete Cycle table for {$name}, got " . $table::class);
        }

        return $table->getSchema();
    }
};
