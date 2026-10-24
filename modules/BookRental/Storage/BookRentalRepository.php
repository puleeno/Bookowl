<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental\Storage;

use Cycle\Database\Query\SelectQuery;
use PrestoWorld\Modules\BookRental\Contracts\BookRentalRepositoryInterface;

final class BookRentalRepository extends BookRentalAbstractRepository implements BookRentalRepositoryInterface
{
    private const SORTABLE = ['created_at', 'id', 'code', 'status', 'rental_date', 'due_date'];

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort, self::SORTABLE);

        $query = $this->db->select('*')->from($this->table('book_rentals'))->where('business_id', $businessId);

        if (isset($filters['status']) && is_string($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['customer_phone']) && is_string($filters['customer_phone']) && $filters['customer_phone'] !== '') {
            $query->where('customer_phone', 'LIKE', '%' . $filters['customer_phone'] . '%');
        }

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $query->count();

        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function find(string $businessId, string $externalId): ?array
    {
        $row = $this->db->select('*')->from($this->table('book_rentals'))->where('business_id', $businessId)->where('id', (int) $externalId)->run()->fetch();

        return $row ? $this->decoded($row) : null;
    }

    public function findByCode(string $businessId, string $code): ?array
    {
        $row = $this->db->select('*')->from($this->table('book_rentals'))->where('business_id', $businessId)->where('code', $code)->run()->fetch();

        return $row ? $this->decoded($row) : null;
    }

    public function save(string $businessId, array $data): array
    {
        $now = time();
        $id = (int) ($data['id'] ?? 0);

        $values = [
            'business_id' => $businessId,
            'code' => (string) ($data['code'] ?? ''),
            'customer_name' => (string) ($data['customer_name'] ?? ''),
            'customer_phone' => (string) ($data['customer_phone'] ?? ''),
            'customer_address' => (string) ($data['customer_address'] ?? ''),
            'rental_date' => (int) ($data['rental_date'] ?? $now),
            'due_date' => (int) ($data['due_date'] ?? 0),
            'returned_date' => isset($data['returned_date']) ? $this->ts($data['returned_date']) : null,
            'total_days' => (int) ($data['total_days'] ?? 0),
            'sale_price_total' => (int) ($data['sale_price_total'] ?? 0),
            'deposit_amount' => (int) ($data['deposit_amount'] ?? 0),
            'rental_fee_total' => (int) ($data['rental_fee_total'] ?? 0),
            'refund_amount' => (int) ($data['refund_amount'] ?? 0),
            'status' => (string) ($data['status'] ?? 'renting'),
            'note' => (string) ($data['note'] ?? ''),
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $this->db->update($this->table('book_rentals'))->where('id', $id)->where('business_id', $businessId)->values($values)->run();
            return ['id' => $id, 'status' => 'updated'];
        }

        $values['created_at'] = $now;
        $result = $this->db->insert($this->table('book_rentals'))->values($values)->run();

        return ['id' => (int) $result, 'status' => 'created'];
    }

    public function updateStatus(string $businessId, string $externalId, string $status): array
    {
        $now = time();
        $values = ['status' => $status, 'updated_at' => $now];

        if ($status === 'returned') {
            $values['returned_date'] = $now;
        }

        $this->db->update($this->table('book_rentals'))->where('id', (int) $externalId)->where('business_id', $businessId)->values($values)->run();

        return ['id' => (int) $externalId, 'status' => $status];
    }

    public function returnBooks(string $businessId, string $externalId, array $data): array
    {
        $now = time();
        $values = [
            'status' => 'returned',
            'returned_date' => (int) ($data['returned_date'] ?? $now),
            'total_days' => (int) ($data['total_days'] ?? 0),
            'rental_fee_total' => (int) ($data['rental_fee_total'] ?? 0),
            'refund_amount' => (int) ($data['refund_amount'] ?? 0),
            'updated_at' => $now,
        ];

        $this->db->update($this->table('book_rentals'))->where('id', (int) $externalId)->where('business_id', $businessId)->values($values)->run();

        return ['id' => (int) $externalId, 'status' => 'returned'];
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('book_rentals'))->where('id', (int) $externalId)->where('business_id', $businessId)->run();

        return (bool) $result;
    }

    private function baseQuery(string $businessId, array $filters): SelectQuery
    {
        return $this->db->select('*')->from($this->table('book_rentals'))->where('business_id', $businessId);
    }
}
