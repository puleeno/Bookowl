<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Controllers\Http;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Controllers\Http\SiteSettingsController;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookPress\Storage\BookPress\DomainRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\RouteResolverRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\StoreRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\SubsiteRepository;
use PrestoWorld\Modules\BookPress\Storage\BookPress\VoucherRepository;
use Witals\Framework\Application;
use Witals\Framework\Container\Container;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Dashboard "Tên miền riêng" (custom domain) settings API.
 *
 * PUT /bookpress/api/{siteId}/site {custom_domain, ssl_active} must persist
 * bow_bookpress_subsites.custom_domain, mirror bookpress_store_domains,
 * and reject invalid or already-owned domains. GET must echo the clean
 * storefront URL (https://sachcugiare.vn) used by the settings screen.
 */
final class SiteSettingsDomainTest extends TestCase
{
    private const PREFIX = 'pw_';

    private Application $app;

    private DatabaseInterface $db;

    private object $auth;

    private SiteSettingsController $controller;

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

        foreach (['002_bookpress_subsites', '003_bookpress_store_domains', '004_bookpress_vouchers', '010_split_bookpress_owners'] as $name) {
            (require $root . '/modules/BookPress/Migrations/' . $name . '.php')->up($this->db, self::PREFIX);
        }

        $this->seed();

        $this->app = new class($root) extends Application {
            public function __construct(string $basePath)
            {
                parent::__construct($basePath);
            }

            public function config(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'bookpress.route_prefix' => '/bookpress',
                    'bookpress.table_prefix' => 'pw_',
                    'bookpress.headless.business_id' => 'biz-1',
                    default => $default,
                };
            }
        };
        Container::setInstance($this->app);
        $this->app->instance(DatabaseInterface::class, $this->db);

        $resolver = new RouteResolverRepository($this->db, self::PREFIX);
        $this->app->instance(RouteResolverInterface::class, $resolver);

        $this->controller = new SiteSettingsController(
            new SiteContextResolver($this->app, $resolver, $this->db),
            new StoreRepository($this->db, self::PREFIX),
            new SubsiteRepository($this->db, self::PREFIX),
            new VoucherRepository($this->db, self::PREFIX),
            new DomainRepository($this->db, self::PREFIX),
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

    private function seed(): void
    {
        $now = time();

        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'id' => 1,
            'external_id' => 'ext-sub-1',
            'business_id' => 'biz-1',
            'store_id' => '1',
            'subsite_id' => 'cheephub',
            'slug' => 'cheephub',
            'title' => 'CheepHub',
            'theme' => 'amber',
            'layout' => 'default',
            'custom_domain' => null,
            'ssl_status' => 'none',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        $this->db->insert(self::PREFIX . 'bookpress_owners')->values([
            'id' => 1,
            'business_id' => 'biz-1',
            'external_id' => 'ext-owner-1',
            'subsite_id' => 'cheephub',
            'owner_id' => 'user-42',
            'store_name' => 'CheepHub',
            'slug' => 'cheephub',
            'theme' => 'amber',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        // Second sub-site already owning a domain (conflict fixture).
        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'id' => 2,
            'external_id' => 'ext-sub-2',
            'business_id' => 'biz-1',
            'store_id' => '2',
            'subsite_id' => 'other',
            'slug' => 'other',
            'title' => 'Other',
            'theme' => 'amber',
            'layout' => 'default',
            'custom_domain' => 'taken.vn',
            'ssl_status' => 'active',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        $this->db->insert(self::PREFIX . 'bookpress_owners')->values([
            'id' => 2,
            'business_id' => 'biz-1',
            'external_id' => 'ext-owner-2',
            'subsite_id' => 'other',
            'owner_id' => 'user-99',
            'store_name' => 'Other',
            'slug' => 'other',
            'theme' => 'amber',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();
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

    private function handle(string $method, string $uri, array $body = []): Response
    {
        return $this->controller->handle(new Request(
            method: $method,
            uri: $uri,
            headers: ['Content-Type' => 'application/json'],
            body: $body !== [] ? json_encode($body) : '',
        ), 'cheephub');
    }

    private function payload(Response $response): array
    {
        return json_decode($response->getContent(), true) ?: [];
    }

    public function test_put_site_saves_custom_domain_and_mirrors_store_domain(): void
    {
        $res = $this->handle('PUT', '/bookpress/api/cheephub/site', [
            'store_name' => 'Sách Cũ Giá Rẻ',
            'theme' => 'emerald',
            'custom_domain' => 'https://SachCuGiaRe.vn/',
            'ssl_active' => true,
        ]);

        $this->assertSame(200, $res->getStatusCode(), $res->getContent());

        $site = $this->payload($res)['data']['site'] ?? [];
        $this->assertSame('sachcugiare.vn', $site['custom_domain'] ?? null);
        $this->assertSame('https://sachcugiare.vn', $site['storefront_url'] ?? null);
        $this->assertTrue($site['domain']['ssl_active'] ?? false);

        $subsiteRepo = new SubsiteRepository($this->db, self::PREFIX);
        $saved = $subsiteRepo->findBySiteId('biz-1', 'cheephub');
        $this->assertSame('sachcugiare.vn', $saved['custom_domain'] ?? null);
        $this->assertSame('active', $saved['ssl_status'] ?? null);

        $domainRepo = new DomainRepository($this->db, self::PREFIX);
        $row = $domainRepo->findByDomain('biz-1', 'sachcugiare.vn');
        $this->assertNotNull($row);
        $this->assertSame('active', $row['status'] ?? null);
        $this->assertSame('ext-sub-1', $row['subsite_id'] ?? null);
    }

    public function test_put_site_rejects_invalid_domain(): void
    {
        $res = $this->handle('PUT', '/bookpress/api/cheephub/site', [
            'custom_domain' => 'not a domain',
            'ssl_active' => true,
        ]);

        $this->assertSame(400, $res->getStatusCode(), $res->getContent());
    }

    public function test_put_site_rejects_domain_owned_by_other_site(): void
    {
        $res = $this->handle('PUT', '/bookpress/api/cheephub/site', [
            'custom_domain' => 'taken.vn',
            'ssl_active' => true,
        ]);

        $this->assertSame(400, $res->getStatusCode(), $res->getContent());
        $this->assertStringContainsString('đã được cửa hàng khác', $this->payload($res)['error'] ?? '');
    }

    public function test_delete_domain_clears_subsite_and_store_domain(): void
    {
        $this->handle('PUT', '/bookpress/api/cheephub/site', [
            'custom_domain' => 'sachcugiare.vn',
            'ssl_active' => true,
        ]);

        $res = $this->handle('DELETE', '/bookpress/api/cheephub/domain');
        $this->assertSame(200, $res->getStatusCode(), $res->getContent());

        $data = $this->payload($res)['data'] ?? [];
        $this->assertArrayHasKey('custom_domain', $data);
        $this->assertNull($data['custom_domain']);

        $domainRepo = new DomainRepository($this->db, self::PREFIX);
        $this->assertNull($domainRepo->findByDomain('biz-1', 'sachcugiare.vn'));
        $this->assertSame([], $domainRepo->findBySubsiteId('biz-1', 'ext-sub-1'));
    }

    public function test_get_site_exposes_custom_domain_for_dashboard(): void
    {
        $this->handle('PUT', '/bookpress/api/cheephub/domain', [
            'custom_domain' => 'sachcugiare.vn',
            'ssl_active' => false,
        ]);

        $res = $this->handle('GET', '/bookpress/api/cheephub/site');
        $this->assertSame(200, $res->getStatusCode(), $res->getContent());

        $site = $this->payload($res)['data']['site'] ?? [];
        $this->assertSame('sachcugiare.vn', $site['custom_domain'] ?? null);
        $this->assertSame('https://sachcugiare.vn', $site['storefront_url'] ?? null);
        $this->assertFalse($site['domain']['ssl_active'] ?? true);
    }
}
