<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteCartController;
use PrestoWorld\Modules\BookPress\Storage\BookPress\ProductRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\RouteResolverRepository;
use PrestoWorld\Modules\Ecommerce\Domain\Order\Storage\CartRepository;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;

final class SiteCartControllerTest extends TestCase
{
    private const PREFIX = 'pw_';

    private Application $app;
    private DatabaseInterface $db;
    private SiteCartController $controller;
    private ProductRepository $products;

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
        require_once $root . '/modules/Ecommerce/Domain/Order/Contracts/OrderContracts.php';
        foreach (['002_bookpress_subsites', '003_bookpress_store_domains', '010_split_bookpress_owners'] as $name) {
            (require $root . '/modules/BookPress/Migrations/' . $name . '.php')->up($this->db, self::PREFIX);
        }
        (require $root . '/modules/BookPress/Migrations/006_bookpress_catalog.php')->up($this->db, self::PREFIX);
        (require $root . '/modules/BookPress/Migrations/008_unified_products_bow_products.php')->up($this->db, self::PREFIX);
        (require $root . '/database/migrations/2026_11_07_000002_bow_products_audit_flags.php')->up($this->db, self::PREFIX);
        (require $root . '/modules/Ecommerce/migrations/001_ecommerce_tables.php')->up($this->db, self::PREFIX);
        (require $root . '/modules/Ecommerce/Domain/Order/Migrations/001_order_tables.php')->up($this->db, self::PREFIX);
        (require $root . '/modules/Ecommerce/Domain/Order/Migrations/002_add_subsite_id_to_carts.php')->up($this->db, self::PREFIX);
        (require $root . '/database/migrations/2026_12_12_000001_bow_products_soft_delete.php')->up($this->db, self::PREFIX);

        $now = time();
        $this->db->insert(self::PREFIX . 'bookpress_owners')->values([
            'id'          => 1,
            'business_id' => 'demo-business',
            'external_id' => 'store_1',
            'subsite_id'  => 'cheephub',
            'owner_id'    => 'owner_1',
            'store_name'  => 'CheepHub',
            'slug'        => 'cheephub',
            'theme'       => 'timeless',
            'status'      => 'active',
            'created_at'  => $now,
            'updated_at'  => $now,
        ])->run();

        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'business_id' => 'demo-business',
            'external_id' => 'sub_1',
            'store_id'    => '1',
            'subsite_id'  => 'cheephub',
            'slug'        => 'cheephub',
            'title'       => 'CheepHub',
            'theme'       => 'timeless',
            'is_active'   => true,
            'created_at'  => $now,
            'updated_at'  => $now,
        ])->run();

        $this->products = new ProductRepository($this->db, self::PREFIX);
        $this->products->save('218756', [
            'external_id'     => '40111',
            'name'            => '36 truyện ngắn Hà Nội - Quốc Văn 2010 (Truyện Ngắn) BGB',
            'slug'            => '36-truyen-ngan-ha-noi-quoc-van-2010-truyen-ngan-bgb',
            'sku'             => 'TNBGB20826-60',
            'price'           => 75000,
            'stock'           => 1,
            'stock_on_hand'   => 0,
            'stock_available' => 0,
            'subsite_id'      => 'cheephub',
            'is_active'       => true,
            'payload'         => ['images' => ['avatar' => 'https://pos.nvncdn.com/cover.jpg']],
        ]);

        $this->app = new class($root) extends Application {
            public function config(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'bookpress.route_prefix' => '/bookpress',
                    'bookpress.table_prefix' => 'pw_',
                    'bookpress.headless.business_id' => 'demo-business',
                    default => $default,
                };
            }
        };
        $this->app->instance(DatabaseInterface::class, $this->db);
        $this->app->instance(ProductRepositoryInterface::class, $this->products);

        $resolver = new RouteResolverRepository($this->db, self::PREFIX);
        $cart     = new CartRepository($this->db, self::PREFIX);

        $this->controller = new SiteCartController($this->app, $resolver, $cart);
    }

    public function test_add_update_remove_and_checkout_bookpress_cart(): void
    {
        // 1. Add buy item as guest (issues bp_cart_id cookie)
        $addReq = new Request(
            method: 'POST',
            uri: '/bookpress/api/cheephub/cart/items',
            headers: ['Content-Type' => 'application/json'],
            body: json_encode(['product_id' => '40111', 'quantity' => 2, 'type' => 'buy']),
        );

        $addRes = $this->controller->handle($addReq, 'cheephub');
        $this->assertSame(200, $addRes->getStatusCode(), $addRes->getContent());

        $setCookie = $addRes->getHeader('Set-Cookie');
        $this->assertNotNull($setCookie);
        $this->assertStringContainsString('bp_cart_id=', $setCookie);
        preg_match('/bp_cart_id=([a-f0-9]{32})/', $setCookie, $m);
        $cartCookie = $m[1] ?? '';
        $this->assertNotSame('', $cartCookie);

        $addBody = json_decode($addRes->getContent(), true);
        $this->assertTrue($addBody['success']);
        $this->assertSame(2, $addBody['data']['item_count']);
        $this->assertSame(150000, $addBody['data']['total']);
        $this->assertSame('https://pos.nvncdn.com/cover.jpg', $addBody['data']['cart']['items'][0]['image']);

        // 2. Update quantity via PATCH
        $patchReq = new Request(
            method: 'PATCH',
            uri: '/bookpress/api/cheephub/cart/items/40111_buy',
            headers: ['Content-Type' => 'application/json'],
            cookies: ['bp_cart_id' => $cartCookie],
            body: json_encode(['quantity' => 1]),
        );
        $patchRes = $this->controller->handle($patchReq, 'cheephub');
        $this->assertSame(200, $patchRes->getStatusCode());
        $patchBody = json_decode($patchRes->getContent(), true);
        $this->assertSame(1, $patchBody['data']['item_count']);
        $this->assertSame(75000, $patchBody['data']['total']);

        // 3. Checkout creates order scoped to cheephub and clears cart
        $ckReq = new Request(
            method: 'POST',
            uri: '/bookpress/api/cheephub/checkout',
            headers: ['Content-Type' => 'application/json'],
            cookies: ['bp_cart_id' => $cartCookie],
            body: json_encode([
                'name'    => 'Nguyen Van A',
                'phone'   => '0901234567',
                'address' => '123 Le Loi, Q1, HCM',
                'note'    => 'Giao gio hanh chinh',
            ]),
        );
        $ckRes = $this->controller->handle($ckReq, 'cheephub');
        $this->assertSame(201, $ckRes->getStatusCode());
        $ckBody = json_decode($ckRes->getContent(), true);
        $this->assertTrue($ckBody['success']);
        $this->assertSame(75000, $ckBody['data']['order']['total']);
        $orderCode = $ckBody['data']['order']['code'];

        $orderRow = $this->db->select('*')->from(self::PREFIX . 'orders')->where('code', $orderCode)->run()->fetch();
        $this->assertIsArray($orderRow);
        $this->assertSame('cheephub', $orderRow['subsite_id']);
        $this->assertSame('bookpress', $orderRow['source']);
        $this->assertSame('Nguyen Van A', $orderRow['customer_name']);

        // 4. Cart is now empty
        $getReq = new Request(
            method: 'GET',
            uri: '/bookpress/api/cheephub/cart',
            cookies: ['bp_cart_id' => $cartCookie],
        );
        $getRes = $this->controller->handle($getReq, 'cheephub');
        $getBody = json_decode($getRes->getContent(), true);
        $this->assertSame(0, $getBody['data']['item_count']);
    }

    public function test_carts_are_isolated_between_subsites_same_business(): void
    {
        // A second BookPress subsite sharing the same business_id.
        $now = time();
        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'business_id' => 'demo-business',
            'external_id' => 'sub_2',
            'store_id'    => '2',
            'subsite_id'  => 'khac-hang',
            'slug'        => 'khac-hang',
            'title'       => 'Khac Hang',
            'theme'       => 'timeless',
            'is_active'   => true,
            'created_at'  => $now,
            'updated_at'  => $now,
        ])->run();

        // Add a buy item to cheephub cart as guest.
        $addReq = new Request(
            method: 'POST',
            uri: '/bookpress/api/cheephub/cart/items',
            headers: ['Content-Type' => 'application/json'],
            body: json_encode(['product_id' => '40111', 'quantity' => 1, 'type' => 'buy']),
        );
        $addRes = $this->controller->handle($addReq, 'cheephub');
        $this->assertSame(200, $addRes->getStatusCode(), $addRes->getContent());
        preg_match('/bp_cart_id=([a-f0-9]{32})/', $addRes->getHeader('Set-Cookie'), $m);
        $cartCookie = $m[1] ?? '';
        $this->assertNotSame('', $cartCookie);

        $cheephubCart = json_decode($this->controller->handle(
            new Request(method: 'GET', uri: '/bookpress/api/cheephub/cart', cookies: ['bp_cart_id' => $cartCookie]),
            'cheephub'
        )->getContent(), true);
        $this->assertSame(1, $cheephubCart['data']['item_count']);

        // The other subsite (same business) must see an empty cart.
        $khacCart = json_decode($this->controller->handle(
            new Request(method: 'GET', uri: '/bookpress/api/khac-hang/cart', cookies: ['bp_cart_id' => $cartCookie]),
            'khac-hang'
        )->getContent(), true);
        $this->assertSame(0, $khacCart['data']['item_count']);

        // Adding to khac-hang does not affect cheephub.
        $this->controller->handle(
            new Request(
                method: 'POST',
                uri: '/bookpress/api/khac-hang/cart/items',
                headers: ['Content-Type' => 'application/json'],
                cookies: ['bp_cart_id' => $cartCookie],
                body: json_encode(['product_id' => '40111', 'quantity' => 3, 'type' => 'buy']),
            ),
            'khac-hang'
        );

        $cheephubCartAgain = json_decode($this->controller->handle(
            new Request(method: 'GET', uri: '/bookpress/api/cheephub/cart', cookies: ['bp_cart_id' => $cartCookie]),
            'cheephub'
        )->getContent(), true);
        $this->assertSame(1, $cheephubCartAgain['data']['item_count']);
    }
}
