<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface;

final class TransactionRepository extends AbstractRepository implements TransactionRepositoryInterface
{
    public function findById(string $businessId, string $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_transactions'))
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
            ->from($this->table('owlroyalty_transactions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->orderBy($column, $direction)
            ->offset($offset)
            ->limit($size)
            ->run()
            ->fetchAll();

        $total = $this->db->select('COUNT(*)')
            ->from($this->table('owlroyalty_transactions'))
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
            ->from($this->table('owlroyalty_transactions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->orderBy($column, $direction)
            ->offset($offset)
            ->limit($size)
            ->run()
            ->fetchAll();

        $total = $this->db->select('*')
            ->from($this->table('owlroyalty_transactions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('customer_external_id', $customerExternalId)
            ->count();

        return ['items' => $this->rows($rows), 'total' => $total];
    }

    public function findByReference(string $businessId, string $royaltyExternalId, string $referenceType, string $referenceId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_transactions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->db->select('*')
            ->from($this->table('owlroyalty_transactions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['customer_external_id'])) {
            $query->where('customer_external_id', $filters['customer_external_id']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['reference_type'])) {
            $query->where('reference_type', $filters['reference_type']);
        }

        if (!empty($filters['reference_id'])) {
            $query->where('reference_id', $filters['reference_id']);
        }

        if (!empty($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $totalQuery = $this->db->select('*')
            ->from($this->table('owlroyalty_transactions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['customer_external_id'])) {
            $totalQuery->where('customer_external_id', $filters['customer_external_id']);
        }

        if (!empty($filters['type'])) {
            $totalQuery->where('type', $filters['type']);
        }

        if (!empty($filters['reference_type'])) {
            $totalQuery->where('reference_type', $filters['reference_type']);
        }

        if (!empty($filters['reference_id'])) {
            $totalQuery->where('reference_id', $filters['reference_id']);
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
            'type' => (string) ($data['type'] ?? ''),
            'points' => (int) ($data['points'] ?? 0),
            'balance_before' => (int) ($data['balance_before'] ?? 0),
            'balance_after' => (int) ($data['balance_after'] ?? 0),
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'description' => $data['description'] ?? null,
            'meta' => $this->encode($data['meta'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
        ];

        $result = $this->db->insert($this->table('owlroyalty_transactions'))->values($values)->run();
        $values['id'] = (int) $result;
        $values['meta'] = $this->decode($values['meta']);

        return $values;
    }

    public function getSummary(string $businessId, string $royaltyExternalId, int $from, int $to): array
    {
        $rows = $this->db->select('type', 'points')
            ->from($this->table('owlroyalty_transactions'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<=', $to)
            ->run()
            ->fetchAll();

        $summary = [
            'earned' => 0,
            'redeemed' => 0,
            'expired' => 0,
            'adjusted' => 0,
            'total_transactions' => 0,
        ];

        foreach ($rows as $row) {
            $type = $row['type'];
            $points = (int) $row['points'];

            $summary['total_transactions']++;

            switch ($type) {
                case 'earn':
                case 'purchase':
                    $summary['earned'] += $points;
                    break;
                case 'redeem':
                    $summary['redeemed'] += abs($points);
                    break;
                case 'expire':
                    $summary['expired'] += abs($points);
                    break;
                case 'adjust':
                    $summary['adjusted'] += $points;
                    break;
            }
        }

        return $summary;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'type', 'points'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}