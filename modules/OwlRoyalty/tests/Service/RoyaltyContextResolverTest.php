<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Service;

use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\DatabaseManager;
use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use Witals\Framework\Application;

class RoyaltyContextResolverTest extends TestCase
{
    private const PREFIX = 'pw_';

    private DatabaseInterface $db;

    private RoyaltyContextResolver $resolver;

    private RouteResolverInterface $routeResolver;

    private RoyaltyRepositoryInterface $royaltyRepo;

    private LinkedSiteRepositoryInterface $linkedSiteRepo;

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
        // 002: bookpress_subsites, 010: bookpress_owners
        foreach (['002_bookpress_subsites', '010_split_bookpress_owners'] as $name) {
            $migration = require $root . '/modules/BookPress/Migrations/' . $name . '.php';
            $migration->up($this->db, self::PREFIX);
        }

        $this->routeResolver = $this->createMock(RouteResolverInterface::class);
        $this->royaltyRepo = $this->createMock(RoyaltyRepositoryInterface::class);
        $this->linkedSiteRepo = $this->createMock(LinkedSiteRepositoryInterface::class);

        $prefix = self::PREFIX;
        $this->resolver = new RoyaltyContextResolver(
            new class($prefix, base_path()) extends Application {
                public function __construct(private string $prefix, string $basePath)
                {
                    parent::__construct($basePath);
                }

                public function config(string $key, mixed $default = null): mixed
                {
                    if ($key === 'bookpress.table_prefix') {
                        return $this->prefix;
                    }
                    if ($key === 'bookpress.headless.business_id') {
                        return 'biz1';
                    }
                    return $default;
                }
            },
            $this->routeResolver,
            $this->royaltyRepo,
            $this->linkedSiteRepo,
            $this->db,
        );

        $this->seedData();
    }

    public function test_resolve_by_slug_success(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'slug' => 'my-loyalty',
            'subsite_id' => 'subsite_001',
            'owner_id' => 'user_001',
        ];

        // routeResolver returns store_id as integer 1 (matching database)
        $subsite = [
            'id' => 'subsite_001',
            'site_id' => 'subsite_001',
            'store_id' => 1,
            'business_id' => 'biz1',
            'title' => 'My Subsite',
        ];

        $this->royaltyRepo->method('findBySlug')->willReturn($royalty);
        $this->routeResolver->method('resolveBySiteId')->willReturn($subsite);

        $result = $this->resolver->resolveBySlug('my-loyalty');

        $this->assertNotNull($result);
        $this->assertSame($royalty, $result['royalty']);
        $this->assertSame($subsite, $result['subsite']);
        $this->assertSame('biz1', $result['business_id']);
        $this->assertSame('subsite_001', $result['subsite_id']);
        $this->assertSame('1', $result['store_id']); // store_id is now integer 1
        $this->assertSame('user_001', $result['owner_id']);
        $this->assertArrayHasKey('store', $result);
        $this->assertSame('user_001', $result['store']['owner_id']);
    }

    public function test_resolve_by_slug_royalty_not_found(): void
    {
        $this->royaltyRepo->method('findBySlug')->willReturn(null);

        $result = $this->resolver->resolveBySlug('nonexistent');

        $this->assertNull($result);
    }

    public function test_resolve_by_slug_subsite_not_found(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'slug' => 'my-loyalty',
            'subsite_id' => 'subsite_001',
        ];

        $this->royaltyRepo->method('findBySlug')->willReturn($royalty);
        $this->routeResolver->method('resolveBySiteId')->willReturn(null);

        $result = $this->resolver->resolveBySlug('my-loyalty');

        $this->assertNull($result);
    }

    public function test_resolve_by_slug_subsite_missing_owner(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'slug' => 'my-loyalty',
            'subsite_id' => 'subsite_999',
        ];

        $subsite = [
            'id' => 'subsite_999',
            'site_id' => 'subsite_999',
            'store_id' => 999,
            'business_id' => 'biz1',
            'title' => 'No Owner Subsite',
        ];

        $this->royaltyRepo->method('findBySlug')->willReturn($royalty);
        $this->routeResolver->method('resolveBySiteId')->willReturn($subsite);

        $result = $this->resolver->resolveBySlug('my-loyalty');

        $this->assertNull($result); // Returns null when owner row not found
    }

    public function test_resolve_by_royalty_id(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'slug' => 'my-loyalty',
            'subsite_id' => 'subsite_001',
        ];

        $this->royaltyRepo->method('findById')->willReturn($royalty);
        $this->royaltyRepo->method('findBySlug')->willReturn($royalty);
        $this->routeResolver->method('resolveBySiteId')->willReturn([
            'id' => 'subsite_001',
            'site_id' => 'subsite_001',
            'store_id' => 1,
            'business_id' => 'biz1',
            'title' => 'My Subsite',
        ]);

        $result = $this->resolver->resolveByRoyaltyId('royalty_001');

        $this->assertNotNull($result);
        $this->assertSame($royalty, $result['royalty']);
    }

    public function test_owner_id_helper(): void
    {
        $this->assertSame('user_001', $this->resolver->ownerId(['owner_id' => 'user_001']));
        $this->assertSame('', $this->resolver->ownerId([]));
    }

    private function seedData(): void
    {
        $now = time();
        // Subsite - using integer ID like SiteContextResolverTest
        $this->db->insert(self::PREFIX . 'bookpress_subsites')->values([
            'id' => 1,
            'external_id' => 'ext-sub-1',
            'business_id' => 'biz1',
            'store_id' => '1',
            'subsite_id' => 'subsite_001',
            'slug' => 'subsite_001',
            'title' => 'My Subsite',
            'theme' => 'amber',
            'layout' => 'default',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        // Owner row (id = subsite id for 1:1 relationship)
        $this->db->insert(self::PREFIX . 'bookpress_owners')->values([
            'id' => 1,
            'external_id' => 'ext-owner-1',
            'business_id' => 'biz1',
            'subsite_id' => 'subsite_001',
            'owner_id' => 'user_001',
            'store_name' => 'My Store',
            'slug' => 'my-store',
            'theme' => 'amber',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();
    }
}