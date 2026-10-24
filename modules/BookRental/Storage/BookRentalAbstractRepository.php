<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookRental\Storage;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Query\SelectQuery;

abstract class BookRentalAbstractRepository
{
    public function __construct(
        protected DatabaseInterface $db,
        protected string $prefix,
    ) {
    }

    protected function table(string $name): string
    {
        return $this->prefix . $name;
    }

    protected function encode(mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE);

        return $json === false ? '{}' : $json;
    }

    protected function decode(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function rows(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        return array_map(fn (mixed $row) => $this->decoded($row), $rows);
    }

    protected function decoded(mixed $row): array
    {
        if (!is_array($row)) {
            return [];
        }

        if (isset($row['payload'])) {
            $payload = $row['payload'];
            $row['payload'] = $this->decode(is_string($payload) ? $payload : null);
        }

        return $row;
    }

    protected function int(mixed $row, string $key, int $default = 0): int
    {
        if (!is_array($row) || !array_key_exists($key, $row)) {
            return $default;
        }

        $value = $row[$key];

        return is_int($value) ? $value : (is_numeric($value) ? (int) $value : $default);
    }

    protected function ts(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        if (is_string($value)) {
            $timestamp = strtotime($value);

            return $timestamp === false ? null : $timestamp;
        }

        return null;
    }

    protected function ordering(array $sort, array $allowed): array
    {
        $column = 'created_at';
        $direction = 'DESC';

        foreach ($sort as $key => $value) {
            $normalized = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', $key));
            if (!in_array($normalized, $allowed, true)) {
                continue;
            }
            $column = $normalized;
            $direction = strtolower((string) $value) === 'asc' ? 'ASC' : 'DESC';
            break;
        }

        return [$column, $direction];
    }
}
