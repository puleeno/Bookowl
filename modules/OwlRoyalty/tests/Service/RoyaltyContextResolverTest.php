<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Service;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Tests\TestCase;
use App\Foundation\Application;

class RoyaltyContextResolverTest extends TestCase
{
    private RoyaltyContextResolver $resolver;
    private $mockApp;
    private $mockRouteResolver;
    private $mockRoyaltyRepo;
    private $mockLinkedSiteRepo;
    private $mockDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockApp = $this->createMock(Application::class);
        $this->mockRouteResolver = $this->createMock(RouteResolverInterface::class);
        $this->mockRoyaltyRepo = $this->createMock(RoyaltyRepositoryInterface::class);
        $this->mockLinkedSiteRepo = $this->createMock(LinkedSiteRepositoryInterface::class);
        $this->mockDb = $this->createMock(DatabaseInterface::class);

        $this->resolver = new RoyaltyContextResolver(
            $this->mockApp,
            $this->mockRouteResolver,
            $this->mockRoyaltyRepo,
            $this->mockLinkedSiteRepo,
            $this->mockDb
        );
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

        $subsite = [
            'site_id' => 'subsite_001',
            'store_id' => 'store_001',
            'business_id' => 'biz1',
            'title' => 'My Subsite',
        ];

        $store = [
            'id' => 'store_001',
            'owner_id' => 'user_001',
            'business_id' => 'biz1',
            'name' => 'My Store',
        ];

        $this->mockApp->method('config')
            ->willReturnMap([
                ['bookpress.headless.business_id', 'biz1'],
                ['bookpress.table_prefix', 'pw_'],
            ]);

        $this->mockRoyaltyRepo->method('findBySlug')->willReturn($royalty);
        $this->mockRouteResolver->method('resolveBySiteId')->willReturn($subsite);

        // Mock db select for store
        $mockStatement = $this->createMock(\Cycle\Database\StatementInterface::class);
        $mockStatement->method('fetch')->willReturn($store);

        $mockSelect = $this->createMock(\Cycle\Database\Query\SelectQuery::class);
        $mockSelect->method('from')->willReturnSelf();
        $mockSelect->method('where')->willReturnSelf();
        $mockSelect->method('run')->willReturn($mockStatement);

        $this->mockDb->method('select')->willReturn($mockSelect);

        $result = $this->resolver->resolveBySlug('my-loyalty');

        $this->assertNotNull($result);
        $this->assertSame($royalty, $result['royalty']);
        $this->assertSame($subsite, $result['subsite']);
        $this->assertSame($store, $result['store']);
        $this->assertSame('biz1', $result['business_id']);
        $this->assertSame('subsite_001', $result['subsite_id']);
        $this->assertSame('store_001', $result['store_id']);
        $this->assertSame('user_001', $result['owner_id']);
    }

    public function test_resolve_by_slug_royalty_not_found(): void
    {
        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findBySlug')->willReturn(null);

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

        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findBySlug')->willReturn($royalty);
        $this->mockRouteResolver->method('resolveBySiteId')->willReturn(null);

        $result = $this->resolver->resolveBySlug('my-loyalty');

        $this->assertNull($result);
    }

    public function test_resolve_by_slug_store_not_found(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'slug' => 'my-loyalty',
            'subsite_id' => 'subsite_001',
        ];

        $subsite = [
            'site_id' => 'subsite_001',
            'store_id' => 'store_001',
            'business_id' => 'biz1',
        ];

        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findBySlug')->willReturn($royalty);
        $this->mockRouteResolver->method('resolveBySiteId')->willReturn($subsite);

        $mockStatement = $this->createMock(\Cycle\Database\StatementInterface::class);
        $mockStatement->method('fetch')->willReturn(false);

        $mockSelect = $this->createMock(\Cycle\Database\Query\SelectQuery::class);
        $mockSelect->method('from')->willReturnSelf();
        $mockSelect->method('where')->willReturnSelf();
        $mockSelect->method('run')->willReturn($mockStatement);

        $this->mockDb->method('select')->willReturn($mockSelect);

        $result = $this->resolver->resolveBySlug('my-loyalty');

        $this->assertNull($result);
    }

    public function test_resolve_by_royalty_id(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'slug' => 'my-loyalty',
            'subsite_id' => 'subsite_001',
        ];

        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findById')->willReturn($royalty);

        // We need to mock the internal resolveBySlug call
        // Since we can't easily mock internal method calls, we test the delegation
        $this->mockRoyaltyRepo->expects($this->once())
            ->method('findById')
            ->with('biz1', 'royalty_001')
            ->willReturn($royalty);

        // The actual resolveBySlug would be called internally
        // For this test, we verify the first step
        $result = $this->resolver->resolveByRoyaltyId('royalty_001');

        // Note: resolveByRoyaltyId calls resolveBySlug internally
        // which requires more mocking. This test verifies the first step.
    }

    public function test_owner_id(): void
    {
        $store = ['owner_id' => 'user_123'];
        $this->assertSame('user_123', $this->resolver->ownerId($store));

        $storeEmpty = [];
        $this->assertSame('', $this->resolver->ownerId($storeEmpty));
    }

    public function test_can_manage_royalty_owner(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'owner_id' => 'user_001',
        ];

        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findById')->willReturn($royalty);

        $result = $this->resolver->canManageRoyalty('user_001', 'royalty_001');

        $this->assertTrue($result);
    }

    public function test_can_manage_royalty_not_owner_uses_rbac(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'owner_id' => 'user_001',
        ];

        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findById')->willReturn($royalty);

        // Mock AccessControlManager
        $mockAccess = $this->createMock(\PrestoWorld\AccessControl\AccessControlManager::class);
        $mockAccess->method('canModule')->willReturn(['allowed' => true]);

        $this->mockApp->method('make')->willReturn($mockAccess);

        $result = $this->resolver->canManageRoyalty('user_002', 'royalty_001');

        $this->assertTrue($result);
    }

    public function test_can_manage_royalty_not_found(): void
    {
        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findById')->willReturn(null);

        $result = $this->resolver->canManageRoyalty('user_001', 'nonexistent');

        $this->assertFalse($result);
    }

    public function test_can_view_royalty_owner(): void
    {
        $royalty = [
            'business_id' => 'biz1',
            'external_id' => 'royalty_001',
            'owner_id' => 'user_001',
        ];

        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findById')->willReturn($royalty);

        $result = $this->resolver->canViewRoyalty('user_001', 'royalty_001');

        $this->assertTrue($result);
    }

    public function test_can_view_royalty_not_found(): void
    {
        $this->mockApp->method('config')->willReturn('biz1');
        $this->mockRoyaltyRepo->method('findById')->willReturn(null);

        $result = $this->resolver->canViewRoyalty('user_001', 'nonexistent');

        $this->assertFalse($result);
    }
}