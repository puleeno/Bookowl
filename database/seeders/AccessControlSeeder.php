<?php

declare(strict_types=1);

namespace Database\Seeders;

use PrestoWorld\AccessControl\AccessControlManager;
use PrestoWorld\AccessControl\ModulePermissionManager;
use Witals\Framework\Application;

/**
 * AccessControlSeeder — Seed dữ liệu mẫu cho hệ thống phân quyền (RBAC + module permission + user group).
 *
 * Chạy sau khi migration đã tạo các bảng pw_acl_*.
 */
class AccessControlSeeder
{
    public function __construct(
        protected Application $app,
        protected AccessControlManager $access,
        protected ModulePermissionManager $modulePerm,
    ) {}

    public function run(): void
    {
        $this->seedPermissions();
        $this->seedRoles();
        $this->seedSubjectRoles();
        $this->seedDataResourcesAndFeatures();
        $this->seedModulePermissions();
        $this->seedUserGroups();
    }

    protected function seedPermissions(): void
    {
        $permissions = [
            // Global permissions
            ['slug' => 'users.read', 'name' => 'Xem người dùng', 'description' => 'Xem danh sách người dùng', 'resource' => 'users'],
            ['slug' => 'users.create', 'name' => 'Tạo người dùng', 'description' => 'Tạo người dùng mới', 'resource' => 'users'],
            ['slug' => 'users.edit', 'name' => 'Sửa người dùng', 'description' => 'Sửa thông tin người dùng', 'resource' => 'users'],
            ['slug' => 'users.delete', 'name' => 'Xóa người dùng', 'description' => 'Xóa người dùng', 'resource' => 'users'],
            ['slug' => 'posts.read', 'name' => 'Xem bài viết', 'description' => 'Xem bài viết', 'resource' => 'posts'],
            ['slug' => 'posts.create', 'name' => 'Tạo bài viết', 'description' => 'Tạo bài viết mới', 'resource' => 'posts'],
            ['slug' => 'posts.edit', 'name' => 'Sửa bài viết', 'description' => 'Sửa bài viết', 'resource' => 'posts'],
            ['slug' => 'posts.delete', 'name' => 'Xóa bài viết', 'description' => 'Xóa bài viết', 'resource' => 'posts'],
            ['slug' => 'settings.read', 'name' => 'Xem cài đặt', 'description' => 'Xem cài hệ thống', 'resource' => 'settings'],
            ['slug' => 'settings.write', 'name' => 'Sửa cài đặt', 'description' => 'Sửa cài hệ thống', 'resource' => 'settings'],
            ['slug' => '*', 'name' => 'Toàn quyền', 'description' => 'Toàn quyền hệ thống', 'resource' => '*'],
        ];

        foreach ($permissions as $perm) {
            if ($this->access->getPermission($perm['slug']) === null) {
                $this->access->createPermission($perm['slug'], $perm['name'], $perm['description'], $perm['resource']);
            }
        }
    }

    protected function seedRoles(): void
    {
        $roles = [
            'administrator' => [
                'name' => 'Quản trị viên',
                'description' => 'Toàn quyền truy cập hệ thống',
                'permissions' => ['*'],
            ],
            'editor' => [
                'name' => 'Biên tập viên',
                'description' => 'Quản lý nội dung, bài viết, trang',
                'permissions' => [
                    'posts.read', 'posts.create', 'posts.edit', 'posts.delete',
                    'users.read',
                ],
            ],
            'author' => [
                'name' => 'Tác giả',
                'description' => 'Viết và quản lý bài viết của riêng mình',
                'permissions' => [
                    'posts.read', 'posts.create', 'posts.edit', 'posts.delete',
                ],
            ],
            'subscriber' => [
                'name' => 'Người đăng ký',
                'description' => 'Chỉ đọc nội dung công khai',
                'permissions' => [
                    'posts.read',
                ],
            ],
            'customer' => [
                'name' => 'Khách hàng',
                'description' => 'Quản lý đơn hàng, hồ sơ của riêng mình',
                'permissions' => [
                    'posts.read',
                ],
            ],
        ];

        foreach ($roles as $slug => $data) {
            if ($this->access->getRole($slug) === null) {
                $this->access->createRole($slug, $data['name'], $data['permissions'], $data['description']);
            }
        }
    }

    protected function seedSubjectRoles(): void
    {
        // Gán role cho các user mẫu (subject = user id)
        $assignments = [
            'user-1' => ['administrator'],
            'user-2' => ['editor'],
            'user-3' => ['author'],
            'user-4' => ['subscriber'],
            'user-5' => ['customer'],
        ];

        foreach ($assignments as $subject => $roles) {
            foreach ($roles as $role) {
                if ($this->access->getRole($role) !== null) {
                    $this->access->assignRole($subject, $role);
                }
            }
        }
    }

    protected function seedDataResourcesAndFeatures(): void
    {
        // Các module đăng ký data resource & feature qua ModulePermissionManager
        $modules = [
            'orders'   => 'Đơn Hàng',
            'products' => 'Sản Phẩm',
            'customers'=> 'Khách Hàng',
            'inventory'=> 'Kho Hàng',
            'posts'    => 'Bài Viết',
            'pages'    => 'Trang',
            'media'    => 'Media',
            'ecommerce'=> 'TMĐT',
            'accounting'=> 'Kế Toán',
        ];

        foreach ($modules as $module => $label) {
            if (!$this->modulePerm->isModuleRegistered($module)) {
                $this->modulePerm->registerModule($module, $label, ['auto_roles' => true]);
            }
        }

        // Gán thêm quyền manage cho admin trên mọi module
        foreach ($modules as $module => $label) {
            $moduleRoles = $this->modulePerm->getModuleRoles($module);
            if (!in_array('administrator', $moduleRoles, true)) {
                $this->access->registerModuleRole($module, 'administrator');
            }
        }
    }

    protected function seedModulePermissions(): void
    {
        // Module permissions đã được tạo tự động trong registerModule.
        // Ở đây chỉ đảm bảo chúng có trong hệ thống (idempotent).
        $modules = ['orders', 'products', 'customers', 'inventory', 'posts', 'pages', 'media'];
        foreach ($modules as $module) {
            $perms = $this->access->listModulePermissions($module);
            // Nếu chưa có, registerModule sẽ tạo. Đây chỉ là chỗ log/verify.
        }
    }

    protected function seedUserGroups(): void
    {
        $groups = [
            'orders.team'   => ['name' => 'Đơn Hàng Team', 'module' => 'orders', 'roles' => ['orders.viewer', 'orders.editor'], 'subjects' => ['user-4', 'user-5']],
            'products.team' => ['name' => 'Sản Phẩm Team', 'module' => 'products', 'roles' => ['products.editor'], 'subjects' => ['user-3']],
            'content.team'  => ['name' => 'Nội Dung Team', 'module' => 'posts', 'roles' => ['posts.editor', 'posts.viewer'], 'subjects' => ['user-2', 'user-3']],
        ];

        foreach ($groups as $slug => $data) {
            if ($this->access->getUserGroup($slug) === null) {
                $this->access->createUserGroup([
                    'slug' => $slug,
                    'name' => $data['name'],
                    'description' => 'Nhóm người dùng của module ' . $data['module'],
                    'module' => $data['module'],
                    'is_system' => false,
                ]);
            }

            // Gán role cho group
            foreach ($data['roles'] as $roleSlug) {
                if ($this->access->getRole($roleSlug) !== null) {
                    $this->access->grantGroupRole($slug, $roleSlug);
                }
            }

            // Gán subject vào group
            foreach ($data['subjects'] as $subject) {
                $this->access->assignSubjectToGroup($subject, $slug);
            }
        }
    }
}
