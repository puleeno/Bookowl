<?php

declare(strict_types=1);

namespace PrestoWorld\Database;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Driver\DriverInterface;
use Cycle\Database\Query\DeleteQuery;
use Cycle\Database\Query\InsertQuery;
use Cycle\Database\Query\SelectQuery;
use Cycle\Database\Query\UpdateQuery;
use Cycle\Database\StatementInterface;
use Cycle\Database\TableInterface;

/**
 * Database decorator used while running migrations on PostgreSQL.
 *
 * It rewrites raw MySQL-flavoured SQL (from historical migrations) before it
 * reaches the driver, so a single set of migration files can run on MySQL,
 * SQLite and PostgreSQL. Cycle's query builders are delegated untouched.
 */
final class PgsqlCompatDatabase implements DatabaseInterface
{
    public function __construct(private readonly DatabaseInterface $inner)
    {
    }

    public function getName(): string
    {
        return $this->inner->getName();
    }

    public function getType(): string
    {
        return $this->inner->getType();
    }

    public function getDriver(int $type = self::WRITE): DriverInterface
    {
        return $this->inner->getDriver($type);
    }

    public function withPrefix(string $prefix, bool $add = true): self
    {
        return new self($this->inner->withPrefix($prefix, $add));
    }

    public function getPrefix(): string
    {
        return $this->inner->getPrefix();
    }

    public function hasTable(string $name): bool
    {
        return $this->inner->hasTable($name);
    }

    public function getTables(): array
    {
        return $this->inner->getTables();
    }

    public function table(string $name): TableInterface
    {
        return $this->inner->table($name);
    }

    public function execute(string $query, array $parameters = []): int
    {
        $affected = 0;
        $statements = PostgresSqlRewriter::rewrite($query);
        $last = count($statements) - 1;

        foreach ($statements as $index => $statement) {
            if (trim($statement) === '') {
                continue;
            }
            $affected += $this->inner->execute($statement, $index === $last ? $parameters : []);
        }

        return $affected;
    }

    public function query(string $query, array $parameters = []): StatementInterface
    {
        $statements = PostgresSqlRewriter::rewrite($query);
        $last = count($statements) - 1;
        $result = null;

        foreach ($statements as $index => $statement) {
            if (trim($statement) === '') {
                continue;
            }
            $result = $this->inner->query($statement, $index === $last ? $parameters : []);
        }

        if ($result === null) {
            // Fall back to the driver so callers still receive a statement.
            return $this->inner->query($query, $parameters);
        }

        return $result;
    }

    public function insert(string $table = ''): InsertQuery
    {
        return $this->inner->insert($table);
    }

    public function update(string $table = '', array $values = [], array $where = []): UpdateQuery
    {
        return $this->inner->update($table, $values, $where);
    }

    public function delete(string $table = '', array $where = []): DeleteQuery
    {
        return $this->inner->delete($table, $where);
    }

    public function select(mixed $columns = '*'): SelectQuery
    {
        return $this->inner->select($columns);
    }

    public function transaction(callable $callback, ?string $isolationLevel = null): mixed
    {
        $this->inner->begin($isolationLevel);

        try {
            $result = $callback($this);
            $this->inner->commit();

            return $result;
        } catch (\Throwable $e) {
            $this->inner->rollback();

            throw $e;
        }
    }

    public function begin(?string $isolationLevel = null): bool
    {
        return $this->inner->begin($isolationLevel);
    }

    public function commit(): bool
    {
        return $this->inner->commit();
    }

    public function rollback(): bool
    {
        return $this->inner->rollback();
    }
}
