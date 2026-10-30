<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Foundation\Database\ModuleSchemaManager;
use App\Config\ConfigManager;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use Cycle\Database\DatabaseProviderInterface;
use PHPUnit\Framework\TestCase;
use PrestoWorld\AccessControl\AccessControlManager;
use PrestoWorld\AccessControl\AccessControlServiceProvider;
use PrestoWorld\AccessControl\FirstUserRootAssigner;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Witals\Framework\Application;
use Witals\Framework\Container\Container;

class AccessControlCoreFeatureTest extends TestCase
{
    private const PREFIX = 'test_';

    private ?Container $previousContainer;
    private string|false $previousTablePrefix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousContainer = Container::getInstance();
        $this->previousTablePrefix = getenv('PW_TABLE_PREFIX');
        putenv('PW_TABLE_PREFIX=' . self::PREFIX);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
        if ($this->previousTablePrefix === false) {
            putenv('PW_TABLE_PREFIX');
        } else {
            putenv('PW_TABLE_PREFIX=' . $this->previousTablePrefix);
        }
        parent::tearDown();
    }

    public function test_core_provider_creates_schema_and_seeds_default_roles(): void
    {
        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $db = (new DatabaseManager($config))->database('default');
        $db->execute('PRAGMA foreign_keys = ON');
        $dbal = new class($db) implements DatabaseProviderInterface {
            public function __construct(private DatabaseInterface $db)
            {
            }

            public function database(?string $database = null): DatabaseInterface
            {
                return $this->db;
            }
        };

        $app = new Application(dirname(__DIR__, 2));
        $logger = new NullLogger();
        $app->instance(DatabaseProviderInterface::class, $dbal);
        $app->instance(DatabaseInterface::class, $db);
        $app->singleton(ConfigManager::class, fn() => new ConfigManager(dirname(__DIR__, 2)));
        $app->instance(LoggerInterface::class, $logger);
        $app->instance(
            ModuleSchemaManager::class,
            new ModuleSchemaManager($dbal, $logger, $db),
        );

        $provider = new AccessControlServiceProvider($app);
        $provider->register();
        $provider->boot();

        foreach ([
            self::PREFIX . 'acl_permissions',
            self::PREFIX . 'acl_roles',
            self::PREFIX . 'acl_role_permissions',
            self::PREFIX . 'acl_subject_roles',
        ] as $table) {
            $this->assertTrue($db->hasTable($table), "Expected core schema table {$table}.");
        }
        foreach ([
            self::PREFIX . 'acl_data_resources',
            self::PREFIX . 'acl_data_features',
            self::PREFIX . 'acl_module_permissions',
            self::PREFIX . 'acl_user_groups',
            self::PREFIX . 'acl_group_roles',
            self::PREFIX . 'acl_subject_groups',
            self::PREFIX . 'acl_module_roles',
            self::PREFIX . 'acl_module_features',
        ] as $table) {
            $this->assertFalse($db->hasTable($table), "Core RBAC should not create unused table {$table}.");
        }

        $rolesTable = self::PREFIX . 'acl_roles';
        $rolePermissionsTable = self::PREFIX . 'acl_subject_roles';
        $roles = array_column($db->select('slug')->from($rolesTable)->fetchAll(), 'slug');
        $this->assertContains('root', $roles);
        $this->assertContains('administrator', $roles);
        $this->assertContains('editor', $roles);

        /** @var AccessControlManager $manager */
        $manager = $app->make(AccessControlManager::class);
        $manager->assignRole('user-123', 'root');
        $this->assertTrue($manager->hasRole('user-123', 'root'));
        $this->assertTrue(
            (new AccessControlManager($app))->hasRole('user-123', 'root'),
            'Persisted role assignments must be loaded by a fresh AccessControlManager.',
        );
        $this->assertSame(
            'root',
            $db->select('role')->from($rolePermissionsTable)->where('subject', 'user-123')->fetchAll()[0]['role'],
        );
        (new FirstUserRootAssigner($db, self::PREFIX))->assign('first-user');
        $this->assertSame(
            'root',
            $db->select('role')->from($rolePermissionsTable)->where('subject', 'first-user')->fetchAll()[0]['role'],
        );
        (new FirstUserRootAssigner($db, self::PREFIX))->assign('first-user');
        $this->assertCount(
            1,
            $db->select('role')
                ->from($rolePermissionsTable)
                ->where('subject', 'first-user')
                ->where('role', 'root')
                ->fetchAll(),
        );
        $this->assertSame($app->make(AccessControlManager::class), \PrestoWorld\AccessControl\access($app));

        $rolesSchema = $db->table($rolesTable)->getSchema();
        $rolesSchema->declareDropped();
        $rolesSchema->save();
        $app->make(ModuleSchemaManager::class)->syncModule(
            dirname(__DIR__, 2) . '/framework/presto/AccessControl',
            self::PREFIX,
        );
        $this->assertTrue($db->hasTable($rolesTable), 'A missing table must be recreated even when the schema hash is unchanged.');

        $nextApp = new Application(dirname(__DIR__, 2));
        $nextApp->instance(DatabaseProviderInterface::class, $dbal);
        $nextApp->instance(DatabaseInterface::class, $db);
        $nextApp->singleton(ConfigManager::class, fn() => new ConfigManager(dirname(__DIR__, 2)));
        $nextApp->instance(LoggerInterface::class, $logger);
        $nextApp->instance(
            ModuleSchemaManager::class,
            new ModuleSchemaManager($dbal, $logger, $db),
        );
        $nextProvider = new AccessControlServiceProvider($nextApp);
        $nextProvider->register();
        $nextProvider->boot();

        $this->assertSame(
            count($roles),
            count($db->select('slug')->from($rolesTable)->fetchAll()),
            'Repeated core boot must not duplicate role rows.',
        );
    }
}
