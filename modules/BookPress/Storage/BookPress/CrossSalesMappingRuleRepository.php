<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\CrossSalesMappingRuleRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class CrossSalesMappingRuleRepository extends AbstractRepository implements CrossSalesMappingRuleRepositoryInterface
{
    public function findById(string $businessId, string $ruleId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_cross_sales_mapping_rules'))
            ->where('business_id', $businessId)
            ->where('id', $ruleId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @param array<string, mixed> $filters status, source_subsite_id, target_subsite_id
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->db->select('*')->from($this->table('bookpress_cross_sales_mapping_rules'))
            ->where('business_id', $businessId);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['source_subsite_id'])) {
            $query->where('source_subsite_id', $filters['source_subsite_id']);
        }
        if (!empty($filters['target_subsite_id'])) {
            $query->where('target_subsite_id', $filters['target_subsite_id']);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $totalRow = $this->db->select('COUNT(*)')
            ->from($this->table('bookpress_cross_sales_mapping_rules'))
            ->where('business_id', $businessId)
            ->run()
            ->fetch();
        $total = is_array($totalRow) ? (int) ($totalRow['COUNT(*)'] ?? $totalRow[0] ?? 0) : (int) $totalRow;

        return ['items' => $this->rows($items), 'total' => $total];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array
    {
        $ruleId = (string) ($data['id'] ?? '');
        $now = time();

        $values = [
            'business_id' => $businessId,
            'source_subsite_id' => (string) ($data['source_subsite_id'] ?? ''),
            'target_subsite_id' => (string) ($data['target_subsite_id'] ?? ''),
            'source_match_field' => (string) ($data['source_match_field'] ?? 'name'),
            'source_match_pattern' => (string) ($data['source_match_pattern'] ?? ''),
            'source_match_operator' => (string) ($data['source_match_operator'] ?? 'contains'),
            'target_match_field' => (string) ($data['target_match_field'] ?? 'sku'),
            'sync_direction' => (string) ($data['sync_direction'] ?? 'both'),
            'status' => (string) ($data['status'] ?? 'active'),
            'notes' => $data['notes'] ?? null,
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        if ($ruleId === '') {
            $result = $this->db->insert($this->table('bookpress_cross_sales_mapping_rules'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $this->db->update($this->table('bookpress_cross_sales_mapping_rules'), $values, ['id' => $ruleId])->run();
            $values['id'] = (int) $ruleId;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $ruleId): bool
    {
        $result = $this->db->delete($this->table('bookpress_cross_sales_mapping_rules'))
            ->where('business_id', $businessId)
            ->where('id', $ruleId)
            ->run();

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $ruleId, string $status): bool
    {
        $result = $this->db->update($this->table('bookpress_cross_sales_mapping_rules'), ['status' => $status, 'updated_at' => time()], [
            'business_id' => $businessId,
            'id' => $ruleId,
        ])->run();

        return $result > 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findActiveBySource(string $businessId, string $sourceSubsiteId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('bookpress_cross_sales_mapping_rules'))
            ->where('business_id', $businessId)
            ->where('source_subsite_id', $sourceSubsiteId)
            ->where('status', 'active')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'source_subsite_id', 'target_subsite_id', 'status'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}
