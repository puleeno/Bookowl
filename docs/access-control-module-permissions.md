# Phân quyền theo Module, Data & Feature (Access Control)

Hệ thống phân quyền của PrestoWorld đã được mở rộng từ RBAC cơ bản (user → role → permission) sang mô hình chi tiết theo **module**, **data resource**, **data feature** và **user group**. Các module trong dashboard có thể tự đăng ký nhóm người dùng, role và quyền của riêng mình.

## 1. Tổng quan kiến trúc

```
Subject (User) ──(assigned)──▶ Role ──(granted)──▶ Permission
      │                           │
      └─(member of)──▶ User Group ──(granted)──▶ Role
                                        │
                                        ▼
                                Module:Feature Permission
                                Data Resource / Feature
```

- **Role**: vai trò (admin, editor, viewer…), có quyền (permission).
- **User Group**: nhóm người dùng (ví dụ "Đơn hàng Team"), chứa nhiều role.
- **Data Resource**: tài nguyên dữ liệu của module (ví dụ `orders.data`, `products.data`).
- **Data Feature**: tính năng trên resource (ví dụ `orders:view`, `orders:edit`, `products:export`).
- **Module Permission**: quyền gắn với module + feature + resource (`orders:edit`).

## 2. Cách modules đăng ký phân quyền của riêng mình

Sử dụng `ModulePermissionManager` trong phương thức `boot()` của module:

```php
use PrestoWorld\AccessControl\ModulePermissionManager;

public function boot(): void
{
    $modulePerm = app(ModulePermissionManager::class);

    $modulePerm->registerModule('orders', 'Đơn Hàng', [
        'auto_roles' => true, // Tự tạo roles: orders.admin, orders.editor, orders.viewer
        'features' => ['view', 'create', 'edit', 'delete', 'export'],
        'groups' => [
            [
                'slug' => 'orders.team',
                'name' => 'Đơn Hàng Team',
                'description' => 'Nhóm phụ trách đơn hàng',
                'roles' => ['orders.viewer', 'orders.editor'],
            ],
        ],
    ]);
}
```

Kết quả `registerModule()` tự động tạo:
- Data resource: `orders.data`
- Data features: `orders:view`, `orders:create`, `orders:edit`, `orders:delete`, `orders:export`
- Module permissions: `orders:view`, `orders:create`, … (mỗi permission gắn module + feature + resource)
- Roles: `orders.admin` (toàn quyền `*`), `orders.editor`, `orders.viewer`
- User group: `orders.team` (nếu có trong options)

### API chính của ModulePermissionManager

```php
$modulePerm->registerModule(string $module, string $label, array $options = []);
$modulePerm->isModuleRegistered(string $module): bool;
$modulePerm->canModule(string $subject, string $module, string $feature, mixed $resource = null, array $context = []): array;
$modulePerm->assignSubjectToModuleGroup(string $subject, string $module, string $groupSlug);
$modulePerm->getModuleFeatures(string $module): array;
$modulePerm->getModuleRoles(string $module): array;
$modulePerm->getModuleGroups(string $module): array;
```

## 3. Kiểm tra quyền trong code

### Qua AccessControlManager (helper `access()`)

```php
// Kiểm tra quyền module:feature
$result = access()->canModule('user-123', 'orders', 'edit');
if ($result['allowed']) {
    // cho phép
}

// Kiểm tra quyền thường (RBAC)
$result = access()->can('user-123', 'posts.edit', $post);

// Quản lý module
access()->registerModule('inventory', 'Kho Hàng');
access()->createDataResource(['slug' => 'inventory.data', 'name' => 'Kho Hàng', 'module' => 'inventory']);
access()->createDataFeature(['slug' => 'inventory:export', 'name', 'Xuất kho', 'resource' => 'inventory.data', 'module' => 'inventory']);
access()->createModulePermission(['slug' => 'inventory:export', 'module' => 'inventory', 'feature' => 'inventory:export', 'resource' => 'inventory.data']);

// User Group
access()->createUserGroup(['slug' => 'orders.team', 'name' => 'Đơn Hàng Team', 'module' => 'orders']);
access()->grantGroupRole('orders.team', 'orders.editor');
access()->assignSubjectToGroup('user-123', 'orders.team');
access()->getSubjectGroups('user-123'); // ['orders.team']
```

### Middleware bảo vệ route

```php
// Route-level: kiểm tra module:feature
$router->middleware('access.module:orders.edit', DataPermissionMiddleware::class);

// Hoặc gán trực tiếp với resource expression
new DataPermissionMiddleware($app, 'orders', 'edit', 'order:{id}');
```

Nếu không đủ quyền, middleware trả về `403 Forbidden` với thông báo chi tiết.

## 4. Phân quyền màn hình dashboard (Screen & Widget)

Màn hình và widget dashboard có thể khai báo `permission` bắt buộc. Nếu user không có quyền, màn hình/widget sẽ bị ẩn khỏi danh sách.

### PHP: đăng ký màn hình với permission

```php
// Trong Module::boot() qua ProvidesDashboardScreens trait
protected function getDashboardScreenDefinitions(): array
{
    return [
        'orders' => [
            'title' => 'Đơn Hàng',
            'component' => 'OrdersScreen',
            'icon' => 'ShoppingBag',
            'position' => 20,
            'permission' => 'orders:view', // Yêu cầu quyền này để xem màn hình
        ],
    ];
}
```

Hoặc đăng ký trực tiếp qua `DashboardScreenRegistry`:

```php
$screen = new \PrestoWorld\Admin\Screen\Screen(
    id: 'orders',
    title: 'Đơn Hàng',
    permission: 'orders:view',
    // ...
);
$registry->registerScreen($screen);
```

### Widget với permission

Widget có thể đặt `permission` trong props:

```php
$repo->registerWidget(new \PrestoWorld\Admin\Dashboard\DashboardWidget(
    id: 'orders-stats',
    title: 'Thống kê Đơn Hàng',
    props: ['permission' => 'orders:view', 'content' => '...', 'column' => 1],
));
```

SpaController sẽ lọc bỏ widget/màn hình mà user không có quyền khi trả về `initialState` và `/api/admin/dashboard/screens`.

## 5. Schema cơ sở dữ liệu

Các bảng mới (xem đầy đủ tại `framework/presto/AccessControl/schema.json`):

| Bảng | Mô tả |
|------|-------|
| `pw_acl_data_resources` | Tài nguyên dữ liệu của module |
| `pw_acl_data_features` | Tính năng dữ liệu (view, edit, delete…) |
| `pw_acl_module_permissions` | Quyền cấp phát của module (`module:feature`) |
| `pw_acl_user_groups` | Nhóm người dùng |
| `pw_acl_group_roles` | Group → Role |
| `pw_acl_subject_groups` | Subject → Group |
| `pw_acl_module_roles` | Module → Role |
| `pw_acl_module_features` | Module → Feature |

Các bảng RBAC hiện có (`pw_acl_permissions`, `pw_acl_roles`, ...) đã được bổ sung cột `module` để gắn quyền với module sở hữu.

## 6. Ví dụ hoàn chỉnh: Module "Đơn Hàng"

```php
<?php
namespace PrestoWorld\Modules\Orders;

use PrestoWorld\AccessControl\ModulePermissionManager;
use Witals\Framework\Module\Module as WitalsModule;

class Module extends WitalsModule
{
    public function boot(): void
    {
        $modulePerm = app(ModulePermissionManager::class);

        $modulePerm->registerModule('orders', 'Đơn Hàng', [
            'auto_roles' => true,
            'features' => ['view', 'create', 'edit', 'delete', 'export', 'print'],
            'groups' => [
                [
                    'slug' => 'orders.team',
                    'name' => 'Đơn Hàng Team',
                    'roles' => ['orders.viewer', 'orders.editor'],
                ],
            ],
        ]);

        // Đăng ký màn hình dashboard yêu cầu quyền
        $this->registerDashboardScreen('orders', 'Đơn Hàng', 'OrdersScreen', 'ShoppingBag', 20, 'orders:view');
    }
}
```

Sau đó, admin có thể:
- Tạo user, gán vào group `orders.team` → user thừa hưởng quyền `orders.viewer` (xem đơn hàng)
- Tạo role `orders.shipper` với quyền `orders:view`, `orders:edit:own` → gán cho user
- Gán user trực tiếp role `orders.admin` → toàn quyền đơn hàng

## 7. Frontend types (TypeScript)

Các type mới trong `modules/Dashboard/src/types.ts`:

```typescript
export interface Permission { slug, name, description?, resource?, module? }
export interface Role { slug, name, description?, module?, is_system?, permissions? }
export interface UserGroup { slug, name, description?, module?, is_system?, roles? }
export interface ModulePermission { module, label, resource, features, roles, groups }

export interface Screen {
  // ... existing fields
  permission?: string | null; // Quyền bắt buộc để xem màn hình
}

export interface User {
  id, name, role, roles?: string[], groups?: string[], permissions?: string[], …
}

export interface InitialState {
  // ... existing fields
  permissions?: Permission[];
  roles?: Role[];
  userGroups?: UserGroup[];
}
```

## 8. Seed dữ liệu mặc định

Khi module `access-control` boot, nó tự động đăng ký 10 module hệ thống với roles mặc định:
- `dashboard`, `orders`, `products`, `customers`, `inventory`, `posts`, `pages`, `media`, `ecommerce`, `accounting`

Mỗi module có roles: `.admin` (`*`), `.editor` (view/create/edit/delete), `.viewer` (view).

## 9. Kiểm tra nhanh

```bash
cd /Users/puleeno/Projects/bookowl.org
php vendor/bin/phpunit tests/Unit/AccessControl/
```
