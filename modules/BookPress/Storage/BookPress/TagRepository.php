<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class TagRepository extends AbstractRepository implements TagRepositoryInterface
{
    public function findById(string $businessId, string $tagId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_tags'))
            ->where('business_id', $businessId)
            ->where('external_id', $tagId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findBySlug(string $businessId, string $subsiteId, string $slug): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_tags'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('slug', $slug)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);

        $items = $this->applyFilters(
            $this->db->select('*')->from($this->table('bookpress_tags')),
            $businessId,
            $filters
        )->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();

        $total = $this->applyFilters(
            $this->db->select('COUNT(*)')->from($this->table('bookpress_tags')),
            $businessId,
            $filters
        )->run()->fetchSingle();

        return ['items' => $this->rows($items), 'total' => (int) $total];
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'bp_tag_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'store_id' => (string) ($data['store_id'] ?? ''),
            'subsite_id' => (string) ($data['subsite_id'] ?? ''),
            'name' => (string) ($data['name'] ?? ''),
            'slug' => (string) ($data['slug'] ?? $this->slugify((string) ($data['name'] ?? ''))),
            'system_tag_id' => ($data['system_tag_id'] ?? '') === '' ? null : (string) $data['system_tag_id'],
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_tags'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_tags'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_tags'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $tagId): bool
    {
        $result = $this->db->delete($this->table('bookpress_tags'))
            ->where('business_id', $businessId)
            ->where('external_id', $tagId)
            ->run();

        return $result > 0;
    }

    private function applyFilters($query, string $businessId, array $filters): mixed
    {
        $query->where('business_id', $businessId);

        if (!empty($filters['subsite_id'])) {
            $query->where('subsite_id', $filters['subsite_id']);
        }

        if (!empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (!empty($filters['keyword'])) {
            $query->where('name', 'LIKE', '%' . $filters['keyword'] . '%');
        }

        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));

            if (!in_array($key, ['created_at', 'id', 'updated_at', 'name'], true)) {
                continue;
            }

            $column = $key;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';

            break;
        }

        return [$column, $direction];
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $value), '-'));

        return $slug === '' ? 'tag' : $slug;
    }
}
