<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage;

use Cycle\Database\DatabaseInterface;

abstract class AbstractRepository
{
    public function __construct(
        protected DatabaseInterface $db,
        protected string $prefix,
    ) {}

    protected function table(string $name): string
    {
        return $this->prefix . $name;
    }

    /** @var array<string, bool> */
    private array $columnCache = [];

    /**
     * Whether a table has a column (schema introspection, cached per
     * table+column on this instance). Lets repositories write newer
     * columns (e.g. products.is_deleted) only on installs that ran the
     * migration.
     */
    protected function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!array_key_exists($key, $this->columnCache)) {
            $this->columnCache[$key] = false;
            try {
                $resolved = $this->db->table($table);
                if ($resolved instanceof \Cycle\Database\Table) {
                    $this->columnCache[$key] = $resolved->getSchema()->hasColumn($column);
                }
            } catch (\Throwable) {
                $this->columnCache[$key] = false;
            }
        }

        return $this->columnCache[$key];
    }

    protected function encode(mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json === false ? '{}' : $json;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decode(mixed $value): array
    {
        if (!$value || !is_string($value)) {
            return [];
        }

        $d = json_decode($value, true);

        return is_array($d) ? $d : [];
    }

    /**
     * @param mixed $rows
     * @return list<array<string, mixed>>
     */
    protected function rows(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        return array_map(fn ($r) => $this->decoded($r), array_values($rows));
    }

    /**
     * @param mixed $row
     * @return array<string, mixed>
     */
    protected function decoded(mixed $row): array
    {
        if (!is_array($row)) {
            return [];
        }

        if (isset($row['payload'])) {
            $row['payload'] = $this->decode($row['payload']);
        }

        return $row;
    }

    protected function toInt(mixed $row, string $key, int $default = 0): int
    {
        if (!is_array($row) || !isset($row[$key])) {
            return $default;
        }

        $v = $row[$key];

        return is_int($v) ? $v : (is_numeric($v) ? (int) $v : $default);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJson(mixed $v): array
    {
        if (!$v || !is_string($v)) {
            return [];
        }

        $d = json_decode($v, true);

        return is_array($d) ? $d : [];
    }

    /**
     * Build a URL-friendly slug from a free-form name. Falls back to a
     * default slug when the name has no transliteratable characters.
     *
     * @param non-empty-string $value
     */
    protected function slugify(string $value): string
    {
        $slug = strtolower(trim((string) $this->transliterate($value), '-'));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        return $slug === '' ? 'item' : $slug;
    }

    /**
     * Basic Vietnamese (and Latin) diacritics transliteration. Intentionally
     * dependency-free (no intl extension required).
     */
    protected function transliterate(string $value): string
    {
        $from = [
            'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
            'đ','è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ','ì','í','ị','ỉ','ĩ',
            'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
            'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ','ỳ','ý','ỵ','ỷ','ỹ',
            'À','Á','Ạ','Ả','Ã','Â','Ầ','Ấ','Ậ','Ẩ','Ẫ','Ă','Ằ','Ắ','Ặ','Ẳ','Ẵ',
            'Đ','È','É','Ẹ','Ẻ','Ẽ','Ê','Ề','Ế','Ệ','Ể','Ễ','Ì','Í','Ị','Ỉ','Ĩ',
            'Ò','Ó','Ọ','Ỏ','Õ','Ô','Ồ','Ố','Ộ','Ổ','Ỗ','Ơ','Ờ','Ớ','Ợ','Ở','Ỡ',
            'Ù','Ú','Ụ','Ủ','Ũ','Ư','Ừ','Ứ','Ự','Ử','Ữ','Ỳ','Ý','Ỵ','Ỷ','Ỹ',
        ];
        $to = [
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'd','e','e','e','e','e','e','e','e','e','e','e','i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u','y','y','y','y','y',
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'd','e','e','e','e','e','e','e','e','e','e','e','i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u','y','y','y','y','y',
        ];

        return str_replace($from, $to, $value);
    }
}
