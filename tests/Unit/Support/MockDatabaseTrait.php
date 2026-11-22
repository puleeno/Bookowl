<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Query\DeleteQuery;
use Cycle\Database\Query\InsertQuery;
use Cycle\Database\Query\SelectQuery;
use Cycle\Database\Query\UpdateQuery;
use Cycle\Database\StatementInterface;

/**
 * Table-routing mocks for Cycle's query builder.
 *
 * One DatabaseInterface mock dispatches select()/update()/insert()/delete()
 * by table name. Select results are QUEUED per table: every fetch()/fetchAll()
 * pops the next queued entry, and the last entry stays sticky so repeated
 * reads of the same table (e.g. currentUserId() called twice) keep working.
 *
 * The chained builder executes at ->fetch()/->fetchAll()/->run(), so queries
 * are always built and executed sequentially — one shared "current table"
 * slot (set by ->from()) is enough to route results.
 *
 * Usage: call mockDatabase() FIRST, then queue rows for it.
 *
 *   $db = $this->mockDatabase(['bow_orders' => true]);
 *
 *   // ONE set of rows (the common case) — one variadic arg = one set:
 *   $this->queueRows('bow_orders', [['status' => 'delivered'], ['status' => 'pending']]);
 *
 *   // SUCCESSIVE sets for successive fetchAll() calls (e.g. a stale-sweep
 *   // query then an all-claims query) — one variadic arg PER set:
 *   $this->queueRows('bow_book_token_orders', [['order_id' => 9]], []);
 *
 *   // fetch() results take single rows (no set wrapper):
 *   $this->queueRow('bow_users', ['id' => 1]);
 */
trait MockDatabaseTrait
{
    /** @var array<string, bool> table => exists */
    private array $mockTables = [];

    /** @var array<string, list<list<array<string, mixed>>>> table => queued row sets (last sticky) */
    private array $mockQueuedSets = [];

    /** @var array<string, list<array<string, mixed>|null>> table => queued single rows (last sticky) */
    private array $mockQueuedRows = [];

    /** Table the in-flight select() was bound to (set by ->from()). */
    private string $mockCurrentTable = '';

    /** @var list<array{table: string, values: array<string, mixed>}> */
    private array $mockInserts = [];

    /** @var list<array{table: string, set: array<string, mixed>, where: list<list<mixed>>}> */
    private array $mockUpdates = [];

    /** @var list<array{table: string, where: array<string, mixed>}> */
    private array $mockDeletes = [];

    /** @var list<array{table: string, args: list<mixed>}> select()->where() calls in order */
    private array $mockSelectWheres = [];

    /**
     * @param array<string, bool> $tables table name => exists
     */
    protected function mockDatabase(array $tables): DatabaseInterface
    {
        $this->mockTables = $tables;
        $this->mockQueuedSets = [];
        $this->mockQueuedRows = [];
        $this->mockCurrentTable = '';
        $this->mockInserts = [];
        $this->mockUpdates = [];
        $this->mockDeletes = [];
        $this->mockSelectWheres = [];

        $select = $this->createMock(SelectQuery::class);
        $statement = $this->createMock(StatementInterface::class);
        $statement->method('fetch')->willReturnCallback(
            fn (int $mode = StatementInterface::FETCH_ASSOC): mixed => $this->mockPopRow($this->mockCurrentTable),
        );
        $statement->method('fetchAll')->willReturnCallback(
            fn (int $mode = StatementInterface::FETCH_ASSOC): array => $this->mockPopSet($this->mockCurrentTable),
        );
        $this->mockStatement = $statement;

        $select->method('from')->willReturnCallback(function (mixed $table) use ($select): SelectQuery {
            if (\is_string($table)) {
                $this->mockCurrentTable = $table;
            }

            return $select;
        });
        $select->method('where')->willReturnCallback(function (...$args) use ($select): SelectQuery {
            $this->mockSelectWheres[] = ['table' => $this->mockCurrentTable, 'args' => $args];

            return $select;
        });
        $select->method('orderBy')->willReturnCallback(fn (...$args): SelectQuery => $select);
        $select->method('limit')->willReturnCallback(fn (...$args): SelectQuery => $select);
        $select->method('fetchAll')->willReturnCallback(
            fn (int $mode = StatementInterface::FETCH_ASSOC): array => $this->mockPopSet($this->mockCurrentTable),
        );
        $select->method('run')->willReturnCallback(fn (): StatementInterface => $this->mockStatement);

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturnCallback(
            fn (string $name): bool => (bool) ($this->mockTables[$name] ?? false),
        );
        $db->method('select')->willReturnCallback(fn (mixed ...$columns): SelectQuery => $select);

        $db->method('update')->willReturnCallback(function (string $table = ''): UpdateQuery {
            $state = ['table' => $table, 'set' => [], 'where' => []];
            $update = $this->createMock(UpdateQuery::class);
            $update->method('set')->willReturnCallback(
                function (string $column, mixed $value) use ($update, &$state): UpdateQuery {
                    $state['set'][$column] = $value;

                    return $update;
                },
            );
            $update->method('where')->willReturnCallback(
                function (...$args) use ($update, &$state): UpdateQuery {
                    $state['where'][] = $args;

                    return $update;
                },
            );
            $update->method('run')->willReturnCallback(function () use (&$state): int {
                $this->mockUpdates[] = $state;

                return 0;
            });

            return $update;
        });

        $db->method('insert')->willReturnCallback(function (string $table = ''): InsertQuery {
            $state = ['table' => $table, 'values' => []];
            $insert = $this->createMock(InsertQuery::class);
            $insert->method('values')->willReturnCallback(
                function (mixed $rowsets) use ($insert, &$state): InsertQuery {
                    $state['values'] = \is_array($rowsets) ? $rowsets : [];

                    return $insert;
                },
            );
            $insert->method('run')->willReturnCallback(function () use (&$state): int {
                $this->mockInserts[] = $state;

                return 1;
            });

            return $insert;
        });

        $db->method('delete')->willReturnCallback(function (string $table = '', array $where = []): DeleteQuery {
            $state = ['table' => $table, 'where' => $where];
            $delete = $this->createMock(DeleteQuery::class);
            $delete->method('run')->willReturnCallback(function () use (&$state): int {
                $this->mockDeletes[] = $state;

                return 0;
            });

            return $delete;
        });

        return $db;
    }

    /**
     * Queue row sets for successive fetchAll() reads of a table.
     * Each call pops the next set; the LAST set stays sticky.
     */
    protected function queueRows(string $table, array ...$sets): void
    {
        $this->mockQueuedSets[$table] = array_merge($this->mockQueuedSets[$table] ?? [], $sets);
    }

    /**
     * Queue single rows for successive fetch() reads of a table.
     * Each call pops the next row; the LAST row stays sticky.
     */
    protected function queueRow(string $table, ?array ...$rows): void
    {
        $this->mockQueuedRows[$table] = array_merge($this->mockQueuedRows[$table] ?? [], $rows);
    }

    /** Recorded INSERTs, optionally filtered by table. */
    protected function mockInserts(?string $table = null): array
    {
        if ($table === null) {
            return $this->mockInserts;
        }

        return array_values(array_filter(
            $this->mockInserts,
            static fn (array $entry): bool => $entry['table'] === $table,
        ));
    }

    /** Recorded UPDATEs (each: table/set/where), optionally filtered by table. */
    protected function mockUpdates(?string $table = null): array
    {
        if ($table === null) {
            return $this->mockUpdates;
        }

        return array_values(array_filter(
            $this->mockUpdates,
            static fn (array $entry): bool => $entry['table'] === $table,
        ));
    }

    /** Recorded DELETEs, optionally filtered by table. */
    protected function mockDeletes(?string $table = null): array
    {
        if ($table === null) {
            return $this->mockDeletes;
        }

        return array_values(array_filter(
            $this->mockDeletes,
            static fn (array $entry): bool => $entry['table'] === $table,
        ));
    }

    /** Recorded select()->where() calls as {table, args} in call order. */
    protected function mockSelectWheres(): array
    {
        return $this->mockSelectWheres;
    }

    /** Pop the next queued fetchAll() set for a table (last one is sticky). */
    private function mockPopSet(string $table): array
    {
        $queue = $this->mockQueuedSets[$table] ?? [];
        if ($queue === []) {
            return [];
        }

        if (\count($queue) > 1) {
            array_shift($this->mockQueuedSets[$table]);

            return $queue[0];
        }

        return $queue[0];
    }

    /** Pop the next queued fetch() row for a table (last one is sticky). */
    private function mockPopRow(string $table): ?array
    {
        $queue = $this->mockQueuedRows[$table] ?? [];
        if ($queue === []) {
            return null;
        }

        if (\count($queue) > 1) {
            array_shift($this->mockQueuedRows[$table]);

            return $queue[0];
        }

        return $queue[0];
    }

    /** @var StatementInterface|null shared statement mock (set by mockDatabase) */
    private ?StatementInterface $mockStatement = null;
}
