<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\CrossSalesLinkRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class CrossSalesLinkRepository extends AbstractRepository implements CrossSalesLinkRepositoryInterface
{
    public function findById(string $businessId, string $linkId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_cross_sales_links'))
            ->where('business_id', $businessId)
            ->where('external_id', $linkId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByProducts(
        string $businessId,
        string $sourceSubsiteId,
        string $sourceProductExternalId,
        string $targetSubsiteId,
        string $targetProductExternalId,
    ): ?array {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_cross_sales_links'))
            ->where('business_id', $businessId)
            ->where('source_subsite_id', $sourceSubsiteId)
            ->where('source_product_external_id', $sourceProductExternalId)
            ->where('target_subsite_id', $targetSubsiteId)
            ->where('target_product_external_id', $targetProductExternalId)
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

        $query = $this->db->select('*')->from($this->table('bookpress_cross_sales_links'))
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
        $total = $this->db->select('COUNT(*)')
            ->from($this->table('bookpress_cross_sales_links'))
            ->where('business_id', $businessId)
            ->run()
            ->fetchSingle();

        return ['items' => $this->rows($items), 'total' => (int) $total];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'cs_link_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'source_subsite_id' => (string) ($data['source_subsite_id'] ?? ''),
            'source_product_external_id' => (string) ($data['source_product_external_id'] ?? ''),
            'target_subsite_id' => (string) ($data['target_subsite_id'] ?? ''),
            'target_product_external_id' => (string) ($data['target_product_external_id'] ?? ''),
            'sync_direction' => (string) ($data['sync_direction'] ?? 'both'),
            'status' => (string) ($data['status'] ?? 'active'),
            'notes' => $data['notes'] ?? null,
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_cross_sales_links'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_cross_sales_links'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_cross_sales_links'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $linkId): bool
    {
        $result = $this->db->delete($this->table('bookpress_cross_sales_links'))
            ->where('business_id', $businessId)
            ->where('external_id', $linkId)
            ->run();

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $linkId, string $status): bool
    {
        $result = $this->db->update($this->table('bookpress_cross_sales_links'), ['status' => $status, 'updated_at' => time()], [
            'business_id' => $businessId,
            'external_id' => $linkId,
        ])->run();

        return $result > 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findActiveBySource(string $businessId, string $sourceSubsiteId, string $sourceProductExternalId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('bookpress_cross_sales_links'))
            ->where('business_id', $businessId)
            ->where('source_subsite_id', $sourceSubsiteId)
            ->where('source_product_external_id', $sourceProductExternalId)
            ->where('status', 'active')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findActiveByTarget(string $businessId, string $targetSubsiteId, string $targetProductExternalId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('bookpress_cross_sales_links'))
            ->where('business_id', $businessId)
            ->where('target_subsite_id', $targetSubsiteId)
            ->where('target_product_external_id', $targetProductExternalId)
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
