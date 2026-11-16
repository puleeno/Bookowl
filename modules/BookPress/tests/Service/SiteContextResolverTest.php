<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;

/**
 * SiteContextResolver — resolves a sub-site + its owning account and exposes
 * owner_id for authorization.
 *
 * subsites và owners tách bảng (010_split_bookpress_owners) với khoá1:1
 * subsites.store_id → owners.id, nên test dựng cả hai bảng và seed đúng khoá đó.
 */
class SiteContextResolverTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private SiteContextResolver $resolver;

    private RouteResolverInterface $routeResolver;

    protected function setUp(): void
    {
        parent::setUp();

        $config = new DatabaseConfig([
            'default' => 'default',
            'connections' => ['sqlite' => new SQLiteDriverConfig()],
            'databases' => ['default' => ['connection' => 'sqlite']],
        ]);
        $this->db = (new DatabaseManager($config))->database('default');

        $root = dirname(__DIR__, 4);
        // Tạo bow_bookpress_subsites (kèm store_id), rồi tách owners ra bảng riêng.
        foreach (['002_bookpress_subsites', '010_split_bookpress_owners'] as $name) {
            $file = $root . '/modules/BookPress/Migrations/' . $name . '.php';
            if (is_file($file)) {
                (require $file)->up($this->db, self::PREFIX);
            }
        }

        $this->routeResolver = $this->createMock(RouteResolverInterface::class);

        $this->resolver = new SiteContextResolver(
            new class(base_path()) extends \Witals\Framework\Application {
                public function __construct(string $basePath)
                {
                    parent::__construct($basePath);
                }

                public function config(string $key, mixed $default = null): mixed
                {
                    return $default;
                }
            },
            $this->routeResolver,
            $this->db,
        );

        $this->seedSubsiteAndOwner();
    }

    public function test_resolve_returns_context_with_owner_id(): void
    {
        $this->routeResolver->method('resolveBySiteId')->willReturn([
            'subsite_id' => 'demo-bookpress',
            'store_id' => 1,
            'business_id' => 'biz-1',
        ]);

        $context = $this->resolver->resolve('demo-bookpress');
        $this->assertNotNull($context);
        $this->assertSame('demo-bookpress', $context['subsite']['subsite_id']);
        $this->assertSame('1', $context['store_id']);
        $this->assertSame('biz-1', $context['business_id']);
        $this->assertSame('user-42', $context['owner_id']);
        // Khoá1:1: owners.id chính là subsites.store_id.
        $this->assertSame('1', (string) $context['store']['id']);
    }

    public function test_resolve_returns_null_for_unknown_site(): void
    {
        $this->routeResolver->method('resolveBySiteId')->willReturn(null);

        $this->assertNull($this->resolver->resolve('no-such-site'));
    }

    public function test_resolve_returns_null_when_owner_missing(): void
    {
        $this->routeResolver->method('resolveBySiteId')->willReturn([
            'subsite_id' => 'demo-bookpress',
            'store_id' => 'no-such-store',
            'business_id' => 'biz-1',
        ]);

        $this->assertNull($this->resolver->resolve('demo-bookpress'));
    }

    public function test_resolve_returns_null_when_subsite_has_no_store_id(): void
    {
        $this->routeResolver->method('resolveBySiteId')->willReturn([
            'subsite_id' => 'demo-bookpress',
            'store_id' => '',
            'business_id' => 'biz-1',
        ]);

        $this->assertNull($this->resolver->resolve('demo-bookpress'));
    }

    /**
     * Seed subsite + owner theo khoá1:1: subsites.store_id === owners.id === 1.
     */
    private function seedSubsiteAndOwner(): void
    {
        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'id' => 1,
            'external_id' => 'ext-sub-1',
            'business_id' => 'biz-1',
            'store_id' => '1',
            'subsite_id' => 'demo-bookpress',
            'slug' => 'demo-bookpress',
            'title' => 'Demo BookPress',
            'theme' => 'amber',
            'layout' => 'default',
            'is_active' => true,
            'created_at' => time(),
            'updated_at' => time(),
        ])->run();

        $this->db->insert(self::PREFIX . 'bookpress_owners')->values([
            'id' => 1,
            'external_id' => 'ext-store-1',
            'business_id' => 'biz-1',
            'subsite_id' => 'demo-bookpress',
            'owner_id' => 'user-42',
            'store_name' => 'Cửa hàng sách demo',
            'slug' => 'demo-store',
            'theme' => 'amber',
            'status' => 'active',
            'created_at' => time(),
            'updated_at' => time(),
        ])->run();
    }
}
