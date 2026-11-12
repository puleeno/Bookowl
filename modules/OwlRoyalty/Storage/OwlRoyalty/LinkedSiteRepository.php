<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;

final class LinkedSiteRepository extends AbstractRepository implements LinkedSiteRepositoryInterface
{
    public function findById(string $businessId, string $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_linked_sites'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByRoyaltyAndSubsite(string $businessId, string $royaltyExternalId, string $subsiteId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_linked_sites'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('bookpress_subsite_id', $subsiteId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByRoyalty(string $businessId, string $royaltyExternalId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_linked_sites'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->orderBy('created_at', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function findBySubsite(string $businessId, string $subsiteId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('owlroyalty_linked_sites'))
            ->where('business_id', $businessId)
            ->where('bookpress_subsite_id', $subsiteId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByStore(string $businessId, string $storeId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_linked_sites'))
            ->where('business_id', $businessId)
            ->where('bookpress_store_id', $storeId)
            ->orderBy('created_at', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function getActiveLinkedSites(string $businessId, string $royaltyExternalId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('owlroyalty_linked_sites'))
            ->where('business_id', $businessId)
            ->where('royalty_external_id', $royaltyExternalId)
            ->where('status', 'active')
            ->orderBy('created_at', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $query = $this->applyFilters(
            $this->db->select('*')->from($this->table('owlroyalty_linked_sites')),
            $businessId,
            $filters
        );

        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('owlroyalty_linked_sites')),
            $businessId,
            $filters
        )->run()->fetchSingle();

        return ['items' => $this->rows($items), 'total' => (int) $total];
    }

    public function save(string $businessId, array $data): array
    {
        $id = (int) ($data['id'] ?? 0);

        $now = time();

        $values = [
            'business_id' => $businessId,
            'royalty_external_id' => (string) ($data['royalty_external_id'] ?? ''),
            'bookpress_subsite_id' => (string) ($data['bookpress_subsite_id'] ?? ''),
            'bookpress_store_id' => (string) ($data['bookpress_store_id'] ?? ''),
            'role' => (string) ($data['role'] ?? 'partner'),
            'status' => (string) ($data['status'] ?? 'pending'),
            'invited_by' => $data['invited_by'] ?? null,
            'invited_at' => (int) ($data['invited_at'] ?? 0),
            'accepted_at' => $data['accepted_at'] ?? null,
            'config' => $this->encode($data['config'] ?? []),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        if ($id === 0) {
            $result = $this->db->insert($this->table('owlroyalty_linked_sites'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $this->db->update($this->table('owlroyalty_linked_sites'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['config'] = $this->decode($values['config']);
        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $id): bool
    {
        $result = $this->db->delete($this->table('owlroyalty_linked_sites'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run();

        return $result > 0;
    }

    public function updateStatus(string $businessId, string $id, string $status): bool
    {
        $values = [
            'status' => $status,
            'updated_at' => time(),
        ];

        if ($status === 'active') {
            $values['accepted_at'] = time();
        }

        $result = $this->db->update($this->table('owlroyalty_linked_sites'), $values, [
            'business_id' => $businessId,
            'id' => $id,
        ])->run();

        return $result > 0;
    }

    private function applyFilters($query, string $businessId, array $filters): mixed
    {
        $query->where('business_id', $businessId);

        if (!empty($filters['royalty_external_id'])) {
            $query->where('royalty_external_id', $filters['royalty_external_id']);
        }

        if (!empty($filters['bookpress_subsite_id'])) {
            $query->where('bookpress_subsite_id', $filters['bookpress_subsite_id']);
        }

        if (!empty($filters['bookpress_store_id'])) {
            $query->where('bookpress_store_id', $filters['bookpress_store_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'status', 'role'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }
}