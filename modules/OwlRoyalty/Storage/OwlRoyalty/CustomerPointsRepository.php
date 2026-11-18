<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\TierThresholds;

final class CustomerPointsRepository extends AbstractRepository implements CustomerPointsRepositoryInterface
{
    public function findById(string $businessId, string $royaltyExternalId, string $customerExternalId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByRoyalty(string $businessId, string $royaltyExternalId, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->orderBy($column, $direction)
            ->offset($offset)
            ->limit($size)
            ->run()
            ->fetchAll();

        $total = $this->db->select('*')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->count();

        return ['items' => $this->rows($rows), 'total' => $total];
    }

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->db->select('*')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('customer_name', 'LIKE', $keyword)
                ->orWhere('customer_mobile', 'LIKE', $keyword)
                ->orWhere('customer_email', 'LIKE', $keyword)
                ->orWhere('customer_external_id', 'LIKE', $keyword)
            );
        }

        if (!empty($filters['tier'])) {
            $query->where('tier', $filters['tier']);
        }

        if (!empty($filters['min_points'])) {
            $query->where('current_points', '>=', $filters['min_points']);
        }

        if (!empty($filters['max_points'])) {
            $query->where('current_points', '<=', $filters['max_points']);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $totalQuery = $this->db->select('*')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $totalQuery->where(fn ($q) => $q
                ->where('customer_name', 'LIKE', $keyword)
                ->orWhere('customer_mobile', 'LIKE', $keyword)
                ->orWhere('customer_email', 'LIKE', $keyword)
                ->orWhere('customer_external_id', 'LIKE', $keyword)
            );
        }

        if (!empty($filters['tier'])) {
            $totalQuery->where('tier', $filters['tier']);
        }

        if (!empty($filters['min_points'])) {
            $totalQuery->where('current_points', '>=', $filters['min_points']);
        }

        if (!empty($filters['max_points'])) {
            $totalQuery->where('current_points', '<=', $filters['max_points']);
        }

        $total = $totalQuery->count();

        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function save(string $businessId, string $royaltyExternalId, array $data): array
    {
        $customerExternalId = (string) ($data['customer_external_id'] ?? $data['id'] ?? '');

        if ($customerExternalId === '') {
            throw new \InvalidArgumentException('customer_external_id is required');
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'customer_external_id' => $customerExternalId,
            'customer_name' => (string) ($data['customer_name'] ?? ''),
            'customer_mobile' => (string) ($data['customer_mobile'] ?? ''),
            'customer_email' => (string) ($data['customer_email'] ?? ''),
            'current_points' => (int) ($data['current_points'] ?? 0),
            'lifetime_earned' => (int) ($data['lifetime_earned'] ?? 0),
            'lifetime_redeemed' => (int) ($data['lifetime_redeemed'] ?? 0),
            'tier' => (string) ($data['tier'] ?? 'bronze'),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('owlroyalty_customer_points'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('owlroyalty_customer_points'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $royaltyExternalId, string $customerExternalId): bool
    {
        $result = $this->db->delete($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->run();

        return $result > 0;
    }

    public function addPoints(string $businessId, string $royaltyExternalId, string $customerExternalId, int $points, string $customerName = '', string $customerMobile = '', string $customerEmail = ''): array
    {
        $now = time();
        $thresholds = $this->tierThresholds($businessId, $royaltyExternalId);

        $existing = $this->findById($businessId, $royaltyExternalId, $customerExternalId);

        if ($existing === null) {
            return $this->save($businessId, $royaltyExternalId, [
                'customer_external_id' => $customerExternalId,
                'customer_name' => $customerName,
                'customer_mobile' => $customerMobile,
                'customer_email' => $customerEmail,
                'current_points' => $points,
                'lifetime_earned' => $points,
                'lifetime_redeemed' => 0,
                'tier' => $this->calculateTier($points, $thresholds),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $newBalance = $existing['current_points'] + $points;
        $newLifetimeEarned = $existing['lifetime_earned'] + $points;

        $values = [
            'current_points' => $newBalance,
            'lifetime_earned' => $newLifetimeEarned,
            'tier' => $this->calculateTier($newLifetimeEarned, $thresholds),
            'updated_at' => $now,
        ];

        $this->db->update($this->table('owlroyalty_customer_points'), $values, [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'customer_external_id' => $customerExternalId,
        ])->run();

        return array_merge($existing, $values);
    }

    public function deductPoints(string $businessId, string $royaltyExternalId, string $customerExternalId, int $points): array
    {
        $existing = $this->findById($businessId, $royaltyExternalId, $customerExternalId);

        if ($existing === null) {
            throw new \RuntimeException('Customer not found');
        }

        if ($existing['current_points'] < $points) {
            throw new \RuntimeException('Insufficient points');
        }

        $newBalance = $existing['current_points'] - $points;
        $newLifetimeRedeemed = $existing['lifetime_redeemed'] + $points;
        $now = time();

        $values = [
            'current_points' => $newBalance,
            'lifetime_redeemed' => $newLifetimeRedeemed,
            'updated_at' => $now,
        ];

        $this->db->update($this->table('owlroyalty_customer_points'), $values, [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'customer_external_id' => $customerExternalId,
        ])->run();

        return array_merge($existing, $values);
    }

    public function getCustomerBalance(string $businessId, string $royaltyExternalId, string $customerExternalId): ?array
    {
        return $this->findById($businessId, $royaltyExternalId, $customerExternalId);
    }

    public function getCustomerBalanceOrZero(string $businessId, string $royaltyExternalId, string $customerExternalId, string $customerName = ''): array
    {
        $row = $this->getCustomerBalance($businessId, $royaltyExternalId, $customerExternalId);
        if ($row !== null) {
            return $row;
        }

        // Same shape the table would hold after the first earn, so callers
        // can't tell a fresh customer from an existing one.
        return [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'customer_external_id' => $customerExternalId,
            'customer_name' => $customerName,
            'customer_mobile' => '',
            'customer_email' => '',
            'current_points' => 0,
            'lifetime_earned' => 0,
            'lifetime_redeemed' => 0,
            'tier' => 'bronze',
            'created_at' => 0,
            'updated_at' => 0,
        ];
    }

    public function getLeaderboard(string $businessId, string $royaltyExternalId, int $limit): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->orderBy('current_points', 'DESC')
            ->limit($limit)
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /**
     * Re-derive the stored tier of every customer of a royalty from its
     * current config thresholds. Called right after the owner saves new
     * thresholds so existing rows match what calculateTier would produce.
     *
     * @return int number of rows whose tier changed
     */
    public function recalculateTiers(string $businessId, string $royaltyExternalId): int
    {
        $thresholds = $this->tierThresholds($businessId, $royaltyExternalId);

        $rows = $this->db->select('id, lifetime_earned, tier')
            ->from($this->table('owlroyalty_customer_points'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->run()
            ->fetchAll();

        $changed = 0;
        foreach ($rows as $row) {
            $tier = $this->calculateTier((int) $row['lifetime_earned'], $thresholds);
            if ($tier === (string) $row['tier']) {
                continue;
            }

            $this->db->update($this->table('owlroyalty_customer_points'), ['tier' => $tier], ['id' => (int) $row['id']])->run();
            $changed++;
        }

        return $changed;
    }

    /**
     * Tier thresholds of a royalty from its config (defaults when unset).
     *
     * @return array<string, int>
     */
    private function tierThresholds(string $businessId, string $royaltyExternalId): array
    {
        $row = $this->db->select('config')
            ->from($this->table('royalty_sites'))
            ->where('business_id', $businessId)
            ->where('external_id', $royaltyExternalId)
            ->run()
            ->fetch();

        $config = $row === false ? null : $this->decode((string) ($row['config'] ?? ''));

        return TierThresholds::fromConfig($config);
    }

    /**
     * @param array<string, int> $thresholds
     */
    private function calculateTier(int $lifetimeEarned, array $thresholds): string
    {
        return TierThresholds::tierFor($lifetimeEarned, $thresholds);
    }

    private function ordering(array $sort): array
    {
        $column = 'current_points';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['current_points', 'lifetime_earned', 'lifetime_redeemed', 'created_at', 'updated_at', 'tier'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}