<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Storage\BookPosition;

use PrestoWorld\Modules\BookPosition\Contracts\PositionRepositoryInterface;

final class PositionRepository extends AbstractRepository implements PositionRepositoryInterface
{
    /**
     * @param array{code?: string, shelf?: string, warehouse?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array
    {
        $offset = max(0, $offset);
        $limit = max(1, min(200, $limit));

        $query = $this->db->select('*')->from($this->table('positions'))->where('business_id', $businessId);
        if (!empty($filters['code'])) {
            $query->where('code', (string) $filters['code']);
        }
        if (!empty($filters['shelf'])) {
            $query->where('shelf', (string) $filters['shelf']);
        }
        if (!empty($filters['warehouse'])) {
            $query->where('warehouse', (string) $filters['warehouse']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        $count = clone $query;
        $items = $query->orderBy('code', 'ASC')->offset($offset)->limit($limit)->run()->fetchAll();

        return ['items' => $this->rows($items), 'total' => (int) $count->count()];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $businessId, string $code): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('positions'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('positions'))
            ->where('business_id', $businessId)
            ->orderBy('code', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array
    {
        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            throw new \InvalidArgumentException('code (mã ô) là bắt buộc.');
        }

        $now = time();
        $values = [
            'business_id' => $businessId,
            'code' => $code,
            'shelf' => $data['shelf'] ?? null,
            'row' => $data['row'] ?? null,
            'column_' => $data['column_'] ?? $data['column'] ?? null,
            'warehouse' => $data['warehouse'] ?? null,
            'capacity' => (int) ($data['capacity'] ?? 0),
            'status' => (string) ($data['status'] ?? 'active'),
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('positions'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run()
            ->fetch();

        if ($existing === false) {
            $id = $this->uuid();
            $this->db->insert($this->table('positions'))
                ->values(['id' => $id, 'created_at' => $now] + $values)
                ->run();
            $values['id'] = $id;
            $values['created_at'] = $now;
        } else {
            $id = $this->strId($existing);
            $this->db->update($this->table('positions'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        return $values;
    }

    public function delete(string $businessId, string $code): bool
    {
        $result = $this->db->delete($this->table('positions'))
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->run();

        return $result > 0;
    }
}
