<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\AccessControl\AccessControlManager;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Contracts\TagRepositoryInterface;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteCatalogController;
use PrestoWorld\Modules\BookPress\Service\CatalogImportService;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use Witals\Framework\Application;
use Witals\Framework\Container\Container;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * HTTP contract of the owner-scoped BookPress catalog API.
 * Scope/ownership come from the auth token's user_id vs
 * bow_bookpress_owners.owner_id (subsites.store_id → owners.id, 1:1).
 */
class SiteCatalogControllerTest extends TestCase
{
    private const PREFIX = 'pw_';

    private Application $app;

    private DatabaseInterface $db;

    private object $auth;

    private SiteCatalogController $controller;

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
        if (!function_exists('auth_user')) {
            require $root . '/app/Support/helpers.php';
        }
        foreach (['002_bookpress_subsites', '010_split_bookpress_owners'] as $name) {
            $migration = require $root . '/modules/BookPress/Migrations/' . $name . '.php';
            $migration->up($this->db, self::PREFIX);
        }
        $migration = require $root . '/modules/BookPress/Migrations/006_bookpress_catalog.php';
        $migration->up($this->db, self::PREFIX);
        // Products live in bow_products (unified) — 006 no longer creates
        // bookpress_products, so run the unified table + audit columns too.
        (require $root . '/modules/BookPress/Migrations/008_unified_products_bow_products.php')->up($this->db, self::PREFIX);
        (require $root . '/database/migrations/2026_11_07_000002_bow_products_audit_flags.php')->up($this->db, self::PREFIX);

        $this->seedStoreAndSubsite();

        $this->app = new class(base_path()) extends Application {
            public function __construct(string $basePath)
            {
                parent::__construct($basePath);
            }

            public function config(string $key, mixed $default = null): mixed
            {
                return $default;
            }
        };
        Container::setInstance($this->app);

        $this->app->instance(DatabaseInterface::class, $this->db);
        $this->app->instance(RouteResolverInterface::class, $this->fakeRouteResolver());
        $this->app->instance(ProductRepositoryInterface::class, new \PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository($this->db, self::PREFIX));
        $this->app->instance(CategoryRepositoryInterface::class, new \PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository($this->db, self::PREFIX));
        $this->app->instance(TagRepositoryInterface::class, new \PrestoWorld\Modules\BookPress\Storage\BookPress\TagRepository($this->db, self::PREFIX));
        $this->app->instance(CatalogImportService::class, $this->fakeImporter());

        $this->controller = new SiteCatalogController(
            new SiteContextResolver($this->app, $this->app->make(RouteResolverInterface::class), $this->db),
            $this->app->make(ProductRepositoryInterface::class),
            $this->app->make(CategoryRepositoryInterface::class),
            $this->app->make(TagRepositoryInterface::class),
            $this->app->make(CatalogImportService::class),
            $this->app->make(DatabaseInterface::class),
        );

        $this->auth = new class implements AuthContextInterface {
            public ?TokenInterface $token = null;
            public function start(TokenInterface $token, ?object $actor = null): void { $this->token = $token; }
            public function getToken(): ?TokenInterface { return $this->token; }
            public function getActor(): ?object { return null; }
            public function close(): void { $this->token = null; }
            public function isClosed(): bool { return $this->token === null; }
        };
        $this->app->instance(AuthContextInterface::class, $this->auth);

        $this->loginAs('user-42');
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        parent::tearDown();
    }

    public function test_unauthenticated_gets_401(): void
    {
        $this->auth->token = null;
        $response = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/products');
        $this->assertSame(401, $response->getStatusCode());
        $this->assertFalse($this->payload($response)['success']);
    }

    public function test_non_owner_gets_403(): void
    {
        $this->loginAs('user-other');
        $response = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/products');
        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_root_user_can_access_another_users_site(): void
    {
        $this->app->instance(
            AccessControlManager::class,
            new class($this->app) extends AccessControlManager {
                public function hasRole(string $subject, string $roleSlug): bool
                {
                    return $subject === 'root-user' && $roleSlug === 'root';
                }
            },
        );
        $this->loginAs('root-user');
        $response = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/products');
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_root_role_claim_does_not_grant_access_without_acl_assignment(): void
    {
        $this->loginAs('user-other', 'root');
        $response = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/products');
        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_unknown_site_gets_404(): void
    {
        $response = $this->handle('GET', '/bookpress/api/no-such-site/catalog/products');
        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_list_products_is_scoped_to_subsite(): void
    {
        $repo = $this->app->make(ProductRepositoryInterface::class);
        $repo->save('biz-1', ['external_id' => 'p1', 'name' => 'Sách A', 'subsite_id' => 'demo-bookpress', 'source' => 'manual']);
        $repo->save('biz-1', ['external_id' => 'p2', 'name' => 'Sách B', 'subsite_id' => 'other-sub', 'source' => 'manual']);

        $response = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/products');
        $this->assertSame(200, $response->getStatusCode());
        $data = $this->payload($response)['data'];

        $this->assertSame(1, $data['total']);
        $this->assertSame('Sách A', $data['items'][0]['name']);
    }

    public function test_create_and_show_product_round_trip(): void
    {
        $repo = $this->app->make(ProductRepositoryInterface::class);
        $catRepo = new \PrestoWorld\Modules\BookPress\Storage\BookPress\CategoryRepository($this->db, self::PREFIX);
        $tagRepo = new \PrestoWorld\Modules\BookPress\Storage\BookPress\TagRepository($this->db, self::PREFIX);
        $catRepo->save('biz-1', ['external_id' => 'cat-1', 'name' => 'Cat 1', 'subsite_id' => 'demo-bookpress']);
        $tagRepo->save('biz-1', ['external_id' => 'tag-1', 'name' => 'Tag 1', 'subsite_id' => 'demo-bookpress']);

        $created = $this->handle('POST', '/bookpress/api/demo-bookpress/catalog/products', [
            'external_id' => 'p-new',
            'name' => 'Sách mới',
            'sku' => 'SKU-1',
            'price' => 150000,
            'stock' => 3,
            'category_ids' => ['cat-1'],
            'tag_ids' => ['tag-1'],
        ]);
        $this->assertSame(201, $created->getStatusCode());
        $this->assertSame('Sách mới', $this->payload($created)['data']['product']['name']);

        $shown = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/products/p-new');
        $data = $this->payload($shown)['data']['product'];
        $this->assertSame('Sách mới', $data['name']);
        $this->assertSame('SKU-1', $data['sku']);
        $this->assertSame(3, $data['stock']);
        $this->assertSame(['cat-1'], array_column($data['categories'], 'external_id'));
        $this->assertSame(['tag-1'], array_column($data['tags'], 'external_id'));
    }

    public function test_update_and_delete_product(): void
    {
        $repo = $this->app->make(ProductRepositoryInterface::class);
        $repo->save('biz-1', ['external_id' => 'p-upd', 'name' => 'Cũ', 'subsite_id' => 'demo-bookpress']);

        $updated = $this->handle('PUT', '/bookpress/api/demo-bookpress/catalog/products/p-upd', [
            'name' => 'Mới hơn',
            'price' => 999000,
        ]);
        $this->assertSame(200, $updated->getStatusCode());
        $this->assertSame('Mới hơn', $this->payload($updated)['data']['product']['name']);

        $deleted = $this->handle('DELETE', '/bookpress/api/demo-bookpress/catalog/products/p-upd');
        $this->assertSame(200, $deleted->getStatusCode());
        $this->assertTrue($this->payload($deleted)['data']['deleted']);

        $gone = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/products/p-upd');
        $this->assertSame(404, $gone->getStatusCode());
    }

    public function test_categories_crud_and_tree(): void
    {
        $catRepo = $this->app->make(CategoryRepositoryInterface::class);
        $created = $this->handle('POST', '/bookpress/api/demo-bookpress/catalog/categories', [
            'external_id' => 'c-new',
            'name' => 'Văn học',
            'sort_order' => 1,
        ]);
        $this->assertSame(201, $created->getStatusCode());
        $this->assertSame('Văn học', $this->payload($created)['data']['category']['name']);

        $tree = $this->handle('GET', '/bookpress/api/demo-bookpress/catalog/categories/tree');
        $this->assertSame(200, $tree->getStatusCode());
        $this->assertIsArray($this->payload($tree)['data']['items']);

        $updated = $this->handle('PUT', '/bookpress/api/demo-bookpress/catalog/categories/c-new', [
            'name' => 'Văn học mới',
        ]);
        $this->assertSame(200, $updated->getStatusCode());

        $deleted = $this->handle('DELETE', '/bookpress/api/demo-bookpress/catalog/categories/c-new');
        $this->assertSame(200, $deleted->getStatusCode());
        $this->assertTrue($this->payload($deleted)['data']['deleted']);
    }

    public function test_tags_crud(): void
    {
        $tagRepo = $this->app->make(TagRepositoryInterface::class);
        $created = $this->handle('POST', '/bookpress/api/demo-bookpress/catalog/tags', [
            'external_id' => 't-new',
            'name' => 'Giá rẻ',
        ]);
        $this->assertSame(201, $created->getStatusCode());
        $this->assertSame('Giá rẻ', $this->payload($created)['data']['tag']['name']);

        $deleted = $this->handle('DELETE', '/bookpress/api/demo-bookpress/catalog/tags/t-new');
        $this->assertSame(200, $deleted->getStatusCode());
        $this->assertTrue($this->payload($deleted)['data']['deleted']);
    }

    public function test_import_without_connection_maps_to_409(): void
    {
        $response = $this->handle('POST', '/bookpress/api/demo-bookpress/catalog/import', []);
        $this->assertSame(409, $response->getStatusCode());
        $this->assertStringContainsString('Chưa kết nối Nhanh.vn', $this->payload($response)['error'] ?? '');
    }

    public function test_method_not_allowed_maps_to_405(): void
    {
        $response = $this->handle('PATCH', '/bookpress/api/demo-bookpress/catalog/products');
        $this->assertSame(405, $response->getStatusCode());
    }

    private function fakeRouteResolver(): RouteResolverInterface
    {
        $mock = $this->createMock(RouteResolverInterface::class);
        $mock->method('resolveBySiteId')->willReturnCallback(function ($siteId) {
            if ($siteId === 'demo-bookpress') {
                return [
                    'subsite_id' => 'demo-bookpress',
                    'store_id' => '1',
                    'business_id' => 'biz-1',
                ];
            }
            return null;
        });
        return $mock;
    }

    private function fakeImporter(): CatalogImportService
    {
        // Real importer bound to real repo; import without connection throws 409.
        return new CatalogImportService(
            $this->createMock(\PrestoWorld\Modules\BookPress\Contracts\NhanhProductSourceInterface::class),
            $this->app->make(ProductRepositoryInterface::class),
            $this->app,
        );
    }

    /**
     * Seed a store owned by user-42 + a subsite demo-bookpress.
     */
    private function seedStoreAndSubsite(): void
    {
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
            'owner_id' => 'user-42',
            'store_name' => 'Cửa hàng sách demo',
            'slug' => 'demo-store',
            'theme' => 'amber',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();
    }

    private function loginAs(string $userId, string $role = 'user'): void
    {
        $this->auth->token = new class($userId, $role) implements TokenInterface {
            public function __construct(private string $userId, private string $role) {}
            public function getID(): string { return 'tok-' . $this->userId; }
            public function getPayload(): array { return ['user_id' => $this->userId, 'role' => $this->role]; }
            public function getExpiresAt(): ?\DateTimeInterface { return null; }
        };
    }

    private function handle(string $method, string $uri, array $post = [], string $siteId = 'demo-bookpress'): Response
    {
        return $this->controller->handle(new Request($method, $uri, [], [], $post), $siteId);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Response $response): array
    {
        return json_decode($response->getContent(), true) ?: [];
    }
}
