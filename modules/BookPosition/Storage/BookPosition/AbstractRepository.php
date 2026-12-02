<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Storage\BookPosition;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Core\Uuid;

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

    protected function uuid(): string
    {
        return Uuid::v4();
    }

    protected function strId(mixed $row): string
    {
        return is_array($row) && isset($row['id']) ? (string) $row['id'] : '';
    }

    protected function encode(mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE);

        return $json === false ? '{}' : $json;
    }

    /**
     * @param string|null $value
     * @return array<string, mixed>
     */
    protected function decode(?string $value): array
    {
        if (!$value) {
            return [];
        }
        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @return list<array<string, mixed>> */
    protected function rows(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        /** @var list<array<string, mixed>> $out */
        $out = array_map(fn ($row) => $this->decoded($row), $rows);

        return $out;
    }

    /** @return array<string, mixed> */
    protected function decoded(mixed $row): array
    {
        if (!is_array($row)) {
            return [];
        }

        /** @var array<string, mixed> $out */
        $out = $row;

        return $out;
    }

    protected function scopeValue(mixed $value): string
    {
        return $value === null ? '' : trim((string) $value);
    }
}
