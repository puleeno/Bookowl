<?php

declare(strict_types=1);

namespace Database\Seeders;

use Cycle\Database\DatabaseInterface;

/**
 * BookPressDemoSeeder — seed demo BookPress store + subsite.
 *
 * 1 store owner có 1 BookPress demo subsite:
 *   - store:  "Demo Bookstore" (owner: demo-owner-1)
 *   - subsite: "demo-bookpress" (theme: amber, active)
 *
 * Truy cập: /bookpress/demo-bookpress
 */
class BookPressDemoSeeder
{
    public function __construct(protected DatabaseInterface $db) {}

    public function run(): void
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        $storesTable = $prefix . 'bookpress_stores';
        $subsitesTable = $prefix . 'bookpress_subsites';

        if (!$this->db->hasTable($storesTable) || !$this->db->hasTable($subsitesTable)) {
            return;
        }

        $businessId = 'demo-business';
        $now = time();

        // ---------- Demo store (store owner) ----------
        $existingStore = $this->db->select('id')
            ->from($storesTable)
            ->where('business_id', $businessId)
            ->where('external_id', 'demo_store_1')
            ->run()
            ->fetch();

        if ($existingStore === false) {
            $this->db->insert($storesTable)->values([
                'business_id' => $businessId,
                'external_id' => 'demo_store_1',
                'owner_id' => 'demo-owner-1',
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
            ])->run();

            $existingStore = $this->db->select('id')
                ->from($storesTable)
                ->where('business_id', $businessId)
                ->where('external_id', 'demo_store_1')
                ->run()
                ->fetch();
        }

        $storeId = $existingStore['id'] ?? '';

        // ---------- Demo subsite (1 store owner có nhiều bookpress; đây là subsite đầu tiên) ----------
        $existingSubsite = $this->db->select('id')
            ->from($subsitesTable)
            ->where('business_id', $businessId)
            ->where('subsite_id', 'demo-bookpress')
            ->run()
            ->fetch();

        if ($existingSubsite === false) {
            $this->db->insert($subsitesTable)->values([
                'business_id' => $businessId,
                'external_id' => 'demo_subsite_1',
                'store_id' => $storeId,
                'subsite_id' => 'demo-bookpress',
                'slug' => 'demo-bookpress',
                'title' => 'Demo BookPress Subsite',
                'description' => 'Demo subsite minh họa multi-tenancy BookPress: 1 store owner có nhiều bookpress.',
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
        }
    }
}
