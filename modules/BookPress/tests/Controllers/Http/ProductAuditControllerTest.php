<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Controllers\Http\ProductAuditController;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository;
use Witals\Framework\Application;
use Witals\Framework\Container\Container;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * HTTP contract of the account-scoped BookPress product audit API:
 * locked/pending lists (owner-scoped via bookpress_owners.owner_id) and the
 * manual unlock (re-validate → manual_audit=true).
 */
class ProductAuditControllerTest extends TestCase
{
    private const PREFIX = 'pw_';

    private Application $app;

    private DatabaseInterface $db;

    private object $auth;

    private ProductAuditController $controller;

    /** @var array<string, int> */
    private array $ids = [];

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

        $this->createProductsTable();
        $this->seedStores();
        $this->seedProducts();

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
        $this->app->instance(
            ProductRepositoryInterface::class,
            new ProductRepository($this->db, self::PREFIX),
        );

        $this->controller = new ProductAuditController(
            $this->app->make(ProductRepositoryInterface::class),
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
        $response = $this->handle('GET', '/bookpress/api/audit/products');
        $this->assertSame(401, $response->getStatusCode());
        $this->assertFalse($this->payload($response)['success']);
    }

    public function test_locked_list_is_scoped_to_owned_stores(): void
    {
        $response = $this->handle('GET', '/bookpress/api/audit/products', [], ['state' => 'locked']);
        $this->assertSame(200, $response->getStatusCode());
        $data = $this->payload($response)['data'];

        $this->assertSame(2, $data['total']);
        $names = array_column($data['items'], 'name');
        sort($names);
        $this->assertSame(['Sách A (khóa)', 'Sách B (khóa)'], $names);

        // Another owner's locked product never appears.
        $this->assertNotContains('Sách của owner khác', $names);

        // validation_errors decoded to an array with a count for the UI.
        foreach ($data['items'] as $item) {
            $this->assertIsArray($item['validation_errors']);
            $this->assertGreaterThan(0, $item['error_count']);
            $this->assertFalse($item['is_active']);
            $this->assertFalse($item['ai_audit']);
            $this->assertFalse($item['manual_audit']);
            $this->assertSame('locked', $item['status']);
        }
    }

    public function test_pending_and_all_states(): void
    {
        $pending = $this->payload($this->handle('GET', '/bookpress/api/audit/products', [], ['state' => 'pending']))['data'];
        $this->assertSame(3, $pending['total'], 'locked + manual-pending rows are awaiting audit');

        $all = $this->payload($this->handle('GET', '/bookpress/api/audit/products', [], ['state' => 'all']))['data'];
        $this->assertSame(3, $all['total']);

        // Audited (ai_audit=true) rows never show up.
        $names = array_column($all['items'], 'name');
        $this->assertNotContains('Sách đã audit', $names);

        // Invalid state falls back to locked.
        $fallback = $this->payload($this->handle('GET', '/bookpress/api/audit/products', [], ['state' => 'weird']))['data'];
        $this->assertSame('locked', $fallback['state']);
        $this->assertSame(2, $fallback['total']);
    }

    public function test_other_owner_sees_only_their_products(): void
    {
        $this->loginAs('user-other');
        $data = $this->payload($this->handle('GET', '/bookpress/api/audit/products', [], ['state' => 'locked']))['data'];

        $this->assertSame(1, $data['total']);
        $this->assertSame('Sách của owner khác', $data['items'][0]['name']);
    }

    public function test_unlock_revalidates_and_unlocks(): void
    {
        $response = $this->handle(
            'POST',
            '/bookpress/api/audit/products/' . $this->ids['p-lock-ok'] . '/unlock',
        );
        $this->assertSame(200, $response->getStatusCode());
        $product = $this->payload($response)['data']['product'];

        $this->assertTrue($product['manual_audit'], 'manual takeover');
        $this->assertTrue($product['is_active']);
        $this->assertSame('active', $product['status']);
        $this->assertNull($product['validation_errors'], 'errors cleared on unlock');

        $dbRow = $this->dbRow('p-lock-ok');
        $this->assertSame(1, (int) $dbRow['manual_audit']);
        $this->assertSame('active', $dbRow['status']);
        $this->assertNull($dbRow['validation_errors']);

        // Unlocked rows leave the locked queue.
        $locked = $this->payload($this->handle('GET', '/bookpress/api/audit/products', [], ['state' => 'locked']))['data'];
        $this->assertSame(1, $locked['total']);
    }

    public function test_unlock_of_still_invalid_row_requires_force(): void
    {
        $uri = '/bookpress/api/audit/products/' . $this->ids['p-lock-bad'] . '/unlock';

        $blocked = $this->handle('POST', $uri);
        $this->assertSame(409, $blocked->getStatusCode());
        $body = $this->payload($blocked);
        $this->assertArrayHasKey('price', $body['validation_errors'], 're-validation reports what is still wrong');
        $this->assertSame(0, (int) $this->dbRow('p-lock-bad')['manual_audit'], 'nothing changed on 409');

        $forced = $this->handle('POST', $uri, ['force' => true]);
        $this->assertSame(200, $forced->getStatusCode());
        $product = $this->payload($forced)['data']['product'];
        $this->assertTrue($product['manual_audit']);
        $this->assertNull($product['validation_errors'], 'force = human override clears the errors');
        $this->assertSame('active', $product['status']);
    }

    public function test_unlock_can_keep_the_product_inactive(): void
    {
        $response = $this->handle(
            'POST',
            '/bookpress/api/audit/products/' . $this->ids['p-lock-ok'] . '/unlock',
            ['activate' => false],
        );
        $this->assertSame(200, $response->getStatusCode());
        $product = $this->payload($response)['data']['product'];

        $this->assertTrue($product['manual_audit'], 'audited even though not activated');
        $this->assertFalse($product['is_active']);
        $this->assertSame('inactive', $product['status']);
    }

    public function test_unlock_foreign_or_unknown_product_gets_404(): void
    {
        $foreign = $this->handle(
            'POST',
            '/bookpress/api/audit/products/' . $this->ids['p-other'] . '/unlock',
        );
        $this->assertSame(404, $foreign->getStatusCode());

        $unknown = $this->handle('POST', '/bookpress/api/audit/products/999999/unlock');
        $this->assertSame(404, $unknown->getStatusCode());
    }

    public function test_method_and_path_guards(): void
    {
        $this->assertSame(405, $this->handle('POST', '/bookpress/api/audit/products')->getStatusCode());
        $this->assertSame(405, $this->handle('GET', '/bookpress/api/audit/products/1/unlock')->getStatusCode());
        $this->assertSame(404, $this->handle('GET', '/bookpress/api/audit/nope')->getStatusCode());
    }

    private function handle(string $method, string $uri, array $post = [], array $query = []): Response
    {
        return $this->controller->handle(new Request($method, $uri, [], $query, $post));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Response $response): array
    {
        return json_decode($response->getContent(), true) ?: [];
    }

    /**
     * @return array<string, mixed>
     */
    private function dbRow(string $externalId): array
    {
        $row = $this->db->select('*')
            ->from(self::PREFIX . 'products')
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        return is_array($row) ? $row : [];
    }

    private function loginAs(string $userId): void
    {
        $this->auth->token = new class($userId) implements TokenInterface {
            public function __construct(private string $userId) {}
            public function getID(): string { return 'tok-' . $this->userId; }
            public function getPayload(): array { return ['user_id' => $this->userId, 'role' => 'user']; }
            public function getExpiresAt(): ?\DateTimeInterface { return null; }
        };
    }

    /**
     * Unified products table incl. the audit columns (bow_products layout).
     */
    private function createProductsTable(): void
    {
        $this->db->query('CREATE TABLE pw_products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            business_id TEXT,
            external_id TEXT,
            master_id INTEGER,
            store_id TEXT,
            subsite_id TEXT,
            source TEXT DEFAULT \'manual\',
            external_ref TEXT,
            name TEXT,
            slug TEXT,
            sku TEXT,
            description TEXT,
            description_short TEXT,
            price INTEGER DEFAULT 0,
            sale_price INTEGER,
            cost_price INTEGER,
            currency TEXT DEFAULT \'VND\',
            stock INTEGER DEFAULT 0,
            stock_on_hand INTEGER DEFAULT 0,
            stock_reserved INTEGER DEFAULT 0,
            stock_available INTEGER DEFAULT 0,
            image TEXT,
            images TEXT,
            brand_id INTEGER,
            is_active INTEGER DEFAULT 1,
            status TEXT DEFAULT \'active\',
            ai_audit INTEGER DEFAULT 0,
            manual_audit INTEGER DEFAULT 0,
            validation_errors TEXT,
            payload TEXT,
            created_at INTEGER DEFAULT 0,
            updated_at INTEGER DEFAULT 0,
            UNIQUE (business_id, external_id)
        )');
    }

    private function seedStores(): void
    {
        $now = time();
        // Subsites (without owner_id - moved to bookpress_owners)
        foreach (
            [
                ['id' => 1, 'external_id' => 'ext-sub-1', 'slug' => 'store-42', 'subsite_id' => 'demo-bookpress', 'title' => 'Demo BookPress'],
                ['id' => 2, 'external_id' => 'ext-sub-2', 'slug' => 'store-other', 'subsite_id' => 'other-bookpress', 'title' => 'Other BookPress'],
            ] as $sub
        ) {
            $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
                'id' => $sub['id'],
                'external_id' => $sub['external_id'],
                'business_id' => 'biz-1',
                'store_id' => (string) $sub['id'], // 1:1 with owners.id
                'subsite_id' => $sub['subsite_id'],
                'slug' => $sub['slug'],
                'title' => $sub['title'],
                'description' => '',
                'theme' => 'amber',
                'layout' => 'default',
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ])->run();
        }

        // Owners (with owner_id)
        foreach (
            [
                ['id' => 1, 'external_id' => 'ext-owner-1', 'owner_id' => 'user-42', 'store_name' => 'Cửa hàng user-42', 'slug' => 'store-42'],
                ['id' => 2, 'external_id' => 'ext-owner-2', 'owner_id' => 'user-other', 'store_name' => 'Cửa hàng user-other', 'slug' => 'store-other'],
            ] as $owner
        ) {
            $this->db->insert(self::PREFIX . 'bookpress_owners')->values([
                'id' => $owner['id'],
                'business_id' => 'biz-1',
                'external_id' => $owner['external_id'],
                'subsite_id' => $owner['id'] === 1 ? 'demo-bookpress' : 'other-bookpress',
                'owner_id' => $owner['owner_id'],
                'store_name' => $owner['store_name'],
                'slug' => $owner['slug'],
                'theme' => 'amber',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ])->run();
        }
    }

    private function seedProducts(): void
    {
        $locked = [
            'is_active' => 0,
            'status' => 'locked',
            'ai_audit' => 0,
            'manual_audit' => 0,
            'validation_errors' => json_encode(['name' => ['Tên sản phẩm không được để trống.']]),
        ];

        $this->ids['p-lock-ok'] = $this->insertProduct(array_merge($locked, [
            'external_id' => 'p-lock-ok',
            'name' => 'Sách A (khóa)',
            'price' => 100000,
            'stock' => 5,
        ]));
        $this->ids['p-lock-bad'] = $this->insertProduct(array_merge($locked, [
            'external_id' => 'p-lock-bad',
            'name' => 'Sách B (khóa)',
            'price' => 0,
            'stock' => -1,
            'validation_errors' => json_encode([
                'price' => ['Giá bán lẻ phải lớn hơn 0.'],
                'stock' => ['Tồn kho không được là số âm.'],
            ]),
        ]));
        $this->ids['p-active'] = $this->insertProduct([
            'external_id' => 'p-active',
            'name' => 'Sách đã audit',
            'price' => 90000,
            'is_active' => 1,
            'status' => 'active',
            'ai_audit' => 1,
            'manual_audit' => 0,
        ]);
        $this->ids['p-pending'] = $this->insertProduct([
            'external_id' => 'p-pending',
            'name' => 'Sách tay tạo chờ audit',
            'price' => 80000,
            'is_active' => 1,
            'status' => 'active',
            'ai_audit' => 0,
            'manual_audit' => 0,
        ]);
        $this->ids['p-other'] = $this->insertProduct(array_merge($locked, [
            'external_id' => 'p-other',
            'store_id' => '2',
            'name' => 'Sách của owner khác',
            'price' => 70000,
        ]));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertProduct(array $overrides): int
    {
        $now = time();
        $row = array_merge([
            'business_id' => 'biz-1',
            'external_id' => 'p-x',
            'master_id' => null,
            'store_id' => '1',
            'subsite_id' => 'demo-bookpress',
            'source' => 'nhanh',
            'external_ref' => null,
            'name' => 'Sách',
            'slug' => 'sach',
            'sku' => 'SKU-X',
            'description' => null,
            'description_short' => null,
            'price' => 100000,
            'sale_price' => null,
            'cost_price' => null,
            'currency' => 'VND',
            'stock' => 5,
            'stock_on_hand' => 5,
            'stock_reserved' => 0,
            'stock_available' => 5,
            'image' => null,
            'images' => '[]',
            'brand_id' => null,
            'is_active' => 0,
            'status' => 'locked',
            'ai_audit' => 0,
            'manual_audit' => 0,
            'validation_errors' => null,
            'payload' => '{}',
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides);

        return (int) $this->db->insert(self::PREFIX . 'products')->values($row)->run();
    }
}
