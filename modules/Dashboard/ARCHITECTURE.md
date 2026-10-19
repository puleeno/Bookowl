# PrestoWorld Dashboard Plugin Architecture

Hệ thống dashboard dùng kiến trúc plugin động: các module tự đăng ký màn hình (screen) của mình, React SPA tải màn hình theo yêu cầu (lazy-loading) qua dynamic import của Vite.

## 1. Tổng quan kiến trúc

```
┌─────────────────────────────────────────────────────────────────────┐
│                         PHP Side (Modules)                         │
├─────────────────────────────────────────────────────────────────────┤
│  Module A  │  Module B  │  Module C  │  ...  │  Dashboard Core   │
│  ────────  │  ────────  │  ────────  │       │  ──────────────   │
│  Trait     │  Trait     │  Trait     │       │  DashboardScreen   │
│  Provides  │  Provides  │  Provides  │  ──►  │  Registry          │
│  Dashboard │  Dashboard │  Dashboard │       │  (collects all)    │
│  Screens   │  Screens   │  Screens   │       │                    │
└─────────────────────────────────────────────────────────────────────┘
                                  │
                                  ▼
┌─────────────────────────────────────────────────────────────────────┐
│                      API Endpoint                                   │
│  GET /api/admin/dashboard/screens                                   │
│  Returns: [{ id, title, component, icon, position, ... }]          │
└─────────────────────────────────────────────────────────────────────┘
                                  │
                                  ▼
┌─────────────────────────────────────────────────────────────────────┐
│                     React Side (Dashboard SPA)                     │
├─────────────────────────────────────────────────────────────────────┤
│  useDashboardScreens() hook                                         │
│    ├─ fetch('/api/admin/dashboard/screens')                         │
│    ├─ getScreenComponent(id) ──► import('../pages/{component}.tsx')│
│    └─ React.lazy() + Suspense                                       │
└─────────────────────────────────────────────────────────────────────┘
```

## 2. PHP Side — Module đăng ký màn hình

### 2.1. Trait `ProvidesDashboardScreens`

```php
namespace PrestoWorld\Foundation\Admin;

trait ProvidesDashboardScreens
{
    abstract protected function getDashboardScreenDefinitions(): array;

    protected function getDashboardScreenProvider(): DashboardScreenProviderInterface { ... }
    protected function registerDashboardScreens(Application $app): void { ... }
}
```

### 2.2. Cách dùng trong Module

```php
<?php
namespace PrestoWorld\Modules\MyModule;

use PrestoWorld\Foundation\Admin\ProvidesDashboardScreens;
use Witals\Framework\Module\Module as WitalsModule;

class Module extends WitalsModule
{
    use ProvidesDashboardScreens;

    public function boot(): void
    {
        $this->registerDashboardScreens($this->app);
    }

    protected function getDashboardScreenDefinitions(): array
    {
        return [
            'my-screen-id' => [
                'title' => 'Tên hiển thị',
                'component' => 'MyScreen',           // Tên file component (không có .tsx)
                'icon' => 'Box',                      // Lucide icon name
                'position' => 10,                     // Thứ tự trong menu
                'settings' => ['key' => 'value'],     // Tùy chọn
            ],
        ];
    }
}
```

### 2.3. BaseDashboardScreenProvider

```php
abstract class BaseDashboardScreenProvider implements DashboardScreenProviderInterface
{
    abstract protected function getScreenDefinitions(): array;

    public function getScreens(): array
    {
        $screens = [];
        foreach ($this->getScreenDefinitions() as $id => $def) {
            $screens[$id] = new Screen(
                id: $id,
                title: $def['title'],
                icon: $def['icon'] ?? 'Circle',
                position: $def['position'] ?? 10,
                component: $def['component'] ?? null,
                source: 'module',
                settings: $def['settings'] ?? [],
            );
        }
        return $screens;
    }

    public function getIdentifier(): string { return static::class; }
    public function getPriority(): int { return 10; }
}
```

## 3. DashboardScreenRegistry

Registry thu thập màn hình từ tất cả providers:

```php
class DashboardScreenRegistry implements DashboardScreenRegistryInterface
{
    protected array $screens = [];
    protected array $providers = [];

    public function addProvider(DashboardScreenProviderInterface $provider): void { ... }
    
    public function getScreens(): array
    {
        $this->loadProviders(); // Load all providers
        return $this->sortScreens($this->screens);
    }
}
```

## 4. API Endpoint

### 4.1. Route

```php
// routes/api.php
$router->get('/api/admin/dashboard/screens', 
    [\App\Http\Controllers\Admin\SpaController::class, 'dashboardScreens']);
```

### 4.2. Controller Method

```php
// SpaController.php
public function dashboardScreens(Request $request): Response
{
    $this->dispatchAdminHooks();
    $screens = [];
    
    // Screens from providers
    foreach ($this->screens->getScreens() as $screen) {
        $screens[] = $screen->toArray();
    }
    
    // Fallback from menu items
    // ...
    
    return Response::json(['success' => true, 'data' => $screens]);
}
```

### 4.3. Response Format

```json
{
  "success": true,
  "data": [
    {
      "id": "suppliers",
      "title": "Nhà cung cấp",
      "icon": "Team",
      "position": 10,
      "component": "SuppliersScreen",
      "source": "module",
      "settings": {}
    },
    {
      "id": "orders",
      "title": "Đơn hàng",
      "icon": "ShoppingBag",
      "position": 20,
      "component": "OrdersScreen",
      "source": "module",
      "settings": {}
    }
  ]
}
```

## 5. React Side — Dynamic Screen Loading

### 5.1. Hook `useDashboardScreens`

```typescript
// modules/Dashboard/src/hooks/useDashboardScreens.ts

export function useDashboardScreens() {
  const [screens, setScreens] = useState<DashboardScreen[]>([]);
  const [componentMap, setComponentMap] = useState<ScreenComponentMap>({});

  const fetchScreens = async () => {
    const res = await fetch('/api/admin/dashboard/screens');
    const data = await res.json();
    if (data.success) setScreens(data.data);
  };

  const getScreenComponent = async (screenId: string) => {
    // Return cached
    if (componentMap[screenId]) return componentMap[screenId];

    const screen = screens.find(s => s.id === screenId);
    if (!screen?.component) return null;

    // Dynamic import using Vite
    const module = await import(
      /* @vite-ignore */
      `../components/pages/${screen.component}`
    ).then(m => ({ default: m.default || m[Object.keys(m)[0]] }));

    setComponentMap(prev => ({ ...prev, [screenId]: module.default }));
    return module.default;
  };

  return { screens, loading, getScreenComponent, ... };
}
```

### 5.2. Sử dụng trong App

```tsx
// DashboardApp.tsx
import { Suspense, lazy } from 'react';

function DashboardApp() {
  const { screens, getScreenComponent } = useDashboardScreens();

  return (
    <Routes>
      {screens.map(screen => (
        <Route
          key={screen.id}
          path={`/dashboard/${screen.id}`}
          element={
            <Suspense fallback={<ScreenSkeleton />}>
              <DynamicScreen getComponent={() => getScreenComponent(screen.id)} />
            </Suspense>
          }
        />
      ))}
    </Routes>
  );
}

function DynamicScreen({ getComponent }: { getComponent: () => Promise<ComponentType> }) {
  const [Component, setComponent] = useState<ComponentType | null>(null);
  
  useEffect(() => {
    getComponent().then(setComponent);
  }, [getComponent]);

  return Component ? <Component /> : <ScreenSkeleton />;
}
```

## 6. Cấu trúc file component

Mỗi màn hình là một file riêng trong `modules/Dashboard/src/components/pages/`:

```
modules/Dashboard/src/components/pages/
├── SuppliersScreen.tsx
├── DepotsScreen.tsx
├── DepartmentsScreen.tsx
├── UsersScreen.tsx
├── ProductsScreen.tsx
├── CustomersScreen.tsx
├── OrdersScreen.tsx
├── BillsScreen.tsx
├── InventoryScreen.tsx
├── InvoicesScreen.tsx
├── EcomScreen.tsx
├── PromotionsScreen.tsx
├── AccountingScreen.tsx
├── ZaloScreen.tsx
├── BookCatalogScreen.tsx
└── ... (tự thêm mới)
```

**Quy ước:** Tên file = giá trị `component` trong định nghĩa PHP + `.tsx`

## 7. Build & Code Splitting

Vite tự động tách bundle cho từng màn hình:

```
public/assets/dashboard/js/
├── SuppliersScreen-D_ERyfsq.js      (3.82 kB)
├── DepotsScreen-OC193IRJ.js         (0.99 kB)
├── DepartmentsScreen-DW6BN-XU.js    (0.96 kB)
├── ProductsScreen-QkHoRzdj.js       (0.98 kB)
├── CustomersScreen-CTQcq8IK.js      (0.88 kB)
├── BillsScreen-BmHqRslJ.js          (1.29 kB)
├── InventoryScreen-TqCLcj6o.js      (1.38 kB)
├── PromotionsScreen-Cn3FIy-x.js     (3.11 kB)
├── AccountingScreen-BtdpkQsY.js     (2.96 kB)
├── ZaloScreen-O0QqmZlK.js           (1.17 kB)
├── BookCatalogScreen-DEfSBUFs.js    (2.58 kB)
├── dashboard.js                     (26.02 kB) - main entry
├── vendor-react-9lL5g-LG.js         (221.87 kB) - React
└── vendor-BsgWEnUx.js               (785.71 kB) - vendor
```

Mỗi màn hình chỉ tải khi người dùng truy cập route tương ứng.

## 8. Thêm màn hình mới

### Bước 1: Tạo component React

```tsx
// modules/Dashboard/src/components/pages/MyScreen.tsx
import React from 'react';
import { Table, Button } from 'antd';
import { useQuery } from '@tanstack/react-query';

const MyScreen: React.FC = () => {
  const { data = [] } = useQuery({
    queryKey: ['my-data'],
    queryFn: () => fetch('/api/admin/my-data').then(r => r.json()),
  });

  return (
    <div style={{ padding: 24 }}>
      <h2>My Screen</h2>
      <Table dataSource={data} columns={columns} />
    </div>
  );
};

export default MyScreen;
```

### Bước 2: Đăng ký trong Module

```php
protected function getDashboardScreenDefinitions(): array
{
    return [
        'my-screen' => [
            'title' => 'Màn hình của tôi',
            'component' => 'MyScreen',
            'icon' => 'Box',
            'position' => 50,
        ],
    ];
}
```

### Bước 3: Build lại Dashboard

```bash
cd modules/Dashboard && npm run build
```

## 9. API Contract cho màn hình

Màn hình thường cần gọi API riêng. Convention:

```
GET    /api/admin/{resource}           # List
GET    /api/admin/{resource}/{id}      # Detail
POST   /api/admin/{resource}           # Create
PUT    /api/admin/{resource}/{id}      # Update
DELETE /api/admin/{resource}/{id}      # Delete
```

Ví dụ cho `suppliers`:
- `GET /api/admin/suppliers?search=...`
- `POST /api/admin/suppliers`
- `PUT /api/admin/suppliers/{id}`

## 10. Troubleshooting

| Vấn đề | Nguyên nhân | Khắc phục |
|--------|-------------|-----------|
| Màn hình không hiện | `component` path sai | Kiểm tra tên file .tsx khớp với `component` |
| Lỗi build dynamic import | Import path sai | Đảm bảo file ở `components/pages/{Component}.tsx` |
| Màn hình trắng | Suspense chưa wrap | Wrap route bằng `<Suspense fallback={<Skeleton />}>` |
| Màn hình không load dữ liệu | API endpoint sai | Kiểm tra route `/api/admin/{resource}` |

## 11. Mở rộng

### Theme/Plugin cung cấp màn hình

```php
// Trong Theme hoặc Plugin boot()
$registry = $app->make(DashboardScreenRegistryInterface::class);
$registry->addProvider(new class implements DashboardScreenProviderInterface {
    public function getIdentifier(): string { return 'my-theme'; }
    public function getPriority(): int { return 5; }
    public function getScreens(): array { return [...]; }
});
```

### Override màn hình core

Module đăng ký sau (priority cao hơn) sẽ ghi đè màn hình cùng `id`.

---

*Last updated: 2026-10-19*