<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Storage\BookPosition;

use PrestoWorld\Modules\BookPosition\Contracts\TitleRepositoryInterface;

final class TitleRepository extends AbstractRepository implements TitleRepositoryInterface
{
    /**
     * @param array{title?: string, author?: string, publisher?: string, position_code?: string, product_master_external_id?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array
    {
        $offset = max(0, $offset);
        $limit = max(1, min(200, $limit));

        $query = $this->db->select('*')->from($this->table('titles'))->where('business_id', $businessId);
        if (!empty($filters['title'])) {
            $query->where('title', (string) $filters['title']);
        }
        if (!empty($filters['author'])) {
            $query->where('author', (string) $filters['author']);
        }
        if (!empty($filters['publisher'])) {
            $query->where('publisher', (string) $filters['publisher']);
        }
        if (!empty($filters['position_code'])) {
            $query->where('position_code', (string) $filters['position_code']);
        }
        if (!empty($filters['product_master_external_id'])) {
            $query->where('product_master_external_id', (string) $filters['product_master_external_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        $count = clone $query;
        $items = $query->orderBy('title', 'ASC')->orderBy('author', 'ASC')->offset($offset)->limit($limit)->run()->fetchAll();

        return ['items' => $this->rows($items), 'total' => (int) $count->count()];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('titles'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByKey(string $businessId, string $title, string $author, string $publisher, ?int $publicationYear): ?array
    {
        $query = $this->db->select('*')
            ->from($this->table('titles'))
            ->where('business_id', $businessId)
            ->where('title', $title)
            ->where('author', $author)
            ->where('publisher', $publisher);

        if ($publicationYear === null) {
            // publication_year IS NULL: lọc sau khi truy xuất (Cycle SelectQuery không có whereNull).
            $rows = $query->run()->fetchAll();
            foreach ($rows as $row) {
                $pubYear = $row['publication_year'] ?? null;
                if ($pubYear === null) {
                    return $this->decoded($row);
                }
            }
            return null;
        }

        $query->where('publication_year', $publicationYear);
        $row = $query->run()->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('titles'))
            ->where('business_id', $businessId)
            ->orderBy('title', 'ASC')->orderBy('author', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /** @return list<array<string, mixed>> */
    public function findByPosition(string $businessId, string $positionCode): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('titles'))
            ->where('business_id', $businessId)
            ->where('position_code', $positionCode)
            ->orderBy('title', 'ASC')->orderBy('author', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByMaster(string $businessId, string $masterExternalId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('titles'))
            ->where('business_id', $businessId)
            ->where('product_master_external_id', $masterExternalId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $author = trim((string) ($data['author'] ?? ''));
        $publisher = trim((string) ($data['publisher'] ?? ''));
        if ($title === '' || $author === '' || $publisher === '') {
            throw new \InvalidArgumentException('title, author và publisher là bắt buộc.');
        }

        $publicationYear = $data['publication_year'] ?? null;
        if ($publicationYear !== null && $publicationYear !== '' && !is_numeric($publicationYear)) {
            throw new \InvalidArgumentException('publication_year phải là số.');
        }
        $publicationYear = $publicationYear === null || $publicationYear === '' ? null : (int) $publicationYear;

        $titleCode = trim((string) ($data['title_code'] ?? ''));
        if ($titleCode === '') {
            $titleCode = $this->slugTitle($title, $author, $publisher, $publicationYear);
        }

        $positionCode = $this->scopeValue($data['position_code'] ?? '');
        $masterExternalId = $this->scopeValue($data['product_master_external_id'] ?? '');

        $now = time();
        $values = [
            'business_id' => $businessId,
            'title' => $title,
            'author' => $author,
            'publisher' => $publisher,
            'publication_year' => $publicationYear,
            'title_code' => $titleCode,
            'position_code' => $positionCode,
            'product_master_external_id' => $masterExternalId,
            'status' => (string) ($data['status'] ?? 'active'),
            'updated_at' => $now,
        ];

        $existing = $this->findByKey($businessId, $title, $author, $publisher, $publicationYear);

        if ($existing === null) {
            $id = $this->uuid();
            $this->db->insert($this->table('titles'))
                ->values(['id' => $id, 'created_at' => $now] + $values)
                ->run();
            $values['id'] = $id;
            $values['created_at'] = $now;
        } else {
            $id = $this->strId($existing);
            $this->db->update($this->table('titles'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        return $values;
    }

    public function delete(string $businessId, string $id): bool
    {
        $result = $this->db->delete($this->table('titles'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run();

        return $result > 0;
    }

    private function slugTitle(string $title, string $author, string $publisher, ?int $year): string
    {
        $yearPart = $year === null ? 'nodate' : (string) $year;
        $base = trim($title . '|' . $author . '|' . $publisher . '|' . $yearPart);
        $slug = preg_replace('/[^a-zA-Z0-9]+/', '-', $base);
        $slug = trim((string) $slug, '-');
        if ($slug === '') {
            $slug = 'title';
        }

        return strtoupper(substr($slug, 0, 40)) . '_' . substr(md5($base), 0, 6);
    }
}
