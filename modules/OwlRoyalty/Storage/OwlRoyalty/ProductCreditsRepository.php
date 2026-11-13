<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\ProductCreditsRepositoryInterface;

final class ProductCreditsRepository extends AbstractRepository implements ProductCreditsRepositoryInterface
{
    public function findById(string $businessId, string $royaltyExternalId, string $productExternalId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_product_credits'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('product_external_id', $productExternalId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByRoyalty(string $businessId, string $royaltyExternalId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_product_credits'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->orderBy('created_at', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function findBySubsite(string $businessId, string $royaltyExternalId, string $subsiteId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_product_credits'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('bookpress_subsite_id', $subsiteId)
            ->orderBy('created_at', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function search(string $businessId, string $royaltyExternalId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->db->select('*')
            ->from($this->table('owlroyalty_product_credits'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['bookpress_subsite_id'])) {
            $query->where('bookpress_subsite_id', $filters['bookpress_subsite_id']);
        }

        if (!empty($filters['product_external_id'])) {
            $query->where('product_external_id', $filters['product_external_id']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['calculation_mode'])) {
            $query->where('calculation_mode', $filters['calculation_mode']);
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $totalQuery = $this->db->select('*')
            ->from($this->table('owlroyalty_product_credits'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId);

        if (!empty($filters['bookpress_subsite_id'])) {
            $totalQuery->where('bookpress_subsite_id', $filters['bookpress_subsite_id']);
        }

        if (!empty($filters['product_external_id'])) {
            $totalQuery->where('product_external_id', $filters['product_external_id']);
        }

        if (array_key_exists('is_active', $filters)) {
            $totalQuery->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['calculation_mode'])) {
            $totalQuery->where('calculation_mode', $filters['calculation_mode']);
        }

        $total = $totalQuery->count();

        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function save(string $businessId, string $royaltyExternalId, array $data): array
    {
        $productExternalId = (string) ($data['product_external_id'] ?? $data['id'] ?? '');

        if ($productExternalId === '') {
            throw new \InvalidArgumentException('product_external_id is required');
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'product_external_id' => $productExternalId,
            'bookpress_subsite_id' => (string) ($data['bookpress_subsite_id'] ?? ''),
            'ceiling_price' => (int) ($data['ceiling_price'] ?? 0),
            'points_rate' => (string) ($data['points_rate'] ?? '0.0100'),
            'fixed_points' => (int) ($data['fixed_points'] ?? 0),
            'calculation_mode' => (string) ($data['calculation_mode'] ?? 'rate'),
            'is_active' => $data['is_active'] ?? true,
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('owlroyalty_product_credits'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('product_external_id', $productExternalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('owlroyalty_product_credits'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('owlroyalty_product_credits'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $royaltyExternalId, string $productExternalId): bool
    {
        $result = $this->db->delete($this->table('owlroyalty_product_credits'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('product_external_id', $productExternalId)
            ->run();

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $royaltyExternalId, string $productExternalId, bool $isActive): bool
    {
        $result = $this->db->update($this->table('owlroyalty_product_credits'), [
            'is_active' => $isActive,
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'royalty_external_id' => $royaltyExternalId,
            'product_external_id' => $productExternalId,
        ])->run();

        return $result > 0;
    }

    public function getCreditsForProduct(string $businessId, string $royaltyExternalId, string $productExternalId): ?array
    {
        return $this->findById($businessId, $royaltyExternalId, $productExternalId);
    }

    public function bulkSave(string $businessId, string $royaltyExternalId, array $items): array
    {
        $results = [];

        foreach ($items as $item) {
            $results[] = $this->save($businessId, $royaltyExternalId, $item);
        }

        return $results;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'ceiling_price', 'points_rate'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}