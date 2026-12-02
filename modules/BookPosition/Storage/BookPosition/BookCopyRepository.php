<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Storage\BookPosition;

use PrestoWorld\Modules\BookPosition\Contracts\BookCopyRepositoryInterface;

final class BookCopyRepository extends AbstractRepository implements BookCopyRepositoryInterface
{
    /**
     * @param array{title_id?: string, copy_code?: string, condition?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function search(string $businessId, array $filters = [], int $offset = 0, int $limit = 50): array
    {
        $offset = max(0, $offset);
        $limit = max(1, min(200, $limit));

        $query = $this->db->select('*')->from($this->table('book_copies'))->where('business_id', $businessId);
        if (!empty($filters['title_id'])) {
            $query->where('title_id', (string) $filters['title_id']);
        }
        if (!empty($filters['copy_code'])) {
            $query->where('copy_code', (string) $filters['copy_code']);
        }
        if (!empty($filters['condition'])) {
            $query->where('condition', (string) $filters['condition']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        $count = clone $query;
        $items = $query->orderBy('created_at', 'DESC')->offset($offset)->limit($limit)->run()->fetchAll();

        return ['items' => $this->rows($items), 'total' => (int) $count->count()];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $businessId, string $id): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('book_copies'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCopyCode(string $businessId, string $copyCode): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('book_copies'))
            ->where('business_id', $businessId)
            ->where('copy_code', $copyCode)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /** @return list<array<string, mixed>> */
    public function all(string $businessId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('book_copies'))
            ->where('business_id', $businessId)
            ->orderBy('created_at', 'DESC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /** @return list<array<string, mixed>> */
    public function copiesByTitle(string $businessId, string $titleId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('book_copies'))
            ->where('business_id', $businessId)
            ->where('title_id', $titleId)
            ->orderBy('copy_code', 'ASC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    /** @return list<array<string, mixed>> */
    public function copiesByPosition(string $businessId, string $positionCode): array
    {
        // Lấy title_id của các đầu sách đang nằm ở ô này, rồi lấy quyển của từng đầu sách.
        // (Không dùng whereRaw — Cycle SelectQuery không hỗ trợ.)
        $titleRows = $this->db->select('id')
            ->from($this->table('titles'))
            ->where('business_id', $businessId)
            ->where('position_code', $positionCode)
            ->run()
            ->fetchAll();

        $items = [];
        foreach ($titleRows as $titleRow) {
            $titleId = (string) ($titleRow['id'] ?? '');
            if ($titleId === '') {
                continue;
            }
            $copyRows = $this->db->select('*')
                ->from($this->table('book_copies'))
                ->where('business_id', $businessId)
                ->where('title_id', $titleId)
                ->run()
                ->fetchAll();
            foreach ($copyRows as $copyRow) {
                $items[] = $this->decoded($copyRow);
            }
        }

        usort($items, fn ($a, $b) => strcmp((string) ($a['copy_code'] ?? ''), (string) ($b['copy_code'] ?? '')));

        return $items;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function save(string $businessId, array $data): array
    {
        $copyCode = trim((string) ($data['copy_code'] ?? ''));
        if ($copyCode === '') {
            throw new \InvalidArgumentException('copy_code (mã quyển) là bắt buộc.');
        }

        // Xác định title_id: truyền trực tiếp hoặc tìm/tạo từ thông tin đầu sách.
        $titleId = trim((string) ($data['title_id'] ?? ''));
        $titleRepository = null;

        if ($titleId === '') {
            $title = trim((string) ($data['title'] ?? ''));
            $author = trim((string) ($data['author'] ?? ''));
            $publisher = trim((string) ($data['publisher'] ?? ''));
            if ($title === '' || $author === '' || $publisher === '') {
                throw new \InvalidArgumentException('Khi không truyền title_id, cần title + author + publisher để xác định đầu sách.');
            }

            $publicationYear = $data['publication_year'] ?? null;
            $publicationYear = ($publicationYear === null || $publicationYear === '' || !is_numeric($publicationYear))
                ? null : (int) $publicationYear;

            $titleRepository = new TitleRepository($this->db, $this->prefix);
            $existingTitle = $titleRepository->findByKey($businessId, $title, $author, $publisher, $publicationYear);
            if ($existingTitle !== null) {
                $titleId = $this->strId($existingTitle);
            } else {
                $savedTitle = $titleRepository->save($businessId, [
                    'title' => $title,
                    'author' => $author,
                    'publisher' => $publisher,
                    'publication_year' => $publicationYear,
                    'position_code' => $data['position_code'] ?? null,
                    'status' => $data['status'] ?? 'active',
                ]);
                $titleId = $savedTitle['id'];
            }
        }

        $now = time();
        $values = [
            'business_id' => $businessId,
            'title_id' => $titleId,
            'copy_code' => $copyCode,
            'condition' => (string) ($data['condition'] ?? ''),
            'status' => (string) ($data['status'] ?? 'available'),
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('book_copies'))
            ->where('business_id', $businessId)
            ->where('copy_code', $copyCode)
            ->run()
            ->fetch();

        if ($existing === false) {
            $id = $this->uuid();
            $this->db->insert($this->table('book_copies'))
                ->values(['id' => $id, 'created_at' => $now] + $values)
                ->run();
            $values['id'] = $id;
            $values['created_at'] = $now;
        } else {
            $id = $this->strId($existing);
            $this->db->update($this->table('book_copies'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        return $values;
    }

    public function delete(string $businessId, string $id): bool
    {
        $result = $this->db->delete($this->table('book_copies'))
            ->where('business_id', $businessId)
            ->where('id', $id)
            ->run();

        return $result > 0;
    }
}
