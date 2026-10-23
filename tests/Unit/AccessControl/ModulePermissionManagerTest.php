<?php

declare(strict_types=1);

namespace Tests\Unit\AccessControl;

use PHPUnit\Framework\TestCase;
use PrestoWorld\AccessControl\AccessControlManager;
use PrestoWorld\AccessControl\Contracts\AccessControlRepositoryInterface;
use PrestoWorld\AccessControl\ModulePermissionManager;
use PrestoWorld\AccessControl\Rbac\RbacStrategy;
use Witals\Framework\Application;

class TestApplication extends Application
{
    public function __construct()
    {
        parent::__construct(__DIR__ . '/../../../');
    }
}

class ModulePermissionManagerTest extends TestCase
{
    protected ModulePermissionManager $modulePerm;
    protected RbacStrategy $rbac;
    protected MemoryAccessControlRepository $repo;

    protected function setUp(): void
    {
        $this->repo = new MemoryAccessControlRepository();
        $this->rbac = new RbacStrategy();
        $this->rbac->setRepository($this->repo);
        $this->rbac->initialize();

        $app = new TestApplication();
        $access = new AccessControlManager($app);
        $access->registerModel('rbac', RbacStrategy::class);

        $this->modulePerm = new ModulePermissionManager($app, $access);

        // Force modulePerm to use our initialized rbac with repository
        $ref = new \ReflectionClass($this->modulePerm);
        $prop = $ref->getProperty('rbac');
        $prop->setAccessible(true);
        $prop->setValue($this->modulePerm, $this->rbac);
    }

    public function test_register_module_creates_resource_features_roles(): void
    {
        $this->modulePerm->registerModule('orders', 'Đơn Hàng', ['auto_roles' => true]);

        $this->assertTrue($this->modulePerm->isModuleRegistered('orders'));

        // Data resource
        $res = $this->rbac->getDataResource('orders.data');
        $this->assertNotNull($res);
        $this->assertSame('Đơn Hàng Dữ Liệu', $res['name']);

        // Data features
        $features = $this->rbac->listDataFeatures('orders.data');
        $this->assertCount(7, $features);
        $featureSlugs = array_map(fn($f) => $f['slug'], $features);
        $this->assertContains('orders:view', $featureSlugs);
        $this->assertContains('orders:edit', $featureSlugs);
        $this->assertContains('orders:manage', $featureSlugs);

        // Roles created via registerModule (calls access->createRole which uses its own strategy)
        // So check through rbac's registered module roles
        $moduleRoles = $this->rbac->getModuleRoles('orders');
        $this->assertContains('orders.admin', $moduleRoles);
        $this->assertContains('orders.editor', $moduleRoles);
        $this->assertContains('orders.viewer', $moduleRoles);

        // Module features registered
        $moduleFeatures = $this->rbac->getModuleFeatures('orders');
        $this->assertContains('orders:view', $moduleFeatures);
        $this->assertContains('orders:edit', $moduleFeatures);
    }

    public function test_can_module_checks_via_module_permission(): void
    {
        $this->modulePerm->registerModule('orders', 'Đơn Hàng', ['auto_roles' => true]);

        // Create subject and assign admin role directly in rbac (registerModule
        // creates roles via AccessControlManager's separate strategy instance)
        $this->rbac->createRole('orders.admin', 'Quản trị Đơn Hàng', ['*']);
        $this->rbac->assignRole('user-1', 'orders.admin');

        $result = $this->modulePerm->canModule('user-1', 'orders', 'edit');
        $this->assertTrue($result['allowed']);

        // Subject without role
        $result2 = $this->modulePerm->canModule('user-2', 'orders', 'edit');
        $this->assertFalse($result2['allowed']);
    }

    public function test_user_group_inherits_role_permissions(): void
    {
        $this->modulePerm->registerModule('products', 'Sản Phẩm', ['auto_roles' => true]);

        // Create viewer role in rbac (registerModule used AccessControlManager's strategy)
        $this->rbac->createRole('products.viewer', 'Xem Sản Phẩm', ['products:view']);
        $this->rbac->createRole('products.editor', 'Biên Tập Sản Phẩm', ['products:view', 'products:edit']);

        // Create group and assign viewer role
        $this->rbac->createUserGroup([
            'slug' => 'products.team',
            'name' => 'Products Team',
            'module' => 'products',
        ]);
        $this->rbac->grantGroupRole('products.team', 'products.viewer');

        // Assign subject to group
        $this->rbac->assignSubjectToGroup('user-3', 'products.team');

        // Subject inherits viewer permissions
        $result = $this->modulePerm->canModule('user-3', 'products', 'view');
        $this->assertTrue($result['allowed']);

        // Subject does NOT have edit (viewer only has view)
        $result2 = $this->modulePerm->canModule('user-3', 'products', 'edit');
        $this->assertFalse($result2['allowed']);
    }

    public function test_module_permission_format(): void
    {
        $this->modulePerm->registerModule('inventory', 'Kho Hàng', ['auto_roles' => true]);

        $modulePerms = $this->rbac->listModulePermissions('inventory');
        $this->assertCount(7, $modulePerms);

        $slugs = array_map(fn($p) => $p['slug'], $modulePerms);
        $this->assertContains('inventory:view', $slugs);
        $this->assertContains('inventory:manage', $slugs);

        // Each module permission should have module, feature, resource set
        $viewPerm = $this->rbac->getModulePermission('inventory:view');
        $this->assertNotNull($viewPerm);
        $this->assertSame('inventory', $viewPerm['module']);
        $this->assertSame('inventory:view', $viewPerm['feature']);
        $this->assertSame('inventory.data', $viewPerm['resource']);
    }
}
