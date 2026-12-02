<?php

declare(strict_types=1);

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use Cycle\Database\Table;
use PrestoWorld\Database\MigrationInterface;

/**
 * 010_split_bookpress_owners
 *
 * Đảo ngược 009_merge_stores_into_subsites: 14 cột cửa hàng/owner được đưa
 * ra khỏi bow_bookpress_subsites vào bảng riêng bow_bookpress_owners, để bảng
 * subsites chỉ còn schema của một site (theme, layout, custom_domain, ...).
 *
 * Quan hệ vẫn1:1 như đã chốt:
 *   - bow_bookpress_owners.id        = bow_bookpress_subsites.id
 *   - bow_bookpress_owners.subsite_id = bow_bookpress_subsites.subsite_id
 *
 * Giữ id bằng nhau là bắt buộc: products/categories/vouchers/... đang giữ
 * store_id (= subsites.id sau migration009), nên join
 * `bookpress_owners.id = p.store_id` vẫn đúng mà không phải migrate data thêm.
 *
 * Các bước:
 *   1. tạo bow_bookpress_owners (schema của bow_bookpress_stores cũ + subsite_id);
 *   2. backfill từ14 cột còn nằm trong subsites (nguồn dự phòng: bảng stores
 *      nếu009 chưa chạy);
 *   3. drop14 cột cùng2 index (business_id, owner_id)/(business_id, status)
 *      mà009 đã thêm cho chúng.
 *
 * Cycle0.x không có column-level drop trên SQLite (no-op) nên test trên SQLite
 * sẽ còn thấy cột — code không được đọc/ghi14 cột này trên bảng subsites.
 */
return new class implements MigrationInterface {
    /** 14 cột này thuộc bow_bookpress_owners, không thuộc bow_bookpress_subsites. */
    private const OWNER_COLUMNS = [
        'owner_id', 'store_name', 'slogan', 'logo', 'banner', 'rating',
        'reviews_count', 'followers_count', 'sales_count', 'location',
        'phone', 'email', 'status', 'verified_at',
    ];

    public function up(DatabaseInterface $db, string $prefix): void
    {
        $subsites = $prefix . 'bookpress_subsites';
        $stores = $prefix . 'bookpress_stores';
        $owners = $prefix . 'bookpress_owners';

        if (!$db->hasTable($subsites)) {
            return;
        }

        // ---------- 1. tạo bow_bookpress_owners ----------
        if (!$db->hasTable($owners)) {
            $table = $this->schema($db, $owners);
            $table->primary('id');
            $table->column('business_id')->string(64);
            $table->column('external_id')->string(64);
            $table->column('subsite_id')->string(128)->nullable();
            $table->column('owner_id')->string(64)->nullable();
            $table->column('store_name')->string(500)->nullable();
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
            $table->index(['subsite_id']);
            $table->save();
        }

        // ---------- 2. backfill ----------
        $this->backfill($db, $subsites, $stores, $owners);

        // ---------- 2'. trả store_id cho subsites ----------
        // 009_merge_stores_into_subsites đã bỏ cột này;010 dựng lại schema gốc
        // của002 nên subsites phải có store_id làm khoá trỏ tới owners.id.
        $this->ensureStoreId($db, $subsites);

        // ---------- 3. nối lại store_id ----------
        // store_id trên subsites là FK trỏ tới bow_bookpress_owners.id. Với quan hệ1:1
        // đã chốt, giá trị đúng luôn là id của chính subsite — ép về id để không còn
        // giá trị cũ trỏ sang bảng stores đã bị009 xoá.
        $this->syncStoreId($db, $subsites);

        // ---------- 4. bỏ14 cột khỏi subsites ----------
        $schema = $this->schema($db, $subsites);

        foreach ([['business_id', 'owner_id'], ['business_id', 'status']] as $columns) {
            if ($this->hasIndex($schema, $columns)) {
                $schema->dropIndex($columns);
            }
        }

        foreach (self::OWNER_COLUMNS as $name) {
            if ($schema->hasColumn($name)) {
                $schema->dropColumn($name);
            }
        }

        $schema->save();
    }

    public function down(DatabaseInterface $db, string $prefix): void
    {
        $subsites = $prefix . 'bookpress_subsites';
        $stores = $prefix . 'bookpress_stores';
        $owners = $prefix . 'bookpress_owners';

        if (!$db->hasTable($subsites) || !$db->hasTable($owners)) {
            return;
        }

        // ---------- 1. trả14 cột về subsites ----------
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

        foreach ([['business_id', 'owner_id'], ['business_id', 'status']] as $columns) {
            if (!$this->hasIndex($schema, $columns)) {
                $schema->index($columns);
            }
        }

        $schema->save();

        // ---------- 2. đẩy dữ liệu ngược lại ----------
        $rows = $db->select('*')->from($owners)->run()->fetchAll();
        foreach ($rows as $row) {
            $subsitePk = (int) ($row['id'] ?? 0);
            if ($subsitePk <= 0) {
                continue;
            }

            $values = [];
            foreach (self::OWNER_COLUMNS as $name) {
                $values[$name] = $row[$name] ?? null;
            }

            $db->update($subsites, $values, ['id' => $subsitePk])->run();
        }

        // ---------- 3. dựng lại bảng stores như trước009 ----------
        if (!$db->hasTable($stores)) {
            $this->createStoresTable($db, $stores);
            $this->backfill($db, $subsites, $stores, $owners, true);
        }

        // ---------- 4. bỏ bow_bookpress_owners ----------
        $ownersSchema = $this->schema($db, $owners);
        $ownersSchema->declareDropped();
        $ownersSchema->save();
    }

    /**
     * Copy14 cột + identity từ subsites (nguồn chính) hoặc stores (nếu009 chưa chạy).
     */
    private function backfill(
        DatabaseInterface $db,
        string $subsites,
        string $stores,
        string $owners,
        bool $fromOwners = false,
    ): void {
        $existing = $db->select('id')->from($owners)->run()->fetchAll();
        if ($existing !== []) {
            return;
        }

        $hasOwnerColumns = $this->hasColumn($db, $subsites, 'owner_id');

        $source = null;
        if ($hasOwnerColumns) {
            $source = $subsites;
        } elseif ($db->hasTable($stores)) {
            $source = $stores;
        }

        if ($fromOwners) {
            $source = $owners;
        }

        if ($source === null) {
            return;
        }

        $rows = $db->select('*')->from($source)->run()->fetchAll();
        foreach ($rows as $row) {
            $subsiteId = (string) ($row['subsite_id'] ?? '');

            // id của bookpress_owners phải trùng id của subsites để store_id join được.
            $pk = $source === $owners
                ? (int) ($row['id'] ?? 0)
                : $this->subsitePrimaryKey($db, $subsites, $subsiteId, (int) ($row['id'] ?? 0));

            if ($pk <= 0) {
                continue;
            }

            $values = [
                'id' => $pk,
                'business_id' => (string) ($row['business_id'] ?? ''),
                'external_id' => (string) ($row['external_id'] ?? ''),
                'subsite_id' => $subsiteId,
                'slug' => (string) ($row['slug'] ?? ''),
                'description' => $row['description'] ?? null,
                'theme' => (string) ($row['theme'] ?? 'amber'),
                'payload' => $row['payload'] ?? null,
                'created_at' => (int) ($row['created_at'] ?? 0),
                'updated_at' => (int) ($row['updated_at'] ?? 0),
            ];

            foreach (self::OWNER_COLUMNS as $name) {
                $values[$name] = $row[$name] ?? null;
            }

            $exists = $db->select('id')->from($owners)->where('id', $pk)->run()->fetch();
            if ($exists === false) {
                $db->insert($owners)->values($values)->run();
            } else {
                unset($values['id']);
                $db->update($owners, $values, ['id' => $pk])->run();
            }
        }
    }

    /**
     * Đảm bảo subsites có store_id (khoá trỏ tới bow_bookpress_owners.id) —
     * schema002 gồm17 cột, trong đó có store_id.
     */
    private function ensureStoreId(DatabaseInterface $db, string $subsites): void
    {
        $schema = $this->schema($db, $subsites);

        $changed = false;
        if (!$schema->hasColumn('store_id')) {
            $schema->column('store_id')->string(64);
            $changed = true;
        }
        if (!$this->hasIndex($schema, ['business_id', 'store_id'])) {
            $schema->index(['business_id', 'store_id']);
            $changed = true;
        }

        if ($changed) {
            $schema->save();
        }
    }

    /**
     * Ép subsites.store_id = subsites.id — khoá trỏ tới bow_bookpress_owners.id.
     */
    private function syncStoreId(DatabaseInterface $db, string $subsites): void
    {
        if (!$this->hasColumn($db, $subsites, 'store_id')) {
            return;
        }

        $rows = $db->select('id, store_id')->from($subsites)->run()->fetchAll();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $current = (string) ($row['store_id'] ?? '');
            if ($id <= 0 || $current === (string) $id) {
                continue;
            }

            $db->update($subsites, ['store_id' => (string) $id], ['id' => $id])->run();
        }
    }

    /**
     * id của subsites ứng với subsite_id này; -1 nếu không tìm thấy.
     */
    private function subsitePrimaryKey(DatabaseInterface $db, string $subsites, string $subsiteId, int $fallback): int
    {
        if ($subsiteId !== '') {
            $row = $db->select('id')->from($subsites)->where('subsite_id', $subsiteId)->run()->fetch();
            if ($row !== false) {
                return (int) $row['id'];
            }
        }

        // Nguồn là stores thì store_id trên subsites chính là liên kết1:1.
        if ($fallback > 0) {
            $row = $db->select('id')->from($subsites)->where('id', $fallback)->run()->fetch();
            if ($row !== false) {
                return (int) $row['id'];
            }
        }

        return -1;
    }

    private function createStoresTable(DatabaseInterface $db, string $stores): void
    {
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

    private function hasColumn(DatabaseInterface $db, string $table, string $column): bool
    {
        if (!$db->hasTable($table)) {
            return false;
        }

        return $this->schema($db, $table)->hasColumn($column);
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
