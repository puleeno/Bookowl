<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Storage\BookCatalog;

use Cycle\Database\Query\SelectQuery;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Storage\AbstractRepository;

final class ProductMasterRepository extends AbstractRepository implements ProductMasterRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
    {
        [$column, $direction] = $this->ordering($sort);
        $query = $this->applyFilters($this->db->select('*')->from($this->table('product_masters')), $businessId, $filters);
        $items = $query->orderBy($column, $direction)->offset($offset)->limit($size)->run()->fetchAll();
        $total = $this->applyFilters($this->db->select('*')->from($this->table('product_masters')), $businessId, $filters)->count();
        return ['items' => $this->rows($items), 'total' => $total];
    }

    public function find(string $businessId, string $externalId): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_masters'))->where('business_id', $businessId)->where('external_id', $externalId)->run()->fetch();
        if ($row === false) {
            return null;
        }
        $data = $this->decoded($row);
        $data['authors'] = $this->loadAuthorsForMaster($businessId, $data['id'] ?? 0);
        return $data;
    }

    public function findBySku(string $businessId, string $sku): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_masters'))->where('business_id', $businessId)->where('sku', $sku)->run()->fetch();
        if ($row === false) {
            return null;
        }
        $data = $this->decoded($row);
        $data['authors'] = $this->loadAuthorsForMaster($businessId, $data['id'] ?? 0);
        return $data;
    }

    public function findByIsbn(string $businessId, string $isbn): ?array
    {
        $row = $this->db->select('*')->from($this->table('product_masters'))->where('business_id', $businessId)->where(fn (SelectQuery $q) => $q->where('isbn_13', $isbn)->orWhere('isbn_10', $isbn))->run()->fetch();
        if ($row === false) {
            return null;
        }
        $data = $this->decoded($row);
        $data['authors'] = $this->loadAuthorsForMaster($businessId, $data['id'] ?? 0);
        return $data;
    }

    private function loadAuthorsForMaster(string $businessId, int $masterId): array
    {
        if ($masterId <= 0) {
            return [];
        }
        if (!$this->db->hasTable($this->table('product_master_authors'))) {
            return [];
        }
        $rows = $this->db->select('pa.*')
            ->from($this->table('product_master_authors') . ' pma')
            ->innerJoin('product_authors pa', 'pa.id = pma.author_id AND pa.business_id = pma.business_id')
            ->where('pma.business_id', $businessId)
            ->where('pma.master_id', $masterId)
            ->orderBy('pma.author_order', 'ASC')
            ->run()->fetchAll();
        if (!is_array($rows)) {
            return [];
        }
        return array_map(fn ($r) => $this->decoded($r), $rows);
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');
        if ($externalId === '') $externalId = 'master_' . bin2hex(random_bytes(8));
        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'sku' => (string) ($data['sku'] ?? ''),
            'title' => (string) ($data['title'] ?? ''),
            'subtitle' => $data['subtitle'] ?? null,
            'authors' => isset($data['authors']) && is_array($data['authors']) ? json_encode($data['authors']) : ($data['authors'] ?? null),
            'translators' => isset($data['translators']) && is_array($data['translators']) ? json_encode($data['translators']) : ($data['translators'] ?? null),
            'publisher' => $data['publisher'] ?? null,
            'original_publisher' => $data['original_publisher'] ?? null,
            'publication_year' => $data['publication_year'] ?? null,
            'isbn_13' => $data['isbn_13'] ?? null,
            'isbn_10' => $data['isbn_10'] ?? null,
            'issn' => $data['issn'] ?? null,
            'qd_xb' => $data['qd_xb'] ?? null,
            'xn_dk_xb' => $data['xn_dk_xb'] ?? null,
            'language' => (string) ($data['language'] ?? 'vi'),
            'page_count' => $data['page_count'] ?? null,
            'dimensions' => $data['dimensions'] ?? null,
            'weight' => $data['weight'] ?? null,
            'binding_type' => $data['binding_type'] ?? null,
            'cover_image' => $data['cover_image'] ?? null,
            'cover_images' => isset($data['cover_images']) && is_array($data['cover_images']) ? json_encode($data['cover_images']) : ($data['cover_images'] ?? null),
            'table_of_contents' => $data['table_of_contents'] ?? null,
            'description' => $data['description'] ?? null,
            'description_short' => $data['description_short'] ?? null,
            'tags' => isset($data['tags']) && is_array($data['tags']) ? json_encode($data['tags']) : ($data['tags'] ?? null),
            'categories' => isset($data['categories']) && is_array($data['categories']) ? json_encode($data['categories']) : ($data['categories'] ?? null),
            'subject_codes' => isset($data['subject_codes']) && is_array($data['subject_codes']) ? json_encode($data['subject_codes']) : ($data['subject_codes'] ?? null),
            'slug' => $data['slug'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
            'status' => (string) ($data['status'] ?? 'draft'),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
            'published_at' => $data['published_at'] ?? null,
            'ai_audit' => (bool) ($data['ai_audit'] ?? false),
            'manual_audit' => (bool) ($data['manual_audit'] ?? false),
        ];

        $existing = $this->db->select('id')->from($this->table('product_masters'))->where('business_id', $businessId)->where('external_id', $externalId)->run()->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('product_masters'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->int($existing, 'id');
            $this->db->update($this->table('product_masters'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);
        $values['authors'] = $this->decodeJson($values['authors']);
        $values['translators'] = $this->decodeJson($values['translators']);
        $values['cover_images'] = $this->decodeJson($values['cover_images']);
        $values['tags'] = $this->decodeJson($values['tags']);
        $values['categories'] = $this->decodeJson($values['categories']);
        $values['subject_codes'] = $this->decodeJson($values['subject_codes']);

        return $values;
    }

    public function delete(string $businessId, string $externalId): bool
    {
        $result = $this->db->delete($this->table('product_masters'))->where('business_id', $businessId)->where('external_id', $externalId)->run();
        return $result > 0;
    }

    public function getVariants(string $businessId, string $masterExternalId): array
    {
        $master = $this->find($businessId, $masterExternalId);
        if (!$master) return [];
        $rows = $this->db->select('*')->from($this->table('product_variants'))->where('business_id', $businessId)->where('master_id', $master['id'])->orderBy('edition', 'ASC')->run()->fetchAll();
        return $this->rows($rows);
    }

    public function getChannelProducts(string $businessId, string $masterExternalId): array
    {
        $master = $this->find($businessId, $masterExternalId);
        if (!$master) return [];
        $rows = $this->db->select('*')->from($this->table('channel_products'))->where('business_id', $businessId)->where('master_id', $master['id'])->run()->fetchAll();
        return $this->rows($rows);
    }

    private function applyFilters(SelectQuery $query, string $businessId, array $filters): SelectQuery
    {
        $query->where('business_id', $businessId);
        if (!empty($filters['keyword'])) $query->where(fn ($q) => $q->where('title', 'LIKE', '%'.$filters['keyword'].'%')->orWhere('sku', 'LIKE', '%'.$filters['keyword'].'%')->orWhere('isbn_13', 'LIKE', '%'.$filters['keyword'].'%')->orWhere('authors', 'LIKE', '%'.$filters['keyword'].'%'));
        if (!empty($filters['status'])) $query->where('status', $filters['status']);
        if (!empty($filters['publisher'])) $query->where('publisher', $filters['publisher']);
        if (!empty($filters['publication_year'])) $query->where('publication_year', (int)$filters['publication_year']);
        if (!empty($filters['isbn'])) $query->where(fn ($q) => $q->where('isbn_13', $filters['isbn'])->orWhere('isbn_10', $filters['isbn']));
        if (array_key_exists('ai_audit', $filters)) $query->where('ai_audit', (bool)$filters['ai_audit']);
        if (array_key_exists('manual_audit', $filters)) $query->where('manual_audit', (bool)$filters['manual_audit']);
        return $query;
    }

    private function ordering(array $sort): array
    {
        $column = 'created_at'; $direction = 'DESC';
        foreach ($sort as $key => $value) {
            $key = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));
            if (!in_array($key, ['created_at', 'id', 'updated_at', 'title', 'sku', 'publication_year', 'publisher'], true)) continue;
            $column = $key; $direction = strtolower((string)$value) === 'asc' ? 'ASC' : 'DESC'; break;
        }
        return [$column, $direction];
    }
}