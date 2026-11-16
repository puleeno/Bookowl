# BookOwl Platform - Agent Development Guide

Hướng dẫn cho AI Agents làm việc với codebase BookOwl/PrestoWorld.

---

## 1. Kiến Trúc Tổng Thể

### 1.1 Cấu Trúc Namespace

```
PrestoWorld\                    → Framework core (framework/presto/)
PrestoWorld\Modules\            → Feature modules (modules/*/)
Witals\Framework\               → Framework kernel (framework/witals/)
App\                            → App-specific code (app/)
```

### 1.2 Module Structure (Chuẩn)

```
modules/<ModuleName>/
├── Module.php                  # Entry point, boot(), registerRoutes()
├── module.json                 # Metadata: name, version, dependencies
├── manifest.json               # Frontend: screens, menus, assets
├── Config/                     # Config files (published to config/)
├── Contracts/                  # Interfaces
├── Controllers/
│   ├── Http/                   # HTTP Controllers
│   └── Console/                # CLI Commands
├── Service/                    # Business logic services
├── Storage/
│   ├── <Module>/               # Repositories
│   └── Migrations/             # Database migrations
├── Headless/                   # Headless API providers
├── src/                        # Frontend (React/TypeScript)
│   ├── index.tsx               # Entry: register screens, menus
│   ├── screens/                # Screen components
│   ├── components/             # Shared components
│   └── hooks/                  # Custom hooks
├── public/                     # Static assets (copied to public/assets/modules/)
├── tests/                      # PHPUnit tests
├── package.json                # Frontend deps
├── vite.config.ts              # Vite config (IIFE, externals)
└── tsconfig.json               # TypeScript config
```

### 1.3 Dependency Flow

```
Schema ──► Search ──► PW_Query
  │
  └────► Gutenberg (uses PostRepository)

Modules depend on:
- PrestoWorld\ (framework)
- Witals\Framework\ (kernel)
- Other modules via module.json dependencies
```

---

## 2. Module Development

### 2.1 Tạo Module Mới

```bash
php witals make:module <ModuleName>
```

### 2.2 Module.php - Entry Point

```php
class Module extends BaseModule
{
    public function boot(): void
    {
        $this->registerRoutes();
        
        if ($this->isRootUser()) {
            // Register dashboard subsystem
            DashboardSubsystem::register($this->app, 'key', 'Label', 'Description', 'Icon', priority);
            
            // Register screens
            $this->registerScreens();
            
            // Register admin bridge
            $this->registerSharedAdminBridge();
        }
    }
    
    private function registerScreens(): void
    {
        $registry = $this->app->make(ScreenRegistry::class);
        $registry->register(new Screen(
            'screen-id',           // Unique ID
            'Screen Label',        // Display name
            'ModuleName',          // Source module
            '/route/path',         // Route path
            ['permission']         // Required permissions
        ));
    }
}
```

### 2.3 manifest.json - Frontend Discovery

```json
{
  "name": "ModuleName",
  "version": "1.0.0",
  "screens": [
    {
      "id": "screen-id",
      "component": "ScreenComponentName",
      "route": "/route/path",
      "permissions": ["permission:name"]
    }
  ],
  "menus": [
    {
      "group": "marketing",
      "items": [
        { "label": "Menu Label", "route": "/route", "icon": "IconName", "permission": "perm:name" }
      ]
    }
  ]
}
```

### 2.4 Frontend Entry (src/index.tsx)

```tsx
import { ScreenComponent } from './screens/ScreenComponent';

// Register screens for dynamic loading
declare global {
  interface Window {
    __moduleScreens: Record<string, React.ComponentType>;
    __moduleMenus: ModuleMenuRegistration[];
  }
}

window.__moduleScreens = {
  ...(window.__moduleScreens || {}),
  'screen-id': ScreenComponent,
};

// Register menus via JS Menu Registry
import { registerModuleMenu, createMenuGroup, createMenuItem } from '@/shared/menu-registry';

registerModuleMenu(createMenuGroup('group-key', 'Group Label', [
  createMenuItem('item-key', 'Item Label', '/route', 'IconName', 'permission:name'),
], 10));
```

---

## 3. JS Menu Registry System

### 3.1 Core API (`shared/menu-registry.ts`)

```typescript
// Register a menu group
registerModuleMenu(group: MenuGroup): void

// Create helpers
createMenuSection(key, label, groups, order?)
createMenuGroup(key, label, items, order?)
createMenuItem(key, label, route, icon?, permission?, order?)

// Event system
window.dispatchEvent(new CustomEvent('presto:module-menu-registered', { detail: group }));
```

### 3.2 Dashboard Integration (`SellerCenterPage.tsx`)

```tsx
// Merge PHP nav groups with JS registered menus
const mergedNavGroups = mergeNavGroups(phpNavGroups, jsModuleMenus);

// Listen for late registrations
useEffect(() => {
  const handler = () => forceUpdate();
  window.addEventListener('presto:module-menu-registered', handler);
  return () => window.removeEventListener('presto:module-menu-registered', handler);
}, []);
```

### 3.3 Preload Bundles

Trong `SiteDashboardController::getInitialState()`:
```php
'menuBundles' => [
    'owlroyalty' => '/assets/modules/OwlRoyalty/js/index-<hash>.js',  // Preload
    // Others loaded on-demand via dynamic import
],
```

---

## 4. Database & Migrations

### 4.1 Table Prefix Convention

```php
// Trong Repository
$this->table('module_table')  // Tự động áp dụng prefix từ config

// Config fallback chain:
OWLROYALTY_TABLE_PREFIX → PW_TABLE_PREFIX → 'pw_'
// Actual DB: bow_ (BookOwl)
```

### 4.2 Migration Naming

```
NNN_descriptive_name.php
```

### 4.3 OwlRoyalty Tables (Prefix: `bow_`)

| Table | Mô Tả |
|-------|-------|
| `bow_royalty_sites` | Hệ thống Royalty (đổi tên từ `bow_owlroyalty_royalties`) |
| `bow_owlroyalty_linked_sites` | BookPress liên kết |
| `bow_owlroyalty_gifts` | Quà tặng |
| `bow_owlroyalty_product_credits` | Cấu hình điểm sản phẩm |
| `bow_owlroyalty_customer_points` | Điểm khách hàng |
| `bow_owlroyalty_transactions` | Lịch sử giao dịch |
| `bow_owlroyalty_redemptions` | Đơn đổi quà |
| `bow_owlpress_settings` | Settings (replaces OwlPress tables) |

---

## 5. Controllers & HTTP

### 5.1 Base Controller Pattern

```php
class MyController extends BaseController
{
    public function __construct(
        private readonly MyService $service,
        private readonly AuthContextInterface $auth  // For user_id
    ) {}
    
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // Get user_id from JWT (not request attribute)
        $userId = $this->auth->getUserId();
        
        // Get route params
        $id = $request->getAttribute('id');
        
        // Get query params
        $query = $request->getQueryParams();
        
        // Get JSON body
        $data = $request->getParsedBody() ?? [];
        
        return Response::json($result);
    }
}
```

### 5.2 Route Registration (Module.php)

```php
private function registerRoutes(): void
{
    $router = $this->app->make(RouterInterface::class);
    
    // API routes
    $router->addRoute('GET', '/owlroyalty/api/royalties', [RoyaltyController::class, 'list']);
    $router->addRoute('POST', '/owlroyalty/api/royalties', [RoyaltyController::class, 'create']);
    
    // Dashboard screen routes
    $router->addRoute('GET', '/bookpress/{siteId}/dashboard/bookpress-owlroyalty', 
        [SiteDashboardController::class, 'screen']);
}
```

---

## 6. Services & Business Logic

### 6.1 PointsCalculator - Ceiling Price Logic

```php
class PointsCalculator
{
    public function calculateEarnedPoints(
        Royalty $royalty,
        ProductCredit $credit,
        int $quantity,
        int $unitPrice  // Ceiling price (original store price)
    ): int {
        $ceilingPrice = $credit->ceiling_price ?? $unitPrice;
        
        return match($credit->calculation_mode) {
            'percentage' => (int)ceil($ceilingPrice * $credit->percentage_rate / 100 * $quantity),
            'fixed' => $credit->fixed_points * $quantity,
            'combined' => (int)ceil(($ceilingPrice * $credit->percentage_rate / 100 + $credit->fixed_points) * $quantity),
        };
    }
}
```

### 6.2 RoyaltyContextResolver

```php
class RoyaltyContextResolver
{
    public function resolveForRequest(ServerRequestInterface $request): ?RoyaltyContext
    {
        // 1. Check subdomain → bow_owlpress_settings (subsite_id)
        // 2. Check path /owlroyalty/{slug} → royalty by slug
        // 3. Check header X-Royalty-ID
        // 4. Return context with royalty, subsite, permissions
    }
}
```

---

## 7. Frontend Development

### 7.1 Vite Config (IIFE + Externals)

```typescript
// vite.config.ts
export default defineConfig({
  build: {
    lib: {
      entry: 'src/index.tsx',
      name: 'ModuleName',
      formats: ['iife'],
      fileName: () => `js/index-[hash].js`,
    },
    rollupOptions: {
      external: ['react', 'react-dom', 'antd', '@tanstack/react-query', '@ant-design/icons'],
      output: {
        globals: {
          react: 'React',
          'react-dom': 'ReactDOM',
          antd: 'antd',
          '@tanstack/react-query': 'ReactQuery',
          '@ant-design/icons': 'AntDesignIcons',
        },
      },
    },
    // Fix process is not defined
    define: {
      'process.env.NODE_ENV': '"production"',
      'process.env': '{}',
      global: 'globalThis',
    },
  },
});
```

### 7.2 Screen Component Pattern

```tsx
// screens/MyScreen.tsx
export const MyScreen: React.FC<ScreenProps> = ({ 
  initialState, 
  navigate, 
  permissions 
}) => {
  const { siteId, royaltyId } = initialState;
  
  // Check permission
  if (!permissions.includes('owlroyalty:view')) {
    return <AccessDenied />;
  }
  
  return (
    <PageContainer>
      <PageHeader title="Screen Title" />
      <Content>...</Content>
    </PageContainer>
  );
};

// Register in src/index.tsx
window.__moduleScreens = {
  ...window.__moduleScreens,
  'screen-id': MyScreen,
};
```

### 7.3 TypeScript Path Aliases

```json
// tsconfig.json
{
  "compilerOptions": {
    "baseUrl": ".",
    "paths": {
      "@/*": ["src/*"],
      "@shared/*": ["../../shared/*"]
    }
  }
}
```

---

## 8. Testing

### 8.1 PHPUnit Structure

```
tests/
├── Unit/
│   ├── Service/          # Service tests
│   └── Storage/          # Repository tests
├── Integration/
│   └── Http/             # Controller tests
└── bootstrap.php         # Test bootstrap
```

### 8.2 Running Tests

```bash
# All tests
./vendor/bin/phpunit

# Specific module
./vendor/bin/phpunit modules/OwlRoyalty/tests

# Specific test
./vendor/bin/phpunit --filter=PointsCalculatorTest
```

### 8.3 Test Database

- Uses SQLite in memory
- Migrations run in `setUpBeforeClass()`
- Clean up in `tearDownAfterClass()`

---

## 9. OwlRoyalty Specific Patterns

### 9.1 Three Dashboard Contexts

```php
// 1. Main Dashboard (Root/Admin)
/dashboard/owlroyalty-dashboard
→ OwlRoyaltyDashboardController::handle()

// 2. BookPress Subsite Dashboard
/bookpress/{siteId}/dashboard/bookpress-owlroyalty
→ SiteDashboardController::screen('bookpress-owlroyalty')
→ OwlRoyaltyBookPressScreen.tsx

// 3. Royalty Site Dashboard
/owlroyalty/{siteId}
/owlroyalty/{siteId}/dashboard
→ OwlRoyaltySiteDashboardController::handle()
```

### 9.2 Permission Checks

```php
// In Controller
if (!$this->auth->hasPermission('owlroyalty:manage')) {
    return Response::json(['error' => 'Forbidden'], 403);
}

// In Frontend Screen
const { permissions } = useScreenContext();
if (!permissions.includes('owlroyalty:manage_gifts')) {
    return <AccessDenied />;
}
```

### 9.3 Linked Site Status Flow

```
INVITED → PENDING_APPROVAL → ACTIVE
                ↓
            REJECTED / EXPIRED
```

---

## 10. Common Pitfalls & Fixes

| Issue | Cause | Fix |
|-------|-------|-----|
| `process is not defined` | Vite not defining Node globals | Add `define` in vite.config.ts |
| Menu not showing | Module not registered in `__moduleMenus` | Check src/index.tsx registration |
| Screen not loading | Screen ID mismatch | Verify manifest.json + __moduleScreens key |
| 403 on API | user_id not in request | Inject AuthContextInterface, get user_id from JWT |
| Migration fails | Wrong table prefix | Check OWLROYALTY_TABLE_PREFIX in .env |
| Cache issues | Stale discovery cache | `php witals cache:clear` or delete storage/framework/cache/modules-discovery.php |
| Duplicate menu | registerModuleMenu called twice | Remove duplicate call, use only __moduleScreens |

---

## 11. Key Files Reference

| File | Purpose |
|------|---------|
| `modules/OwlRoyalty/Module.php` | Module entry, routes, screens |
| `modules/OwlRoyalty/src/index.tsx` | Frontend entry, screen/menu registration |
| `modules/OwlRoyalty/vite.config.ts` | Build config |
| `modules/OwlRoyalty/README.md` | Module documentation |
| `modules/Dashboard/src/pages/SellerCenterPage.tsx` | Menu merging logic |
| `modules/Dashboard/src/shared/menu-registry.ts` | JS Menu Registry |
| `modules/BookPress/Controllers/Http/SiteDashboardController.php` | Subsite dashboard |
| `config/owlroyalty.php` | OwlRoyalty config |
| `shared/menu-registry.ts` | Menu registry types & helpers |

---

## 12. Commands Quick Reference

```bash
# Backend
php witals serve --roadrunner
php witals cache:clear
php witals migrate
./vendor/bin/phpunit

# Frontend (in module dir)
npm run dev
npm run build
npm run lint
npm run typecheck

# Module scaffolding
php witals make:module NewModule
php witals module:publish
```