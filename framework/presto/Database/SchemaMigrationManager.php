<?php

declare(strict_types=1);

namespace PrestoWorld\Database;

use Cycle\Database\DatabaseInterface;

class SchemaMigrationManager
{
    private DatabaseInterface $db;
    private string $migrationsPath;
    /** @var list<string> */
    private array $migrationPaths;
    private string $tablePrefix;

    private const MIGRATIONS_TABLE = 'pw_migrations';

    /**
     * @param list<string> $moduleMigrationPaths Directories owned by enabled
     *        modules. Module migrations take precedence over published copies
     *        in database/migrations.
     */
    public function __construct(DatabaseInterface $db, string $basePath, array $moduleMigrationPaths = [])
    {
        $this->db = $db;
        $this->migrationsPath = $basePath . '/database/migrations';
        $this->tablePrefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';

        $paths = array_merge([$this->migrationsPath], $moduleMigrationPaths);
        $this->migrationPaths = array_values(array_unique(array_filter(
            array_map(static fn (string $path): string => rtrim($path, '/'), $paths),
            static fn (string $path): bool => $path !== '',
        )));
    }

    /**
     * All migration files keyed by migration name, sorted by name. Duplicate
     * names are only allowed when the database/migrations copy is shadowed by
     * the module-owned file (modules are the source of truth).
     *
     * @return array<string, string>
     */
    public function migrationFiles(): array
    {
        $files = [];
        $owners = [];

        foreach ($this->migrationPaths as $path) {
            if (!is_dir($path)) {
                continue;
            }

            foreach (glob($path . '/*.php') ?: [] as $file) {
                $name = basename($file, '.php');

                if (isset($files[$name])) {
                    $existingIsRoot = ($owners[$name] ?? '') === $this->migrationsPath;
                    if ($path === $this->migrationsPath) {
                        continue;
                    }
                    if (!$existingIsRoot) {
                        throw new \RuntimeException(sprintf(
                            'Duplicate migration "%s" in "%s" and "%s". Rename one of them.',
                            $name,
                            $owners[$name],
                            $path,
                        ));
                    }
                }

                $files[$name] = $file;
                $owners[$name] = $path;
            }
        }

        ksort($files);

        return $files;
    }

    public function ensureMigrationsTable(): void
    {
        if ($this->db->hasTable(self::MIGRATIONS_TABLE)) {
            return;
        }

        $schema = $this->db->table(self::MIGRATIONS_TABLE)->getSchema();
        $schema->primary('id');
        $schema->column('migration')->string(255);
        $schema->column('batch')->integer();
        $schema->column('executed_at')->datetime()->defaultValue('CURRENT_TIMESTAMP');
        $schema->index(['migration'])->unique();
        $schema->save();
    }

    public function getExecutedMigrations(): array
    {
        $this->ensureMigrationsTable();

        $rows = $this->db->select('migration')
            ->from(self::MIGRATIONS_TABLE)
            ->orderBy('id', 'ASC')
            ->fetchAll();

        return array_map(fn(array $row) => $row['migration'], $rows);
    }

    public function markExecuted(string $name, int $batch): void
    {
        $this->db->insert(self::MIGRATIONS_TABLE)->values([
            'migration' => $name,
            'batch' => $batch,
        ])->run();
    }

    public function markRemoved(string $name): void
    {
        $this->db->delete(self::MIGRATIONS_TABLE)
            ->where('migration', $name)
            ->run();
    }

    public function runMigrations(bool $force = false): array
    {
        $this->ensureMigrationsTable();
        $executed = $this->getExecutedMigrations();

        if (!is_dir($this->migrationsPath)) {
            mkdir($this->migrationsPath, 0755, true);
        }

        $batch = $this->getNextBatch();
        $created = [];
        $skipped = [];

        foreach ($this->migrationFiles() as $name => $file) {
            if (in_array($name, $executed, true)) {
                $skipped[] = $name;
                continue;
            }

            $migration = require $file;

            if ($migration instanceof MigrationInterface) {
                $migration->up($this->db, $this->tablePrefix);
                $this->markExecuted($name, $batch);
                $created[] = $name;
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function rollbackLastBatch(): array
    {
        $this->ensureMigrationsTable();

        $batch = ((int) $this->db->select('batch')->from(self::MIGRATIONS_TABLE)->max('batch')) + 0;
        if ($batch === 0) {
            return [];
        }

        $rolledBack = [];
        $rows = $this->db->select('migration')
            ->from(self::MIGRATIONS_TABLE)
            ->where('batch', $batch)
            ->orderBy('id', 'DESC')
            ->fetchAll();

        $names = array_map(fn(array $row) => $row['migration'], $rows);

        $files = $this->migrationFiles();

        foreach ($names as $name) {
            $file = $files[$name] ?? null;
            if ($file !== null && is_file($file)) {
                $migration = require $file;
                if ($migration instanceof MigrationInterface) {
                    $migration->down($this->db, $this->tablePrefix);
                }
            }
            $this->markRemoved($name);
            $rolledBack[] = $name;
        }

        return $rolledBack;
    }

    private function getNextBatch(): int
    {
        return ((int) $this->db->select('batch')->from(self::MIGRATIONS_TABLE)->max('batch')) + 1;
    }
}
