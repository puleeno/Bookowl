<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Support\Slug;
use Cycle\Database\DatabaseInterface;

/**
 * Read model for the public book detail page (/books/{slug}).
 *
 * A "book" is a product master (all editions of one title) plus its
 * variants — each variant is one edition: publisher, binding, publication
 * year, condition and supplier.
 */
final class BookDataProvider
{
    public const FALLBACK_PRICE = 169000;

    public const FALLBACK_COVER = 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400';

    public function __construct(
        private readonly ?DatabaseInterface $db,
    ) {}

    /**
     * Find a published master product by slug. Exact match first; if the URL
     * carries diacritics or otherwise un-normalized text, retry with the
     * canonical ASCII form so callers can 301-redirect to the clean slug.
     *
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        if ($this->db === null || $slug === '') {
            return null;
        }

        $table = $this->prefix() . 'product_masters';
        if (!$this->db->hasTable($table)) {
            return null;
        }

        $row = $this->fetchMaster($table, $slug);
        if ($row === null) {
            $normalized = Slug::make($slug);
            if ($normalized !== '' && $normalized !== $slug) {
                $row = $this->fetchMaster($table, $normalized);
            }
        }

        return $row === null ? null : $this->mapMaster($row);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchMaster(string $table, string $slug): ?array
    {
        $rows = $this->db->select('*')
            ->from($table)
            ->where('slug', $slug)
            ->where('status', 'IN', ['active', 'publish'])
            ->limit(1)
            ->fetchAll();

        return $rows[0] ?? null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapMaster(array $row): array
    {
        $variants = $this->variants((int) $row['id'], $row);

        $price = 0;
        foreach ($variants as $variant) {
            $variantPrice = (int) $variant['price'];
            if ($variantPrice > 0 && ($price === 0 || $variantPrice < $price)) {
                $price = $variantPrice;
            }
        }
        if ($price === 0) {
            $price = $this->channelPrice((int) $row['id']);
        }
        if ($price === 0) {
            $price = self::FALLBACK_PRICE;
        }

        $cover = trim((string) ($row['cover_image'] ?? ''));

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'title' => trim((string) ($row['title'] ?? '')),
            'subtitle' => trim((string) ($row['subtitle'] ?? '')),
            'authors' => $this->decodeList((string) ($row['authors'] ?? '')),
            'publisher' => trim((string) ($row['publisher'] ?? '')),
            'publicationYear' => (int) ($row['publication_year'] ?? 0) ?: null,
            'isbn13' => trim((string) ($row['isbn_13'] ?? '')),
            'isbn10' => trim((string) ($row['isbn_10'] ?? '')),
            'pageCount' => (int) ($row['page_count'] ?? 0) ?: null,
            'language' => trim((string) ($row['language'] ?? '')),
            'cover' => $cover !== '' ? $cover : self::FALLBACK_COVER,
            'description' => trim((string) ($row['description'] ?? '')),
            'metaTitle' => trim((string) ($row['meta_title'] ?? '')),
            'metaDescription' => trim((string) ($row['meta_description'] ?? '')),
            'categories' => $this->decodeList((string) ($row['categories'] ?? '')),
'subjectCodes' => $this->decodeList((string) ($row['subject_codes'] ?? '')),
            'price' => $price,
            'variants' => $variants,
        ];
    }

    /**
     * Editions of this master: publisher, binding, publication year,
     * condition and supplier (with master-level fallbacks).
     *
     * @param array<string, mixed> $master
     * @return list<array<string, mixed>>
     */
    private function variants(int $masterId, array $master): array
    {
        $prefix = $this->prefix();
        $table = $prefix . 'product_variants';
        if (!$this->db->hasTable($table)) {
            $table = $prefix . 'product_master_variations';
            if (!$this->db->hasTable($table)) {
                return [];
            }
        }

        $supplierTable = $prefix . 'suppliers';
        $hasSuppliers = $this->db->hasTable($supplierTable);

        $columns = ['v.*'];
        if ($hasSuppliers) {
            $columns[] = 's.name as supplier_name';
        }

        $query = $this->db->select(...$columns)->from($table . ' as v');
        if ($hasSuppliers) {
            $query = $query->leftJoin($supplierTable, 's')->on('s.id', 'v.supplier_id');
        }

        $rows = $query
            ->where('v.master_id', $masterId)
            ->orderBy('v.id', 'ASC')
            ->fetchAll();

        $masterPublisher = trim((string) ($master['publisher'] ?? ''));
        $masterBinding = trim((string) ($master['binding_type'] ?? ''));

        $items = [];
        foreach ($rows as $row) {
            $publisher = trim((string) ($row['publisher'] ?? ''));
            if ($publisher === '') {
                $publisher = $masterPublisher;
            }

            $binding = trim((string) ($row['binding_type'] ?? ''));
            if ($binding === '') {
                $binding = $masterBinding;
            }

            $editionLabel = trim((string) ($row['edition_name'] ?? ''));
            if ($editionLabel === '') {
                $edition = (int) ($row['edition'] ?? 0);
                $editionLabel = $edition > 1 ? 'Bản ' . $edition : '';
            }

            $items[] = [
                'sku' => (string) ($row['sku'] ?? ''),
                'editionLabel' => $editionLabel,
                'publisher' => $publisher,
                'binding' => self::bindingLabel($binding),
                'publicationYear' => (int) ($row['publication_year'] ?? 0) ?: null,
                'condition' => self::conditionLabel(trim((string) ($row['item_condition'] ?? ''))),
                'supplier' => trim((string) ($row['supplier_name'] ?? '')),
                'price' => (int) ($row['cover_price'] ?? 0),
            ];
        }

        return $items;
    }

    private function channelPrice(int $masterId): int
    {
        $table = $this->prefix() . 'channel_products';
        if ($this->db === null || !$this->db->hasTable($table)) {
            return 0;
        }

        $rows = $this->db->select('sale_price')
            ->from($table)
            ->where('master_id', $masterId)
            ->limit(1)
            ->fetchAll();

        return (int) ($rows[0]['sale_price'] ?? 0);
    }

    private static function bindingLabel(string $binding): string
    {
        if ($binding === '') {
            return '';
        }

        return match (self::plain($binding)) {
            'paperback', 'soft cover', 'softcover', 'bia mem' => 'Bìa mềm',
            'hardcover', 'hard cover', 'cung', 'bia cung' => 'Bìa cứng',
            default => $binding,
        };
    }

    private static function conditionLabel(string $condition): string
    {
        if ($condition === '') {
            return '';
        }

        return match (self::plain($condition)) {
            'new', 'moi', 'new 100', 'new100' => 'Mới',
            'used', 'cu', 'like new', 'da qua su dung' => 'Đã qua sử dụng',
            default => $condition,
        };
    }

    /**
     * Lowercase, diacritic-free form used to match known label values.
     */
    private static function plain(string $value): string
    {
        return Slug::make($value);
    }

    /**
     * @return list<mixed>
     */
    private function decodeList(string $json): array
    {
        if ($json === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function prefix(): string
    {
        return (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
    }

    /**
     * Increment a master product's view counter (used to rank "hot" books and
     * popular BISAC categories). No-op when the DB or column is unavailable.
     */
    public function recordView(int $masterId): void
    {
        if ($this->db === null || $masterId <= 0) {
            return;
        }

        $table = $this->prefix() . 'product_masters';
        if (!$this->db->hasTable($table)) {
            return;
        }

        try {
            $this->db->update($table)
                ->set('view_count', new \Cycle\Database\Injection\Fragment('view_count + 1'))
                ->where('id', $masterId)
                ->run();
        } catch (\Throwable) {
            // View counting must never break the page render.
        }
    }

    /**
     * List active masters whose subject_codes contain a BISAC code, as
     * card-shaped arrays for the category browse page. Ordered by views then
     * recency. Price is the cheapest variant price.
     *
     * @return list<array{id: int, slug: string, title: string, author: string, image: string, price: int}>
     */
    public function listBySubjectCode(string $code, int $limit = 24, int $offset = 0): array
    {
        if ($this->db === null || $code === '') {
            return [];
        }

        $prefix = $this->prefix();
        $mastersTable = $prefix . 'product_masters';
        $variantsTable = $prefix . 'product_variants';
        if (!$this->db->hasTable($mastersTable)) {
            return [];
        }

        try {
            $select = [
                'pm.id',
                'pm.slug',
                'pm.title',
                'pm.authors',
                'pm.cover_image',
                'pm.view_count',
            ];
            if ($this->db->hasTable($variantsTable)) {
                $select[] = new \Cycle\Database\Injection\Fragment('MIN(v.price) AS variant_price');
                $select[] = new \Cycle\Database\Injection\Fragment('MIN(v.cover_price) AS variant_cover_price');
            }

            $query = $this->db->select(...$select)
                ->from($mastersTable . ' as pm')
                ->where('pm.status', 'active')
                ->where('pm.subject_codes', 'like', '%"' . $code . '"%');

            if ($this->db->hasTable($variantsTable)) {
                $query->leftJoin($variantsTable, 'v')->on('v.master_id', 'pm.id');
                $query->groupBy('pm.id');
            }

            $rows = $query
                ->orderBy('pm.view_count', 'DESC')
                ->orderBy('pm.created_at', 'DESC')
                ->limit(max(1, $limit))
                ->offset(max(0, $offset))
                ->fetchAll();

            $books = [];
            foreach ($rows as $row) {
                $price = (int) ($row['variant_price'] ?? 0);
                if ($price <= 0) {
                    $price = (int) ($row['variant_cover_price'] ?? 0);
                }

                $image = (string) ($row['cover_image'] ?? '');
                if ($image === '') {
                    $image = self::FALLBACK_COVER;
                }

                $books[] = [
                    'id' => (int) ($row['id'] ?? 0),
                    'slug' => (string) ($row['slug'] ?? ''),
                    'title' => (string) ($row['title'] ?? ''),
                    'author' => self::firstAuthor((string) ($row['authors'] ?? '')),
                    'image' => $image,
                    'price' => $price,
                ];
            }

            return $books;
        } catch (\Throwable) {
            return [];
        }
    }

    /** Count active masters whose subject_codes contain a BISAC code. */
    public function countBySubjectCode(string $code): int
    {
        if ($this->db === null || $code === '') {
            return 0;
        }

        $mastersTable = $this->prefix() . 'product_masters';
        if (!$this->db->hasTable($mastersTable)) {
            return 0;
        }

        try {
            $row = $this->db->select(new \Cycle\Database\Injection\Fragment('COUNT(*) AS c'))
                ->from($mastersTable)
                ->where('status', 'active')
                ->where('subject_codes', 'like', '%"' . $code . '"%')
                ->run()
                ->fetch();

            return (int) ($row['c'] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /** First author name from a JSON authors array (or a plain string). */
    private static function firstAuthor(string $raw): string
    {
        if ($raw === '') {
            return 'Nhiều tác giả';
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded) && isset($decoded[0])) {
            $first = $decoded[0];
            if (is_array($first)) {
                $name = trim((string) ($first['name'] ?? ''));

                return $name !== '' ? $name : 'Nhiều tác giả';
            }
            if (is_string($first) && trim($first) !== '') {
                return trim($first);
            }
        }

        return mb_substr(trim($raw), 0, 60);
    }
}
