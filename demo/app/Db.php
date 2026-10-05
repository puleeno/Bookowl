<?php

declare(strict_types=1);

namespace Bookowl\Demo;

use PDO;
use PDOStatement;
use RuntimeException;

/**
 * Lớp bọc mỏng quanh PDO. Trong repo thật chỗ này là Cycle\Database\DatabaseInterface
 * (specs/architecture.md §6) — demo dùng PDO với MySQL (chính) / SQLite (fallback).
 *
 * Khác biệt driver được cô lập sau vài helper:
 *  - upsert()      : ON DUPLICATE KEY UPDATE (MySQL) vs ON CONFLICT (SQLite)
 *  - forUpdate()   : SELECT ... FOR UPDATE (MySQL/InnoDB) vs BEGIN IMMEDIATE (SQLite)
 *  - limitClause() : LIMIT/OFFSET không nhận placeholder ở native prepared MySQL
 */
final class Db
{
    private static ?Db $instance = null;

    private PDO $pdo;

    private function __construct(PDO $pdo, private string $driver)
    {
        $this->pdo = $pdo;
    }

    public static function instance(): Db
    {
        if (self::$instance === null) {
            self::$instance = new self(self::connect(), Config::driver());
        }

        return self::$instance;
    }

    private static function connect(): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        if (Config::driver() === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                Config::dbHost(),
                Config::dbPort(),
                Config::dbName(),
                Config::dbCharset()
            );

            $pdo = new PDO($dsn, Config::dbUser(), Config::dbPassword(), $options);
            // Tiếng Việt: cần collation đầy đủ để LIKE/SO sắp xếp đúng
            $collation = Config::dbCharset() . '_unicode_ci';
            $pdo->exec(sprintf('SET NAMES "%s" COLLATE "%s"', Config::dbCharset(), $collation));
            $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
            $pdo->exec('SET SESSION innodb_lock_wait_timeout = 8');

            return $pdo;
        }

        $path = Config::sqlitePath();
        $dir = dirname($path);

        if (!is_dir($dir)) {
            mkdir($dir, 0o777, true);
        }

        $pdo = new PDO('sqlite:' . $path, null, null, $options);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function isMySql(): bool
    {
        return $this->driver === 'mysql';
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $name = is_int($key) ? $key + 1 : $key;
            $type = PDO::PARAM_STR;

            if (is_int($value)) {
                $type = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $value = $value ? 1 : 0;
                $type = PDO::PARAM_INT;
            } elseif ($value === null) {
                $type = PDO::PARAM_NULL;
            }

            $stmt->bindValue($name, $value, $type);
        }

        $stmt->execute();

        return $stmt;
    }

    /** @return array<string,mixed>|null */
    public function first(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /** @return list<array<string,mixed>> */
    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $this->run($sql, $data);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];

        foreach (array_keys($data) as $column) {
            $sets[] = $column . ' = :set_' . $column;
        }

        $params = [];

        foreach ($data as $column => $value) {
            $params['set_' . $column] = $value;
        }

        foreach ($whereParams as $key => $value) {
            $params[ltrim((string) $key, ':')] = $value;
        }

        $sql = sprintf('UPDATE %s SET %s WHERE %s', $table, implode(', ', $sets), $where);

        return $this->run($sql, $params)->rowCount();
    }

    /**
     * Upsert portable.
     *
     * $insert là cột => giá trị (giá trị thường luôn bind).
     * $update là cột => biểu thức SQL; muốn nối vào giá trị đã có (ví dụ `value + 1`)
     * thì bọc bằng Raw::of('value + 1') thay vì truyền chuỗi trần — chuỗi JSON
     * chứa ':' không được phép bị hiểu nhầm là biểu thức SQL.
     */
    public function upsert(string $table, array $insert, array $update): void
    {
        $columns = array_keys($insert);
        $placeholders = [];
        $params = [];

        foreach ($insert as $column => $value) {
            $placeholders[] = ':' . $column;
            $params[$column] = $value;
        }

        $sets = [];

        foreach ($update as $column => $expression) {
            $sets[] = $column . ' = ' . (is_string($expression) && ctype_digit($expression)
                ? (string) (int) $expression
                : $expression);
        }

        // SQLite: bỏ conflict target để áp dụng cho mọi unique index
        $sql = $this->isMySql()
            ? sprintf(
                'INSERT INTO %s (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s',
                $table,
                implode(', ', $columns),
                implode(', ', $placeholders),
                implode(', ', $sets)
            )
            : sprintf(
                'INSERT INTO %s (%s) VALUES (%s) ON CONFLICT DO UPDATE SET %s',
                $table,
                implode(', ', $columns),
                implode(', ', $placeholders),
                implode(', ', $sets)
            );

        $this->run($sql, $params);
    }

    /** INSERT IGNORE — bỏ qua bản ghi trùng unique key */
    public function insertIgnore(string $table, array $data): void
    {
        $columns = array_keys($data);
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);

        $sql = $this->isMySql()
            ? sprintf(
                'INSERT IGNORE INTO %s (%s) VALUES (%s)',
                $table,
                implode(', ', $columns),
                implode(', ', $placeholders)
            )
            : sprintf(
                'INSERT OR IGNORE INTO %s (%s) VALUES (%s)',
                $table,
                implode(', ', $columns),
                implode(', ', $placeholders)
            );

        $this->run($sql, $data);
    }

    /**
     * LIMIT/OFFSET không nhận placeholder trong native prepared statement của MySQL.
     * Ép về int rồi nội suy — không có rủi ro SQL injection vì là số nguyên.
     */
    public function limitClause(int $limit, int $offset = 0): string
    {
        $sql = ' LIMIT ' . max(0, $limit);

        if ($offset > 0) {
            $sql .= ' OFFSET ' . $offset;
        }

        return $sql;
    }

    /**
     * @template T
     * @param callable(Db):T $callback
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        $nested = $this->pdo->inTransaction();

        if (!$nested) {
            $this->pdo->beginTransaction();
        }

        try {
            $result = $callback($this);

            if (!$nested) {
                $this->pdo->commit();
            }

            return $result;
        } catch (\Throwable $e) {
            if (!$nested && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /** Hàng đang được khoá ghi — tương đương SELECT ... FOR UPDATE */
    public function forUpdate(): string
    {
        return $this->isMySql() ? ' FOR UPDATE' : '';
    }

    /**
     * Khoá chặt ngay khi mở transaction. Trên MySQL/InnoDB, BEGIN + SELECT FOR UPDATE
     * đã đủ (specs/features-user.md §6.2). Trên SQLite dùng BEGIN IMMEDIATE để giành
     * quyền ghi, tránh cửa sổ race.
     */
    public function beginImmediate(): void
    {
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Đã có transaction đang mở');
        }

        if ($this->isMySql()) {
            $this->pdo->beginTransaction();
        } else {
            $this->pdo->exec('BEGIN IMMEDIATE');
        }
    }

    public function commit(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    public function rollback(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    /** Xoá sạch bảng — chỉ dùng cho seeder demo */
    public function truncate(array $tables): void
    {
        if ($this->isMySql()) {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

            foreach ($tables as $table) {
                $this->pdo->exec('TRUNCATE TABLE ' . $table);
            }

            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

            return;
        }

        $this->pdo->exec('PRAGMA foreign_keys = OFF');

        foreach ($tables as $table) {
            $this->pdo->exec('DELETE FROM ' . $table);
            $this->pdo->exec("DELETE FROM sqlite_sequence WHERE name = " . $this->pdo->quote($table));
        }

        $this->pdo->exec('PRAGMA foreign_keys = ON');
    }
}
