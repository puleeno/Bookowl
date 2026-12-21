<?php

declare(strict_types=1);

namespace PrestoWorld\Foundation\Providers;

use Witals\Framework\Support\ServiceProvider;
use PrestoWorld\Bridge\WordPress\WordPressConfig;
use PrestoWorld\Foundation\Database\OptionRepository;
use App\Foundation\Database\ModuleSchemaManager;
use Cycle\Database\Config;
use Cycle\Database\DatabaseManager;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseProviderInterface;
use Psr\Log\LoggerInterface;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // libpq built with GSSAPI support initializes Kerberos on connect,
        // which can hard-crash the PHP worker under FastCGI/LSAPI (segfault,
        // no error output, HTTP 503 "oops"). Disable client-side GSS to avoid it.
        putenv('PGGSSENCMODE=disable');

        $this->app->singleton(DatabaseManager::class, function ($app) {
            $drivers = [];
            $databases = [];

            // Explicit connection requested via DB_CONNECTION (sqlite/pgsql/mysql).
            $connection = strtolower(trim((string) (getenv('DB_CONNECTION') ?: '')));

            // ── Native PrestoWorld: PostgreSQL (production) ──
            $pgDb = getenv('DB_PGSQL_DATABASE');
            if ($pgDb) {
                $drivers['presto_pgsql'] = new Config\PostgresDriverConfig(
                    connection: new Config\Postgres\TcpConnectionConfig(
                        database: $pgDb,
                        host: getenv('DB_PGSQL_HOST') ?: '127.0.0.1',
                        port: (int) (getenv('DB_PGSQL_PORT') ?: 5432),
                        user: getenv('DB_PGSQL_USERNAME') ?: 'prestoworld',
                        password: getenv('DB_PGSQL_PASSWORD') ?: 'prestoworld',
                    ),
                );
                $databases['presto_pgsql'] = ['connection' => 'presto_pgsql'];
            }

            // ── Legacy WordPress: MySQL ──
            $wordPressDetected = $this->configureWordPressConnection($app, $drivers, $databases);

            // ── SQLite (development, or whenever explicitly requested) ──
            if ($connection === 'sqlite' || !$wordPressDetected) {
                $sqlitePath = $app->basePath('storage/database.sqlite');
                if (file_exists($sqlitePath)) {
                    $drivers['presto_sqlite'] = new Config\SQLiteDriverConfig(
                        connection: new Config\SQLite\FileConnectionConfig(
                            database: $sqlitePath,
                        ),
                    );
                    $databases['presto_sqlite'] = ['connection' => 'presto_sqlite'];
                }
            }

            // ── Default 'presto' alias ──
            // An explicit DB_CONNECTION wins so a configured SQLite/MySQL setup
            // isn't silently hijacked by leftover PostgreSQL credentials.
            // Otherwise fall back to PostgreSQL > WordPress > SQLite.
            $default = match ($connection) {
                'sqlite' => $databases['presto_sqlite'] ?? null,
                'mysql', 'mariadb' => $databases['wordpress'] ?? null,
                'pgsql', 'postgres', 'postgresql' => $databases['presto_pgsql'] ?? null,
                default => null,
            };

            $databases['presto'] = $default
                ?? $databases['presto_pgsql']
                ?? $databases['wordpress']
                ?? $databases['presto_sqlite']
                ?? null;

            if ($databases['presto'] === null) {
                $drivers['presto_sqlite_mem'] = new Config\SQLiteDriverConfig(
                    connection: new Config\SQLite\MemoryConnectionConfig(),
                );
                $databases['presto'] = ['connection' => 'presto_sqlite_mem'];
            }

            return new DatabaseManager(
                new Config\DatabaseConfig([
                    'default' => 'presto',
                    'databases' => $databases,
                    'drivers' => $drivers,
                ])
            );
        });

        $this->app->singleton(\Cycle\Database\DatabaseProviderInterface::class, function ($app) {
            return $app->make(DatabaseManager::class);
        });

        $this->app->singleton(DatabaseInterface::class, function ($app) {
            return $app->make(DatabaseManager::class)->database('presto');
        });

        $this->app->singleton(ModuleSchemaManager::class, function ($app) {
            return new ModuleSchemaManager(
                $app->make(DatabaseProviderInterface::class),
                $app->make(LoggerInterface::class),
            );
        });

        $this->app->singleton(OptionRepository::class, function ($app) {
            return new OptionRepository($app->make(DatabaseInterface::class));
        });
    }

    private function configureWordPressConnection($app, array &$drivers, array &$databases): bool
    {
        $mysqlDb = null;
        $mysqlHost = '127.0.0.1';
        $mysqlPort = 3306;
        $mysqlUser = 'root';
        $mysqlPass = '';

        // The vendor wp-bridge BridgeServiceProvider stores WordPress config
        // as an array in the container under WordPressConfig::class
        if ($app->has(WordPressConfig::class)) {
            $wpConfig = $app->make(WordPressConfig::class);
            if (is_array($wpConfig)) {
                $mysqlDb = isset($wpConfig['DB_NAME']) && is_string($wpConfig['DB_NAME']) ? $wpConfig['DB_NAME'] : null;
                $mysqlHost = isset($wpConfig['DB_HOST']) && is_string($wpConfig['DB_HOST']) ? $wpConfig['DB_HOST'] : '127.0.0.1';
                $mysqlUser = isset($wpConfig['DB_USER']) && is_string($wpConfig['DB_USER']) ? $wpConfig['DB_USER'] : 'root';
                $mysqlPass = isset($wpConfig['DB_PASSWORD']) && is_string($wpConfig['DB_PASSWORD']) ? $wpConfig['DB_PASSWORD'] : '';
            }
        }

        if ($mysqlDb === null) {
            $mysqlDb = self::env('DB_MYSQL_DATABASE') ?: self::env('DB_NAME') ?: null;
            $mysqlHost = self::env('DB_MYSQL_HOST') ?: self::env('DB_HOST', '127.0.0.1');
            $mysqlPort = (int) (self::env('DB_MYSQL_PORT') ?: self::env('DB_PORT', '3306'));
            $mysqlUser = self::env('DB_MYSQL_USERNAME') ?: self::env('DB_USER', 'root');
            $mysqlPass = self::env('DB_MYSQL_PASSWORD') ?: self::env('DB_PASSWORD', '');
        }

        if (is_string($mysqlDb) && $mysqlDb !== '') {
            $drivers['wordpress_mysql'] = new Config\MySQLDriverConfig(
                connection: new Config\MySQL\TcpConnectionConfig(
                    database: $mysqlDb,
                    host: $mysqlHost,
                    port: $mysqlPort,
                    // Cycle's MySQL ConnectionConfig::DEFAULT_PDO_OPTIONS ships
                    // PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES "UTF8"', which
                    // runs AFTER the DSN charset and pins the session to
                    // utf8mb3. The schema is utf8mb4, so 4-byte values (emoji in
                    // currency_symbol, astral-plane chars in titles) failed with
                    // SQLSTATE 1366. Override it here — user options win over
                    // the driver defaults via array_replace().
                    charset: 'utf8mb4',
                    options: [
                        (defined('Pdo\\Mysql::ATTR_INIT_COMMAND') ? \Pdo\Mysql::ATTR_INIT_COMMAND : \PDO::MYSQL_ATTR_INIT_COMMAND) => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
                    ],
                    user: $mysqlUser !== '' ? $mysqlUser : null,
                    password: $mysqlPass !== '' ? $mysqlPass : null,
                ),
            );
            $databases['wordpress'] = ['connection' => 'wordpress_mysql'];
            return true;
        }

        return false;
    }

    private static function env(string $key, string $default = ''): string
    {
        $value = getenv($key);
        return $value !== false && $value !== '' ? $value : $default;
    }
}
