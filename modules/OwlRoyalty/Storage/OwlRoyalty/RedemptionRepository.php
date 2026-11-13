<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;

final class RedemptionRepository extends AbstractRepository implements RedemptionRepositoryInterface
{
    public function findById(string $businessId, string $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByRoyalty(string $businessId, string $royaltyExternalId, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->orderBy($column, $direction)
            ->offset($offset)
            ->limit($size)
            ->run()
            ->fetchAll();

        $total = $this->db->select('COUNT(*)')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->run()
            ->fetchSingle();

        return ['items' => $this->rows($rows), 'total' => (int) $total];
    }

    public function findByCustomer(string $businessId, string $royaltyExternalId, string $customerExternalId, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->orderBy($column, $direction)
            ->offset($offset)
            ->limit($size)
            ->run()
            ->fetchAll();

        $total = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->count();

        return ['items' => $this->rows($rows), 'total' => $total];
    }

    public function findByGift(string $businessId, string $royaltyExternalId, string $giftExternalId, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('gift_external_id', $giftExternalId)
            ->orderBy($column, $direction)
            ->offset($offset)
            ->limit($size)
            ->run()
            ->fetchAll();

        $total = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('gift_external_id', $giftExternalId)
            ->count();

        return ['items' => $this->rows($rows), 'total' => $total];
    }

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['customer_external_id'])) {
            $query->where('customer_external_id', $filters['customer_external_id']);
        }

        if (!empty($filters['gift_external_id'])) {
            $query->where('gift_external_id', $filters['gift_external_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $totalQuery = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['customer_external_id'])) {
            $totalQuery->where('customer_external_id', $filters['customer_external_id']);
        }

        if (!empty($filters['gift_external_id'])) {
            $totalQuery->where('gift_external_id', $filters['gift_external_id']);
        }

        if (!empty($filters['status'])) {
            $totalQuery->where('status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $totalQuery->where('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $totalQuery->where('created_at', '<=', $filters['to_date']);
        }

        $total = $totalQuery->count();

        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function save(string $businessId, string $royaltyExternalId, array $data): array
    {
        $now = time();

        $values = [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'customer_external_id' => (string) ($data['customer_external_id'] ?? ''),
            'gift_external_id' => (string) ($data['gift_external_id'] ?? ''),
            'gift_title' => (string) ($data['gift_title'] ?? ''),
            'points_spent' => (int) ($data['points_spent'] ?? 0),
            'quantity' => (int) ($data['quantity'] ?? 1),
            'status' => (string) ($data['status'] ?? 'pending'),
            'shipping_name' => $data['shipping_name'] ?? null,
            'shipping_mobile' => $data['shipping_mobile'] ?? null,
            'shipping_address' => $data['shipping_address'] ?? null,
            'shipping_note' => $data['shipping_note'] ?? null,
            'processed_at' => $data['processed_at'] ?? null,
            'processed_by' => $data['processed_by'] ?? null,
            'tracking_code' => $data['tracking_code'] ?? null,
            'meta' => $this->encode($data['meta'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $result = $this->db->insert($this->table('owlroyalty_redemptions'))->values($values)->run();
        $values['id'] = (int) $result;
        $values['meta'] = $this->decode($values['meta']);

        return $values;
    }

    public function updateStatus(string $businessId, string $id, string $status, string $processedBy = '', array $meta = []): bool
    {
        $values = [
            'status' => $status,
            'updated_at' => time(),
        ];

        if ($status !== 'pending') {
            $values['processed_at'] = time();
            $values['processed_by'] = $processedBy;
        }

        if (!empty($meta)) {
            $existing = $this->findById($businessId, $id);
            if ($existing) {
                $mergedMeta = array_merge($existing['meta'] ?? [], $meta);
                $values['meta'] = $this->encode($mergedMeta);
            }
        }

        $result = $this->db->update($this->table('owlroyalty_redemptions'), $values, [
            'business_id' => $businessId,
            'id' => $id,
        ])->run();

        return $result > 0;
    }

    public function getCustomerRedemptions(string $businessId, string $royaltyExternalId, string $customerExternalId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->orderBy('created_at', 'DESC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function getPendingCount(string $businessId, string $royaltyExternalId): int
    {
        $count = $this->db->select('*')
            ->from($this->table('owlroyalty_redemptions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('status', 'pending')
            ->count();

        return $count;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'status', 'points_spent'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}