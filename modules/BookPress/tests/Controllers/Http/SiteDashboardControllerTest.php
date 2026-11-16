<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Admin\Screen\Screen;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteDashboardController;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Application;
use Witals\Framework\Container\Container;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;

class SiteDashboardControllerTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private Application $app;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $this->db = (new DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 5);
        foreach (['002_bookpress_subsites', '010_split_bookpress_owners'] as $name) {
            $migration = require $root . '/modules/BookPress/Migrations/' . $name . '.php';
            $migration->up($this->db, self::PREFIX);
        }

        $prefix = self::PREFIX;
        $this->app = new class($prefix, base_path()) extends Application {
            public function __construct(private string $prefix, string $basePath)
            {
                parent::__construct($basePath);
            }

            public function config(string $key, mixed $default = null): mixed
            {
                if ($key === 'bookpress.table_prefix') {
                    return $this->prefix;
                }
                return $default;
            }
        };
        Container::setInstance($this->app);

        $now = time();
        // Subsite
        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'id' => 1,
            'external_id' => 'ext-sub-1',
            'business_id' => 'biz-1',
            'store_id' => '1', // 1:1 with owners.id
            'subsite_id' => 'demo-bookpress',
            'slug' => 'demo-bookpress',
            'title' => 'Demo BookPress',
            'theme' => 'amber',
            'layout' => 'default',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        // Owner
        $this->db->insert(self::PREFIX . 'bookpress_owners')->values([
            'id' => 1,
            'business_id' => 'biz-1',
            'external_id' => 'ext-owner-1',
            'subsite_id' => 'demo-bookpress',
            'owner_id' => '1',
            'store_name' => 'Demo Store',
            'slug' => 'demo-store',
            'theme' => 'amber',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        parent::tearDown();
    }

    public function test_dashboard_injects_complete_initial_state(): void
    {
        $routeResolver = $this->createMock(RouteResolverInterface::class);
        $routeResolver->method('resolveBySiteId')->willReturn([
            'subsite_id' => 'demo-bookpress',
            'store_id' => '1',
            'business_id' => 'biz-1',
        ]);
        $screenRegistry = $this->createMock(DashboardScreenRegistryInterface::class);
        $screenRegistry->method('getScreens')->willReturn([
            new Screen(
                id: 'bookpress-site-dashboard',
                title: 'Tổng quan sub-site',
                icon: 'Layout',
                position: 62,
                source: 'module',
            ),
            new Screen(
                id: 'bookpress-catalog',
                title: 'Sản phẩm & Danh mục',
                icon: 'Package',
                position: 63,
                source: 'module',
            ),
        ]);
        $auth = new class implements AuthContextInterface {
            public function start(TokenInterface $token, ?object $actor = null): void {}
            public function getToken(): ?TokenInterface
            {
                return new class implements TokenInterface {
                    public function getID(): string { return 'token-1'; }
                    public function getPayload(): array { return ['user_id' => '1']; }
                    public function getExpiresAt(): ?\DateTimeInterface { return null; }
                };
            }
            public function getActor(): ?object { return null; }
            public function close(): void {}
            public function isClosed(): bool { return false; }
        };

        $controller = new SiteDashboardController(
            new SiteContextResolver($this->app, $routeResolver, $this->db),
            $auth,
            $screenRegistry,
        );
        $response = $controller(new Request('GET', '/bookpress/demo-bookpress/dashboard'), 'demo-bookpress');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertMatchesRegularExpression(
            '/window\.__INITIAL_DASHBOARD_STATE__ = (.+);<\/script>/',
            $response->getContent(),
        );
        preg_match('/window\.__INITIAL_DASHBOARD_STATE__ = (.+);<\/script>/', $response->getContent(), $matches);
        $state = json_decode($matches[1] ?? '', true);

        $this->assertIsArray($state);
        $this->assertSame(['bookpress-site-dashboard', 'bookpress-catalog'], array_column($state['screens'], 'id'));
        $this->assertSame('bookpress-site-dashboard', $state['page']['screenId']);
        $this->assertSame(
            '/bookpress/demo-bookpress/dashboard/bookpress-catalog',
            $state['menuSections'][0]['items'][1]['url'],
        );
        $this->assertSame([], $state['widgets']);
        $this->assertSame([], $state['screenOptions']);
        $this->assertSame(['items' => []], $state['adminBar']);
        $this->assertSame('1', $state['user']['id']);

        $catalogResponse = $controller(
            new Request('GET', '/bookpress/demo-bookpress/dashboard/bookpress-catalog'),
            'demo-bookpress',
            'bookpress-catalog',
        );
        preg_match(
            '/window\.__INITIAL_DASHBOARD_STATE__ = (.+);<\/script>/',
            $catalogResponse->getContent(),
            $catalogMatches,
        );
        $catalogState = json_decode($catalogMatches[1] ?? '', true);
        $this->assertSame('bookpress-catalog', $catalogState['page']['screenId']);
    }
}
