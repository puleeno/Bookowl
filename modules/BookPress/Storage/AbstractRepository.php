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
}
