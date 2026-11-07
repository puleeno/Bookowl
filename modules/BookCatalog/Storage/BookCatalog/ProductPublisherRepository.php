<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Storage\BookCatalog;

use Cycle\Database\Query\SelectQuery;
use PrestoWorld\Modules\BookCatalog\Storage\AbstractRepository;

final class ProductPublisherRepository extends AbstractRepository
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);
        $query = $this->applyFilters($this->db->select('*')->from($this->table('product_publishers')), $businessId, $filters);
        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $this->applyFilters($this->db->select('*')->from($this->table('product_publishers')), $businessId, $filters)->count();
        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function find(string $businessId, string $externalId): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_publishers'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()->fetch();
        return $row === false ? null : $this->decoded($row);
    }

    public function findBySlug(string $businessId, string $slug): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_publishers'))
            ->where('business_id', $businessId)
            ->where('slug', $slug)
            ->run()->fetch();
        return $row === false ? null : $this->decoded($row);
    }

    public function findByMaster(string $businessId, string $masterExternalId): array
    {
        $masterRepo = new ProductMasterRepository($this->db, $this->prefix);
        $master = $masterRepo->find($businessId, $masterExternalId);
        if (!$master) {
            return [];
        }

        $rows = $this->db->select('pp.*')
            ->from($this->table('product_master_publishers') . ' pmp')
            ->innerJoin('product_publishers pp', 'pp.id = pmp.publisher_id AND pp.business_id = pmp.business_id')
            ->where('pmp.business_id', $businessId)
            ->where('pmp.master_id', $master['id'])
            ->run()->fetchAll();

        return $this->rows($rows);
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');
        if ($externalId === '') {
            $externalId = 'publisher_' . bin2hex(random_bytes(8));
        }
        $now = time();

        $slug = $data['slug'] ?? null;
        if (!$slug && !empty($data['name'])) {
            $slug = $this->makeSlug((string) $data['name']);
        }

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'name' => (string) ($data['name'] ?? ''),
            'slug' => $slug,
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'website' => $data['website'] ?? null,
            'tax_code' => $data['tax_code'] ?? null,
            'description' => $data['description'] ?? null,
            'logo' => $data['logo'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
            'status' => (string) ($data['status'] ?? 'active'),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')->from($this->table('product_publishers'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('product_publishers'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->int($existing, 'id');
            $this->db->update($this->table('product_publishers'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function linkToMaster(string $businessId, string $masterExternalId, string $publisherExternalId, bool $isPrimary = false): bool
    {
        $masterRepo = new ProductMasterRepository($this->db, $this->prefix);
        $master = $masterRepo->find($businessId, $masterExternalId);
        if (!$master) {
            return false;
        }

        $publisher = $this->find($businessId, $publisherExternalId);
        if (!$publisher) {
            return false;
        }

        $existing = $this->db->select('id')->from($this->table('product_master_publishers'))
            ->where('business_id', $businessId)
            ->where('master_id', $master['id'])
            ->where('publisher_id', $publisher['id'])
            ->run()->fetch();

        if ($existing !== false) {
            // Nếu muốn đổi thành publisher chính, cập nhật is_primary và bỏ các pub khác
            if ($isPrimary) {
                $this->db->update($this->table('product_master_publishers'), [
                    'is_primary' => 0,
                ], ['business_id' => $businessId, 'master_id' => $master['id']])->run();
                $this->db->update($this->table('product_master_publishers'), [
                    'is_primary' => 1,
                ], ['id' => $this->int($existing, 'id')])->run();
            }
            return true;
        }

        // Nếu đây là publisher chính, bỏ đánh dấu các pub khác trước
        if ($isPrimary) {
            $this->db->update($this->table('product_master_publishers'), [
                'is_primary' => 0,
            ], ['business_id' => $businessId, 'master_id' => $master['id']])->run();
        }

        $this->db->insert($this->table('product_master_publishers'))->values([
            'business_id' => $businessId,
            'master_id' => $master['id'],
            'publisher_id' => $publisher['id'],
            'is_primary' => $isPrimary ? 1 : 0,
            'created_at' => time(),
        ])->run();

        return true;
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('product_publishers'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run();
        return $result > 0;
    }

    private function applyFilters(SelectQuery $query, string $businessId, array $filters): SelectQuery
    {
        $query->where('business_id', $businessId);
        if (!empty($filters['keyword'])) {
            $query->where(fn ($q) => $q->where('name', 'LIKE', '%'.$filters['keyword'].'%')->orWhere('slug', 'LIKE', '%'.$filters['keyword'].'%'));
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at'; $direction = 'DESC';
        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));
            if (!in_array($key, ['created_at', 'id', 'updated_at', 'name'], true)) continue;
            $column = $key; $direction = strtolower((string)$value) === 'asc' ? 'ASC' : 'DESC'; break;
        }
        return [$column, $direction];
    }

    private function makeSlug(string $name): string
    {
        $slug = mb_strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        $slug = trim($slug, '-');
        return $slug ?: 'publisher';
    }
}
