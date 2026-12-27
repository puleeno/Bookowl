# Kiến trúc — Hệ thống Scope cho Sync (SyncCore + NhanhDataConnector + BookPress)

> Tài liệu này mô tả thiết kế **scope** trong hệ thống đồng bộ dữ liệu: dữ liệu
> chạy **toàn trang (global)** theo mặc định, nhưng mỗi tài khoản Bookowl cũng
> có thể kết nối Nhanh.vn và đồng bộ dữ liệu **riêng trong phân vùng của chính mình**.

---

## 1. Mục tiêu & yêu cầu

| Yêu cầu | Cách giải quyết |
|---|---|
| Sync hoạt động site-wide như trước (admin, webhook) | Scope mặc định = `global`; mọi repo nhận `?SyncScope $scope = null` → `null` = global → **hành vi cũ giữ nguyên 100%** |
| Mỗi tài khoản Bookowl cấu hình Nhanh API của riêng mình | Bảng `nhanh_connections` gắn theo scope; BookPress dashboard nhập App ID / Business ID / Access Token |
| Dữ liệu Nhanh của account này không dính account khác | Scope đi cùng **job**, **settings**, **mapping**; dữ liệu đã lưu được phân vùng theo `business_id` |
| Không bao giờ rò rỉ credential site-wide sang account | `NhanhSettings::forScope(account)` ném exception khi thiếu kết nối — **không fallback** |
| Credential không để plaintext | `SecretVault` (libsodium secretbox) mã hóa `access_token` khi lưu |

## 2. Các pattern đã dùng

```
┌─────────────────────────────────────────────────────────────────────┐
│ Value Object (Scope)      SyncScope + enum ScopeType                │
│                           immutable, có global()/account()/isSame() │
├─────────────────────────────────────────────────────────────────────┤
│ Strategy                  PlatformConnectorInterface                │
│                           mỗi platform (Nhanh, KiotViet…) là 1      │
│                           implementation; engine không biết chi tiết │
├─────────────────────────────────────────────────────────────────────┤
│ Factory / Resolver        ConnectorRegistryInterface (register/get) │
│                           NhanhSettings::forScope() (resolve view   │
│                           credential theo scope)                    │
├─────────────────────────────────────────────────────────────────────┤
│ Repository                SyncSettingsRepository / SyncJobRepository│
│                           / SyncMappingRepository /                 │
│                           NhanhConnectionRepository                 │
│                           — mọi truy vấn đều nhận scope            │
├─────────────────────────────────────────────────────────────────────┤
│ DTO                       SyncJob, SyncSettings, NhanhConnection,   │
│                           ResourceDefinition, SyncScope             │
├─────────────────────────────────────────────────────────────────────┤
│ Encryption                SecretVault (enc:v1:<b64(nonce.cipher)>)  │
└─────────────────────────────────────────────────────────────────────┘
```

## 3. Mô hình dữ liệu

### 3.1 Bảng mới: `pw_nhanh_connections` (owned by NhanhDataConnector)

```
id            PK
scope_type    'global' | 'account'        ─┐ unique together
scope_id      user_id khi account, '' khi ─┘   (mỗi scope đúng 1 dòng)
business_id   business_id trên Nhanh.vn (partition key)
app_id        Nhanh App ID
access_token  TEXT — MÃ HÓA qua SecretVault (enc:v1:…)
status        active | error
last_test_at, last_sync_at
settings      JSON (vd last_test_message)
created_at, updated_at
```

### 3.2 Bảng SyncCore thêm cột scope (migration `002_sync_scope`)

| Bảng | Thay đổi | Lý do |
|---|---|---|
| `sync_settings` | + `scope_type`, `scope_id`; unique đổi từ `(platform)` → `(platform, scope_type, scope_id)` | Mỗi scope 1 dòng cờ/options riêng |
| `sync_jobs` | + `scope_type`, `scope_id`; index `(scope_type, scope_id)` | Job là đơn vị mang scope xuyên suốt |
| `sync_mappings` | + `scope_type`, `scope_id`; unique widening tương ứng | External-id namespace tách theo scope (1 Nhanh id có thể map nhiều local id) |
| `sync_records` | **không đổi** | Record thuộc 1 job; job đã mang scope → không nhân đôi cột, ledger giữ append-only |

Migration lives at `framework/presto/SyncCore/migrations/002_sync_scope.php`
(có `down()` khôi phục index/unique cũ) — được discover qua
`Application::moduleMigrationPaths()` chạy bằng `./vendor/bin/witals migrate`.

### 3.3 Dòng dữ liệu credentials

```
global scope :  config nhanh-sync.sync.*  ──► NhanhSettings (singleton)
                                                    │
account scope:  nhanh_connections (row, encrypted) ─┼──► NhanhSettings::forScope()
                sync_settings (row, credentials    │      chỉ flags/options/resources
                  bị CẠCH TRỐN — chỉ options)  ───┘      + overlay credential từ connection
```

- `sync_settings` của account **không bao giờ** chứa App ID / token.
- Account không có connection hợp lệ → `RuntimeException('Chưa kết nối Nhanh.vn cho tài khoản này.')`.

## 4. Scope "đi" như thếไหน — 3 kênh

```
              ┌──────────────────────┐
 BookPress    │  NhanhAccountCtrl    │  scope = SyncScope::account(auth user_id)
 controller   └──────────┬───────────┘
                        ▼
              NhanhConnectionService.startSync(scope, …)
                        │  (1) options['scope'] = scope.toArray()
                        │      options['business_id'] = connection.bizId
                        ▼
   ┌── Kênh 1: cột DB ──► sync_jobs.scope_type/scope_id      (persist)
   │── Kênh 2: options ──► queue payload chỉ serialize jobId ;
   │                       SyncEngine::run() rehydrate từ cột DB
   │── Kênh 3: đối tượng► SyncScope được truyền tay vào
   │                       connector/pusher/pusher/observer
   ▼
 SyncEngine::run()
   ├── settings = SyncSettingsRepository.get(platform, …, scope)   ← scoped
   ├── businessId = options.business_id ?? settings.credential()   ← partition
   ├── JobObserver(..., businessId, scope)                         ← mapping namespace
   └── connector->runInbound(resource, options, settings, observer)
           │
           ▼
   NhanhConnector  ── puller->setScope(scope) / scope từ options
                   ── resolveLocalId(..., scope) để tra local id đúng phân vùng
```

Lưu ý trọng điểm:

- **Queue payload chỉ mang `jobId`** — scope được rehydrate từ cột DB lúc `run()`,
  tránh stale scope khi đổi quyền giữa lúc enqueue và lúc chạy.
- `PlatformConnectorInterface::resolveLocalId()` nhận `?SyncScope $scope = null`
  (tham số optional → các connector khác không cần sửa).
- `SyncAdminController`, webhook **không đổi**: truyền `null` = global. Import Nhanh chạy qua queue (`bookowl-queue` / `SyncEngine::dispatch` -> `RunSyncJob`) — không có đường import trực tiếp bằng CLI/process riêng.

## 5. Luồng BookPress (per-account)

```
Dashboard SPA  #/bookpress-nhanh  (bundle: public/assets/modules/BookPress/)
      │  fetch /bookpress/api/nhanh/*
      ▼
NhanhAccountController (BookPress)          ← routes đăng TRƯỚC /bookpress/{siteId}
      │  scope từ auth token user_id; 401 nếu chưa đăng nhập
      ▼
NhanhConnectionService (NhanhDataConnector)
      ├── GET/POST/DELETE  /connection      ├── POST /connection/test
      ├── GET              /resources       ├── POST /sync
      └── GET /jobs, /jobs/{id}, POST /jobs/{id}/cancel
```

Mapping lỗi trong controller:

| Exception | HTTP |
|---|---|
| chưa đăng nhập | 401 |
| `InvalidArgumentException` (thiếu field, resource không hợp lệ…) | 400 |
| `RuntimeException` ("Chưa kết nối Nhanh.vn…") | 409 |
| `Throwable` khác | 500 |

Response shape: `{ success: true, data: … }` / `{ success: false, error: "…" }`.
`connection` trong response **không bao giờ** chứa `access_token` (chỉ `access_token_set: bool`).

## 6. Mã hóa token

- `SecretVault` — libsodium `sodium_crypto_secretbox`, format `enc:v1:<base64(nonce.cipher)>`.
- Key: `PW_ENCRYPTION_KEY` → `APP_KEY` → file tự sinh `storage/app/secret.key` (sha256 → 32 bytes).
- `decrypt()` đọc được plaintext cũ (không prefix) → migration data cũ không vỡ.
- Giải mã thất bại → trả `''` (fail-safe, không ném exception ra runtime path).

## 7. Quy tắc thiết kế khi mở rộng

1. **Không bao giờ** đọc credential trực tiếp từ config trong code có scope —
   luôn qua `NhanhSettings` (global) hoặc `NhanhSettings::forScope()` (account).
2. Repository nhận `?SyncScope` — `null` = global. Giữ nguyên chữ ký cũ khi thêm method.
3. Account scope **không fallback**: thiếu connection → throw, không dùng token site-wide.
4. Đặt `business_id` vào `options` của job khi enqueue (BookPress làm vậy) để
   `JobObserver` partition mapping đúng ngay cả khi settings đổi sau đó.
5. Bảng mới muốn scoping → tự thêm cột + unique widen trong migration của module.

## 8. BookPress sub-site system (kết thúc phase BookPress)

BookPress là hệ thống sub-site cho cửa hàng sách: mỗi cửa hàng đăng ký tài khoản, tạo sub-site
(`/bookpress/<site_id>`), cấu hình Nhanh.vn và quản lý catalog/giao diện qua dashboard tại
`/bookpress/<site_id>/dashboard`.

### 8.1 Mô hình dữ liệu (migration `006_bookpress_catalog` + `008_unified_products_bow_products`)

BookPress có catalog SỰ RIÊNG, 100% độc lập với BookCatalog (`pw_product_masters`):

- `pw_products` (bảng unified — chính là `pw_bookpress_products` cũ, do
  `008_unified_products_bow_products` tạo; `006` không tạo bảng products
  nữa): source `manual`|`nhanh`, `external_ref` (id Nhanh.vn khi import),
  `store_id`/`subsite_id` cho phân vùng; ownership join `pw_bookpress_subsites.owner_id`.
- `pw_bookpress_categories`: danh mục tự do, `system_category_id` nullable để liên kết hệ thống sau.
- `pw_bookpress_tags`: tag tự do, `system_tag_id` nullable.
- `pw_product_categories`, `pw_product_tags`: pivot many-to-many (unified từ `008`; `006` vẫn tạo pivot legacy làm fallback).

Mỗi hàng mang `business_id` (tenant) + `subsite_id` (sub-site) — truy vấn đều được scope rigid
theo cặp này, không bao giờ lẫn giữa các cửa hàng.

### 8.2 Import Nhanh.vn → catalog BookPress

`CatalogImportService` pull products từ Nhanh.vn bằng **credential của chủ cửa hàng**
(`NhanhSettings::forScope(account(user_id))` — fail-fast nếu chưa kết nối, không fallback site-wide)
và ghi thẳng vào `pw_products` với `source='nhanh'`, `external_ref` = id Nhanh.vn.
Re-import upsert theo `external_ref` (không trùng dữ liệu).

### 8.3 Site dashboard `/bookpress/{siteId}/dashboard`

- Dùng **cùng SPA bundle** với `/dashboard` (`public/assets/dashboard`) — không phân mảnh front-end.
- Controller `SiteDashboardController` render shell HTML như `SpaController::serveNewDashboard`,
  inject `window.__BOOKPRESS_SITE__` (siteId, apiUrl, store, subsite, storefrontUrl) +
  `window.__INITIAL_DASHBOARD_STATE__` (context = `bookpress`).
- **Phân quyền hoàn toàn ở backend**: phải đăng nhập (401 nếu không), phải là `stores.owner_id`
  của sub-site (403 nếu không), sub-site tồn tại (404 nếu không).

### 8.4 Owner-scoped APIs (tất cả backend logic)

Route `{prefix}/api/{siteId}/…` đăng ký TRƯỚC catch-all `/bookpress/{siteId}` (mà Nhanh API
`/bookpress/api/nhanh/*` đăng ký trước cả 두). Mọi endpoint kiểm tra auth → resolve sub-site
→ so sánh `stores.owner_id === auth user_id` qua `AbstractSiteController::authorize()`:

| Controller | Endpoints |
|---|---|
| `SiteCatalogController` | products CRUD, categories (flat + tree), tags, import Nhanh |
| `SiteSettingsController` | site info (GET/PUT), vouchers CRUD |
| `SiteLayoutController` | GET/PUT layout per `{pageType}` (home/catalog/vouchers/about) |
| `NhanhAccountController` | connection CRUD/test, resources, sync, jobs (per-account) |

Response shape: `{success: true, data: …}` / `{success: false, error: …}`. Lỗi: 401/400/403/404/405/409/500.
`access_token` **không bao giờ** được trả về client.

### 8.5 Gutenberg site editor per sub-site

- `BookPressContextLoader` inject `ThemeRepositoryInterface` và build `ContextType` bao gồm
  `$subsiteId` (ví dụ `bookpress_cheephub_home`) → layout lưu tại
  `storage/contexts/bookpress_{subsiteId}_{pageType}/layout.html` (per-subsite, không global).
- `SiteLayoutController` đọc/ghi layout Gutenberg (regions of blocks) cho một sub-site + page type.
- Front-end: màn hình `bookpress-layout` trong dashboard SPA, tái dùng block editor của
  `vendor/prestoworld/gutenberg-core` qua `PrestoWorld\Modules\ContextBuilder\Gutenberg\GutenbergIntegration`.
- Import đã sửa: `PrestoWorld\Modules\ContextBuilder\Gutenberg\GutenbergIntegration` (không phải
  `PrestoWorld\Gutenberg\GutenbergIntegration` không tồn tại).

### 8.6 Known bugs fixed (phase BookPress)

- `GET /bookpress` class-string action without `__invoke` → route bị xóa (không còn emit FQCN as HTML).
- `BookPressRouteRegistrar` (asset route `/bookpress/assets/{path}`) vẫn là dead code — không đăng ký, assets được phục vụ bởi nginx / static handler.
- `SubsiteController::fetchCatalogProducts` `owner_id` filter bây giờ được ghi vào catalog riêng (`pw_products` — ownership scope qua join `pw_bookpress_subsites.owner_id`) thay vì đọc BookCatalog qua cột không tồn tại.

---

Xem thêm:
- `modules/NhanhDataConnector/MODULE_USAGE.md` — cách dùng service/puller/adapter.
- `modules/BookPress/MODULE_USAGE.md` — cách dùng BookPress catalog/dashboard/editor.
- `docs/module-guide.md` — quy ước module chung.
