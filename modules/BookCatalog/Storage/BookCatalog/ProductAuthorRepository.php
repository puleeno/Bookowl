<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Storage\BookCatalog;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Table;
use Cycle\Database\Query\SelectQuery;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductAuthorRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Storage\AbstractRepository;

final class ProductAuthorRepository extends AbstractRepository implements ProductAuthorRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);
        $query = $this->applyFilters($this->db->select('*')->from($this->table('product_authors')), $businessId, $filters);
        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $this->applyFilters($this->db->select('*')->from($this->table('product_authors')), $businessId, $filters)->count();
        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function find(string $businessId, string $externalId): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_authors'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()->fetch();
        return $row === false ? null : $this->decoded($row);
    }

    public function findById(string $businessId, int $id): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_authors'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run()->fetch();
        return $row === false ? null : $this->decoded($row);
    }

    public function findBySlug(string $businessId, string $slug): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_authors'))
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

        $rows = $this->db->select('pa.*')
            ->from($this->table('product_master_authors') . ' pma')
            ->innerJoin('product_authors pa', 'pa.id = pma.author_id AND pa.business_id = pma.business_id')
            ->where('pma.business_id', $businessId)
            ->where('pma.master_id', $master['id'])
            ->orderBy('pma.author_order', 'ASC')
            ->run()->fetchAll();

        return $this->rows($rows);
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');
        if ($externalId === '') {
            $externalId = 'author_' . bin2hex(random_bytes(8));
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
            'bio' => $data['bio'] ?? null,
            'avatar' => $data['avatar'] ?? null,
            'birth_date' => $data['birth_date'] ?? null,
            'nationality' => $data['nationality'] ?? null,
            'gender' => $data['gender'] ?? null,
            'language' => $data['language'] ?? null,
            'social_links' => isset($data['social_links']) && is_array($data['social_links']) ? json_encode($data['social_links'], JSON_UNESCAPED_UNICODE) : ($data['social_links'] ?? null),
            'awards' => isset($data['awards']) && is_array($data['awards']) ? json_encode($data['awards'], JSON_UNESCAPED_UNICODE) : ($data['awards'] ?? null),
            'representative_works' => isset($data['representative_works']) && is_array($data['representative_works']) ? json_encode($data['representative_works'], JSON_UNESCAPED_UNICODE) : ($data['representative_works'] ?? null),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
            'status' => (string) ($data['status'] ?? 'active'),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
            'ai_audit' => (bool) ($data['ai_audit'] ?? false),
            'manual_audit' => (bool) ($data['manual_audit'] ?? false),
        ];

        $existing = $this->db->select('id')->from($this->table('product_authors'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('product_authors'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->int($existing, 'id');
            $this->db->update($this->table('product_authors'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);
        $values['social_links'] = $this->decodeJson($values['social_links']);
        $values['awards'] = $this->decodeJson($values['awards']);
        $values['representative_works'] = $this->decodeJson($values['representative_works']);

        return $values;
    }

    public function linkToMaster(string $businessId, string $masterExternalId, string $authorExternalId, int $order = 0, string $role = 'author'): bool
    {
        $masterRepo = new ProductMasterRepository($this->db, $this->prefix);
        $master = $masterRepo->find($businessId, $masterExternalId);
        if (!$master) {
            return false;
        }

        $author = $this->find($businessId, $authorExternalId);
        if (!$author) {
            return false;
        }

        $existing = $this->db->select('id')->from($this->table('product_master_authors'))
            ->where('business_id', $businessId)
            ->where('master_id', $master['id'])
            ->where('author_id', $author['id'])
            ->run()->fetch();

        if ($existing !== false) {
            $this->db->update($this->table('product_master_authors'), [
                'author_order' => $order,
                'role' => $role,
                'updated_at' => time(),
            ], ['id' => $this->int($existing, 'id')])->run();
            return true;
        }

        $this->db->insert($this->table('product_master_authors'))->values([
            'business_id' => $businessId,
            'master_id' => $master['id'],
            'author_id' => $author['id'],
            'author_order' => $order,
            'role' => $role,
            'created_at' => time(),
            'updated_at' => time(),
        ])->run();

        return true;
    }

    public function unlinkFromMaster(string $businessId, string $masterExternalId, string $authorExternalId): bool
    {
        $masterRepo = new ProductMasterRepository($this->db, $this->prefix);
        $master = $masterRepo->find($businessId, $masterExternalId);
        if (!$master) {
            return false;
        }

        $author = $this->find($businessId, $authorExternalId);
        if (!$author) {
            return false;
        }

        $result = $this->db->delete($this->table('product_master_authors'))
            ->where('business_id', $businessId)
            ->where('master_id', $master['id'])
            ->where('author_id', $author['id'])
            ->run();

        return $result > 0;
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('product_authors'))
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
        if (!empty($filters['nationality'])) {
            $query->where('nationality', $filters['nationality']);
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
        return $slug ?: 'author';
    }
}
