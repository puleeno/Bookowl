# Kiến trúc — Danh Mục Phân Hệ (Subsystem) của Seller Center

> Tài liệu mô tả **"Danh Mục Phân Hệ"** — danh sách các phân hệ (subsystem) hiển thị
> ở sidebar của Seller Center Dashboard (`/dashboard`).
>
> **Về tên gọi:** trên UI nhãn này đã đổi thành **"Chức Năng"** (xem §8), thuật ngữ
> "phân hệ / subsystem" vẫn được giữ trong code để chỉ từng mục của danh mục đó.

---

## 1. Tổng quan

Một **phân hệ** thực chất là một *mênu group* trong dashboard (VD: "Kho Hàng & Sách",
"Quản Lý Đơn Hàng", "Tổng Quan"), đăng ký bởi các module ở giai đoạn `boot()`.
Mỗi phân hệ:

- là một **group** trong `MenuContextRepository`, mang attribute `subLabel`
  (dấu hiệu nhận dạng "đây là phân hệ");
- được map tới một **screen** (`screenId`) của SPA;
- có thể có **menu con** (items) — hiển thị flyout / sublist trong sidebar.

### Luồng dữ liệu

```
Module::boot()
  └─ DashboardSubsystem::register($app, id, label, subLabel, icon, priority, source, section)
       ├─ MenuContextRepository::registerGroup(...)   ← attributes: subLabel, section, source
       └─ DashboardScreenRegistry::registerScreen(...) ← screen dùng cho routing
                    │
                    ▼
SpaController::buildSubsystemNav()                    (app/Http/Controllers/Admin/SpaController.php)
  └─ duyệt các section/group, giữ group CÓ attribute subLabel
     → mảng `subsystems` put vào initialState (`window.__INITIAL_DASHBOARD_STATE__`
       hoặc GET /api/admin/initial-state)
                    │
                    ▼
SellerCenterPage.tsx
  └─ map initialState.subsystems → merchantNav  (id, label, subLabel, icon, items)
                    │
                    ▼
SellerCenterSidebar.tsx
  └─ render sidebar desktop + sheet "Khác" trên mobile
     (nhãn đầu mục: "Chức Năng" + badge "{n} Chức Năng")
```

## 2. Đăng ký một phân hệ

### Cách 1 — gọi trực tiếp trong `boot()` (phổ biến nhất)

```php
use PrestoWorld\Foundation\Admin\DashboardSubsystem;

public function boot(): void
{
    DashboardSubsystem::register(
        $this->app,
        'inventory',        // id / screenId
        'Kho Hàng & Sách',  // label (hiển thị)
        'Quản lý tồn kho bán lẻ', // subLabel (dòng mô tả nhỏ)
        'Boxes',            // icon (tên lucide-react)
        15,                 // priority (nhỏ = đứng trước)
        source: 'module',
        section: 'ecommerce',
    );
}
```

Ví dụ thật: `modules/Inventory/Module.php:57`, `modules/BookCatalog/Module.php:60`,
`framework/presto/Admin/Module.php:289` (các phân hệ core).

### Cách 2 — khai báo mảng qua trait `ProvidesDashboardScreens`

```php
use PrestoWorld\Foundation\Admin\ProvidesDashboardScreens;

class Module extends WitalsModule
{
    use ProvidesDashboardScreens;

    protected function getDashboardSubsystemDefinitions(): array
    {
        return [
            'my-subsystem' => [
                'label'    => 'My Subsystem',
                'subLabel' => 'Description',
                'icon'     => 'Box',
                'position' => 10,
                'section'  => 'ecommerce',
            ],
        ];
    }

    // Gọi registerDashboard($this->app) hoặc registerDashboardSubsystems($this->app) trong boot()
}
```

Xem: `framework/presto/Foundation/Admin/ProvidesDashboardScreens.php`.

### Tham số `DashboardSubsystem::register()`

| Tham số | Vai trò |
|---|---|
| `$id` | ID group kiêm `screenId` của screen tương ứng |
| `$label` | Tên hiển thị trên sidebar |
| `$subLabel` | Dòng mô tả nhỏ dưới tên — **đồng thời là cờ định danh phân hệ** (§5) |
| `$icon` | Tên icon lucide-react (`Boxes`, `ShoppingBag`…) |
| `$priority` | Thứ tự: nhỏ xếp trước |
| `$source` | Nguồn gốc: `core` \| `module` (mặc định) — hiển thị ở fallback screen |
| `$section` | Nhóm section đặt phân hệ (mặc định `overview`) |

### Section hợp lệ

Được định nghĩa trong `MenuContextRepository::CORE_SECTIONS`
(`framework/presto/Admin/Menu/MenuContextRepository.php:20`):

`overview`, `ecommerce`, `analytics`, `crm`, `modules`, `appearance`, `tools`, `settings`

> **Bẫy:** `section` không tồn tại sẽ **fallback về `overview`** (im lặng, không lỗi).
> Ngoài ra group thuộc section `modules` bị `buildSubsystemNav()` bỏ qua.

## 3. Đăng ký menu con (items)

Menu con gắn vào group bằng `MenuContextRepository::registerItem($groupId, ...)`
— serialize thành trường `items` trong `subsystems`, sidebar hiển thị sublist/flyout.
Ví dụ `modules/Suppliers/Module.php:90` (khai báo `subLabel` cho từng item).

## 4. Serialization phía backend

`SpaController::buildSubsystemNav()` (`app/Http/Controllers/Admin/SpaController.php:823`):

1. Gọi `dispatchAdminHooks()` để các module đăng ký (boot).
2. Duyệt mọi section (trừ `modules`), mọi group.
3. **Chỉ giữ group có `attributes['subLabel']` khác rỗng** — đó là dấu hiệu "phân hệ".
4. Sort theo `priority`, trả về mảng:

```php
[
    'id' => 'inventory',
    'label' => 'Kho Hàng & Sách',
    'subLabel' => 'Quản lý tồn kho bán lẻ',
    'icon' => 'Boxes',
    'screenId' => 'inventory',
    'priority' => 15,
    'section' => 'ecommerce',
    'items' => [ /* menu con, optional */ ],
]
```

Mảng này nằm trong `initialState.subsystems` (dòng 133, 370, 468 của `SpaController`).

> **Điểm quan trọng:** các group có `subLabel` bị **loại khỏi `menuSections`**
> (`buildMenuSections()` dòng 752) — chúng chỉ xuất hiện trong `subsystems`.
> Nhóm "Quản Lý Nội Dung" ở sidebar render từ `menuSections` nên **không** trùng
> với danh mục phân hệ.

## 5. Frontend

| File | Vai trò |
|---|---|
| `modules/Dashboard/src/components/SellerCenterPage.tsx` | `initialState.subsystems` → `merchantNav`; xây bảng route (`knownScreens`) từ subsystems + screens + menuSections |
| `modules/Dashboard/src/components/SellerCenterSidebar.tsx` | Render sidebar desktop (nhãn "Chức Năng" + badge) và sheet mobile "Khác" |
| `modules/Dashboard/src/nav/subsystemIcons.ts` | `resolveSubsystemIcon()` map tên icon string → component lucide |
| `modules/Dashboard/src/types.ts` | `SubsystemNavItem` (`subLabel?: string`) |
| `modules/Dashboard/src/router.ts` | Path `/dashboard/{screenId}`, push/pop state |

Routing: click phân hệ → `navigateTo(screenId)` → kiểm tra `knownScreens`
(không khớp → redirect `overview`) → `history.pushState('/dashboard/{screenId}')`.
Screen id dạng path (vd `owlroyalty/sites`) được `screenFromPath(pathname, knownScreens)`
giữ nguyên **toàn bộ** phần sau `/` khi nó nằm trong `knownScreens`; nếu không,
fallback về segment đầu tiên như cũ (server route
`/bookpress/{siteId}/dashboard/{screenId::[a-z0-9\-/]+}` cũng chấp nhận `/`).

## 6. Các file liên quan (tóm tắt)

```
framework/presto/Foundation/Admin/DashboardSubsystem.php      ← API đăng ký + GROUP_LABEL
framework/presto/Foundation/Admin/ProvidesDashboardScreens.php← đăng ký theo mảng (trait)
framework/presto/Admin/Menu/MenuContextRepository.php         ← CORE_SECTIONS, registerGroup/Item
framework/presto/Admin/Module.php:287                        ← các phân hệ core (overview, messages…)
app/Http/Controllers/Admin/SpaController.php:823              ← buildSubsystemNav()
modules/Dashboard/src/components/SellerCenterPage.tsx
modules/Dashboard/src/components/SellerCenterSidebar.tsx
```

## 7. Thêm phân hệ mới — checklist

1. `DashboardSubsystem::register(...)` trong `boot()` của module (§2).
2. Đảm bảo `screenId` tồn tại: đã có screen qua `registerScreen` (tự đăng ký kèm)
   hoặc `ProvidesDashboardScreens::getDashboardScreenDefinitions()`.
3. Chọn `section` hợp lệ (§2), `priority` để sắp thứ tự.
4. Rebuild bundle SPA: `cd modules/Dashboard && npm run build`
   (file build nằm trong `public/assets/dashboard/` — **phải commit kèm**).
5. Mở `/dashboard` kiểm tra mục mới hiện ở sidebar.

## 8. Lịch sử đổi nhãn UI (2026-11)

| Bản cũ | Bản mới | Nơi hiển thị |
|---|---|---|
| "Danh Mục Phân Hệ" | **"Chức Năng"** | Header sidebar desktop |
| "Danh Mục Phân Hệ" | **"Chức Năng"** | Sheet mobile "Khác" |
| "{n} Phân Hệ" | **"{n} Chức Năng"** | Badge kế bên header |
| "Đang tải phân hệ…" | **"Đang tải chức năng…"** | Suspense fallback |

Chỉ đổi chuỗi **UI**; tên code (`DashboardSubsystem`, `subLabel`, mảng `subsystems`)
giữ nguyên để khỏi ảnh hưởng API/state.

## 9. Lưu ý kỹ thuật

- `DashboardSubsystem::GROUP_LABEL` ('Danh Mục Phân Hệ') và `GROUP_ID`
  (`dashboard-subsystems`, `@deprecated`) là **mã chết** — không nơi nào đọc;
  nhãn UI hiện nằm trực tiếp trong `SellerCenterSidebar.tsx`.
- `subLabel` là **magic attribute**: nó vừa là dòng mô tả, vừa là cờ để
  `buildSubsystemNav()` nhận diện phân hệ. Không xoá/thay `subLabel` một cách
  tùy tiện nếu không phân hệ sẽ "biến mất" khỏi sidebar.
- Nhãn UI là chuỗi hard-code trong TSX → đổi nhãn bắt buộc **rebuild**
  (`npm run build`) rồi commit `public/assets/dashboard/` cùng thay đổi.
