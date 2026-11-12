<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty;

use Cycle\Database\DatabaseInterface;

abstract class AbstractRepository
{
    protected DatabaseInterface $db;
    protected string $prefix;

    public function __construct(DatabaseInterface $db, string $prefix)
    {
        $this->db = $db;
        $this->prefix = $prefix;
    }

    protected function table(string $name): string
    {
        return $this->prefix . $name;
    }

    protected function encode(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function decode(string $value): mixed
    {
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function toInt(mixed $value, string $key = 'id'): int
    {
        return (int) ($value[$key] ?? 0);
    }

    protected function rows(array $rows): array
    {
        return array_map(fn ($row) => $this->decoded($row), $rows);
    }

    protected function decoded(array $row): array
    {
        foreach ($row as $key => $value) {
            if (is_string($value) && ($key === 'config' || $key === 'payload' || $key === 'meta')) {
                $row[$key] = $this->decode($value);
            }
        }
        return $row;
    }
}