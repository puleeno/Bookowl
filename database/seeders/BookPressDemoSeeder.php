<?php

declare(strict_types=1);

namespace Database\Seeders;

use Cycle\Database\DatabaseInterface;

/**
 * BookPressDemoSeeder — seed demo BookPress owner + subsite.
 *
 * Quan hệ1:1 (migration010_split_bookpress_owners):
 *   - bow_bookpress_owners   : "Demo Bookstore" (owner: demo-owner-1)
 *   - bow_bookpress_subsites : "cheephub" (theme: timeless, active)
 *   - bow_bookpress_subsites.store_id = bow_bookpress_owners.id
 *     và hai bảng dùng chung một id, nên products/categories/... giữ store_id
 *     vẫn join đúng mà không cần migrate thêm.
 *
 * Truy cập: /bookpress/cheephub
 */
class BookPressDemoSeeder
{
    public function __construct(protected DatabaseInterface $db) {}

    public function run(): void
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $ownersTable = $prefix . 'bookpress_owners';
        $subsitesTable = $prefix . 'bookpress_subsites';

        if (!$this->db->hasTable($ownersTable) || !$this->db->hasTable($subsitesTable)) {
            return;
        }

        $businessId = 'demo-business';
        $now = time();

        // ---------- Demo subsite (site) ----------
        $existingSubsite = $this->db->select('id')
            ->from($subsitesTable)
            ->where('business_id', $businessId)
            ->where('subsite_id', 'cheephub')
            ->run()
            ->fetch();

        if ($existingSubsite === false) {
            $this->db->insert($subsitesTable)->values([
                'business_id' => $businessId,
                'external_id' => 'demo_subsite_1',
                'store_id' => '',
                'subsite_id' => 'cheephub',
                'slug' => 'cheephub',
                'title' => 'Cheephub',
                'description' => 'Demo subsite minh họa multi-tenancy BookPress: 1 owner có nhiều subsite.',
                'theme' => 'timeless',
                'layout' => 'default',
                'is_active' => true,
                'custom_domain' => null,
                'ssl_status' => 'none',
                'config' => '',
                'payload' => '',
                'created_at' => $now,
                'updated_at' => $now,
            ])->run();

            $existingSubsite = $this->db->select('id')
                ->from($subsitesTable)
                ->where('business_id', $businessId)
                ->where('subsite_id', 'cheephub')
                ->run()
                ->fetch();
        }

        $subsiteId = (int) ($existingSubsite['id'] ?? 0);
        if ($subsiteId <= 0) {
            return;
        }

        // ---------- Demo owner (1:1 với subsite, cùng id) ----------
        $existingOwner = $this->db->select('id')
            ->from($ownersTable)
            ->where('business_id', $businessId)
            ->where('external_id', 'demo_store_1')
            ->run()
            ->fetch();

        // Check if owners table has owner_id column (migration 010_split_bookpress_owners must be run first)
        $hasOwnerIdColumn = true;
        try {
            // Cycle tự reflect schema từ DB — không qua information_schema
            // (bind 'database()' thành chuỗi sẽ không bao giờ khớp).
            $hasOwnerIdColumn = $this->db->table($ownersTable)->getSchema()->hasColumn('owner_id');
        } catch (\Throwable) {
            $hasOwnerIdColumn = true;
        }

        if (!$hasOwnerIdColumn) {
            throw new \RuntimeException(
                "BookPress demo seeding failed: table '$ownersTable' missing 'owner_id' column. " .
                "Please run migration '010_split_bookpress_owners' first."
            );
        }

        $values = [
            'id' => $subsiteId,
            'business_id' => $businessId,
            'external_id' => 'demo_store_1',
            'subsite_id' => 'cheephub',
            'owner_id' => getenv('BOOKPRESS_DEMO_OWNER_ID') ?: '1',
            'store_name' => 'Demo Bookstore',
            'slug' => 'demo-bookstore',
            'slogan' => 'Sách hay giá tốt, giao hàng nhanh',
            'description' => 'Demo bookstore cho BookPress multi-tenancy.',
            'logo' => '',
            'banner' => '',
            'theme' => 'timeless',
            'rating' => 5,
            'reviews_count' => 12,
            'followers_count' => 150,
            'sales_count' => 320,
            'location' => 'Hà Nội, Việt Nam',
            'phone' => '0123456789',
            'email' => 'demo@bookpress.vn',
            'status' => 'active',
            'verified_at' => $now,
            'payload' => '',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if ($existingOwner === false) {
            // id rõ ràng: khoá1:1 là subsites.id, không để auto-increment tự chọn.
            $this->db->insert($ownersTable)->values($values)->run();
        } elseif ((int) $existingOwner['id'] !== $subsiteId) {
            // Dòng owner cũ lệch id — kéo về đúng khoá1:1.
            $this->db->update($ownersTable, $values, ['id' => (int) $existingOwner['id']])->run();
        } else {
            unset($values['id']);
            $this->db->update($ownersTable, $values, ['id' => $subsiteId])->run();
        }

        // ---------- Nối subsites.store_id → owners.id ----------
        $currentStoreId = $this->db->select('store_id')
            ->from($subsitesTable)
            ->where('id', $subsiteId)
            ->run()
            ->fetch();

        if ($currentStoreId !== false && (string) $currentStoreId['store_id'] !== (string) $subsiteId) {
            $this->db->update($subsitesTable, ['store_id' => (string) $subsiteId], ['id' => $subsiteId])->run();
        }
    }
}
