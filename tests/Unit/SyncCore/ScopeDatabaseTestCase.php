<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Core\SyncCore\Storage\SyncJobRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncMappingRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncPayloadVersionRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncRecordRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncSettingsRepository;

/**
 * Base class for scope-aware sync storage tests: a fresh in-memory sqlite
 * database per test with the SyncCore migrations applied.
 */
abstract class ScopeDatabaseTestCase extends TestCase
{
    protected const PREFIX = 'pw_';

    /** @var array<string, object> */
    private static array $migrationCache = [];

    protected DatabaseInterface $db;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => [
                'sqlite' => new SQLiteDriverConfig(),
            ],
            'databases' => [
                'default' => ['connection' => 'sqlite'],
            ],
        ]);

        $this->db = (new DatabaseManager($config))->database('default');
    }

    /**
     * Run the base sync tables migration (001) plus the scope migration (002).
     */
    protected function migrate(): void
    {
        $root = dirname(__DIR__, 3);
        $this->migration($root . '/framework/presto/SyncCore/migrations/001_sync_tables.php')->up($this->db, self::PREFIX);
        $this->migration($root . '/framework/presto/SyncCore/migrations/002_sync_scope.php')->up($this->db, self::PREFIX);
    }

    /**
     * Run only the base migration (schema before scoping existed).
     */
    protected function migrateBase(): void
    {
        $root = dirname(__DIR__, 3);
        $this->migration($root . '/framework/presto/SyncCore/migrations/001_sync_tables.php')->up($this->db, self::PREFIX);
    }

    /**
     * Run only the payload-version migration (003) on top of migrate().
     */
    protected function migratePayloadVersions(): void
    {
        $root = dirname(__DIR__, 3);
        $this->migration($root . '/framework/presto/SyncCore/migrations/003_sync_payload_versions.php')->up($this->db, self::PREFIX);
    }

    protected function settings(): SyncSettingsRepository
    {
        return new SyncSettingsRepository($this->db, self::PREFIX);
    }

    protected function jobs(): SyncJobRepository
    {
        return new SyncJobRepository($this->db, self::PREFIX);
    }

    protected function mappings(): SyncMappingRepository
    {
        return new SyncMappingRepository($this->db, self::PREFIX);
    }

    protected function records(): SyncRecordRepository
    {
        return new SyncRecordRepository($this->db, self::PREFIX);
    }

    protected function payloadVersions(): SyncPayloadVersionRepository
    {
        return new SyncPayloadVersionRepository($this->db, self::PREFIX);
    }

    /**
     * Migrations are stateless anonymous objects; load each file once so
     * repeated includes never redeclare the anonymous class.
     */
    private function migration(string $path): object
    {
        return self::$migrationCache[$path] ??= require $path;
    }
}
