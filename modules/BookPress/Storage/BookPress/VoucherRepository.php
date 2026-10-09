<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class VoucherRepository extends AbstractRepository implements VoucherRepositoryInterface
{
    public function findById(string $businessId, string $voucherId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_vouchers'))
            ->where('business_id', $businessId)
            ->where('external_id', $voucherId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByStore(string $businessId, string $storeId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('bookpress_vouchers'))
            ->where('business_id', $businessId)
            ->where('store_id', $storeId)
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function findByCode(string $businessId, string $code): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_vouchers'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->applyFilters(
            $this->db->select('*')->from($this->table('bookpress_vouchers')),
            $businessId,
            $filters
        );

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('bookpress_vouchers')),
            $businessId,
            $filters
        )->run()->fetchSingle();

        return ['items' => $this->rows($items), 'total' => (int) $total];
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'bp_voucher_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'store_id' => (string) ($data['store_id'] ?? ''),
            'code' => (string) ($data['code'] ?? ''),
            'type' => (string) ($data['type'] ?? 'fixed'),
            'value' => (int) ($data['value'] ?? 0),
            'min_order_value' => (int) ($data['min_order_value'] ?? 0),
            'max_discount_value' => (int) ($data['max_discount_value'] ?? 0),
            'usage_limit' => $data['usage_limit'] ?? null,
            'used_count' => (int) ($data['used_count'] ?? 0),
            'valid_from' => $data['valid_from'] ?? null,
            'valid_to' => $data['valid_to'] ?? null,
            'is_active' => $data['is_active'] ?? false,
            'applicable_product_types' => $this->encode($data['applicable_product_types'] ?? []),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_vouchers'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_vouchers'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_vouchers'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['applicable_product_types'] = $this->decode($values['applicable_product_types']);
        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $voucherId): bool
    {
        $result = $this->db->delete($this->table('bookpress_vouchers'))
            ->where('business_id', $businessId)
            ->where('external_id', $voucherId)
            ->run();

        return $result > 0;
    }

    private function applyFilters($query, string $businessId, array $filters): mixed
    {
        $query->where('business_id', $businessId);

        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(fn ($q) => $q
                ->where('code', 'LIKE', $keyword)
                ->orWhere('description', 'LIKE', $keyword)
            );
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['code'])) {
            $query->where('code', $filters['code']);
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'code', 'value', 'valid_from', 'valid_to'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}
