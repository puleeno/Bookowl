# Nhanh.vn → BookPress: Pipeline Import Catalog (Sản phẩm + Danh mục)

> Tài liệu mô tả luồng import dữ liệu Nhanh.vn vào subsite BookPress:
> chuẩn hoá — kiểm tra — ghi catalog, lớp reference bên thứ 3, payload theo
> phiên bản kèm thời gian đồng bộ, và chính sách khóa sản phẩm lỗi.

---

## 1. Tổng quan

Mọi bản ghi đi qua pipeline chuẩn hoá trước khi ghi DB — **không import raw**:

```
Nhanh.vn API
   │  fetchProducts / fetchProductCategories / fetchInternalCategories
   ▼
┌──────────── Pull ────────────┐
│  paginated fetch (page/next) │
└──────────────┬───────────────┘
               ▼
┌────────── Normalize ─────────┐   CatalogNormalizer
│  trim/giãn whitespace, coerce│   (chỉ shape, không "sửa" giá trị sai)
│  giá/tồn → int, ảnh, status  │
└──────────────┬───────────────┘
               ▼
┌────────── Validate ──────────┐   CatalogValidator
│  rules kinh doanh (mục 3)    │   → [] = hợp lệ
│  → {field: [messages]}       │   → lỗi = khóa (mục 4)
└──────────────┬───────────────┘
               ▼
┌────────── Map + Write ───────┐   ProductRepository::save()
│  upsert bow_products         │   + syncCategories (nếu có danh mục)
│  + reference/payload layer   │   bow_sync_mappings + payload versions
└──────────────────────────────┘
```

Danh mục import **trước** sản phẩm, theo **2 pass** (mục 5) để link cha–con
và link sản phẩm → danh mục luôn phân giải trên tập local đầy đủ.

Điểm vào: `POST /bookpress/api/{siteId}/catalog/import` →
`CatalogImportService::importProducts(scope, businessId, storeId, subsiteId, options)`.

| Option | Mặc định | Ý nghĩa |
|---|---|---|
| `page_size` | từ Nhanh settings | Số bản ghi mỗi trang (≤100) |
| `max_pages` | 20 | Giới hạn trang sản phẩm |
| `max_category_pages` | 20 | Giới hạn trang danh mục |
| `categories` | `true` | `false` = bỏ qua pull danh mục **và** không đụng link danh mục của sản phẩm |
| `updated_at_from` | — | Lọc sản phẩm thay đổi từ thời điểm (unix) |

### 1.1 API tham chiếu — `POST /bookpress/api/{siteId}/catalog/import`

`{siteId}` = subsite id (vd. `cheephub`). Xác thực session Bookowl;
scope = `account:<userId>` (không bao giờ dùng credential site-wide).

**Request** (JSON, cả `options` optional):

```json
{
  "options": {
    "page_size": 100,
    "max_pages": 20,
    "max_category_pages": 20,
    "categories": true,
    "updated_at_from": 1796000000
  }
}
```

Body rỗng `{}` hoặc thiếu `options` → chạy với mặc định.

**Response `201`:**

```json
{
  "success": true,
  "data": {
    "created": 12,
    "updated": 88,
    "total": 100,
    "versions": 100,
    "locked": 3,
    "categories": { "created": 5, "updated": 10, "versions": 15, "linked": 97 }
  }
}
```

| Field | Ý nghĩa |
|---|---|
| `created` / `updated` | Sản phẩm mới / đã có (upsert) |
| `total` | `created + updated` |
| `versions` | Số payload version đã ghi (mỗi sp 1 version — [mục 6.2](#62-payload-version--bow_sync_payload_versions-migration-003-synccore)) |
| `locked` | Sp **vẫn insert** nhưng bị khóa vì lỗi validation (mục 4) |
| `categories` | Tóm tắt pull danh mục: `created`/`updated`/`versions`/`linked` (sp được link) |

**Mã lỗi:**

| Status | `error` | Khi nào |
|---|---|---|
| `401` | Chưa đăng nhập | Không có session |
| `403` / `404` | — | Site không thuộc user / đường dẫn sai |
| `409` | `Chưa kết nối Nhanh.vn cho tài khoản này.` | Owner chưa có scoped connection (`NhanhSettings::forScope` ném — **không fallback site-wide**) |
| `500` | message exception | Lỗi nội bộ / Nhanh API |

Controller: `SiteCatalogController::import()`
(`modules/BookPress/Controllers/Http/SiteCatalogController.php`),
route đăng ký trong `modules/BookPress/Module.php` —
`POST …/{siteId}/catalog/import`.

---

## 2. Normalizer — `CatalogNormalizer`

Chỉ **shape & coerce**, không âm thầm sửa giá trị nghiệp vụ sai (giá âm giữ
nguyên để validator bắt — lỗi phải được thấy, không được che).

| Nhanh field | Canonical | Quy tắc |
|---|---|---|
| `id` | `external_ref` | Bắt buộc (bỏ qua bản ghi thiếu) |
| `name` | `name` | trim + gộp whitespace + bỏ control char; dài ≤500 |
| `code` | `sku` | trim; ≤100 |
| `description` | `description` | trim; ≤60000 |
| `prices.retail` | `price` | số → `int` (round); thiếu/rác → `null` (validator bắt); âm **giữ nguyên** |
| `prices.sale` | `sale_price` | như trên; thiếu → `null` (không lỗi) |
| `inventory.remain`/`available` | `stock` | số → `int`; thiếu → `0`; âm giữ nguyên |
| `status` (1=Active, 2=Inactive) hoặc `active` (bool) | `active` | `active` bool thắng nếu có; thiếu → `true` |
| `images.avatar` + `images.others` (hoặc `image` + `images[]` phẳng) | `image`, `images[]` | ảnh đại diện đứng đầu; bỏ URL rác + trùng; ≤10 |
| `categoryId` | `category_refs[]` | → `nhanh:<id>` |
| `internalCategoryId` | `category_refs[]` | → `nhanh_int:<id>` |

## 3. Validator — `CatalogValidator`

Trả `{field: [thông điệp lỗi]}` (tiếng Việt, lưu trên sản phẩm). Rỗng = hợp lệ.

| Rule | Điều kiện | Lỗi |
|---|---|---|
| Tên bắt buộc | `name === ''` sau normalize | `name` |
| Giá bán lẻ | `price === null` (thiếu/không phải số) hoặc `price <= 0` | `price` |
| Giá khuyến mãi | `sale_price < 0` hoặc `sale_price > price` (khi price>0) | `sale_price` |
| Tồn kho | `stock < 0` | `stock` |

Không lỗi: thiếu SKU, thiếu ảnh (ảnh rác chỉ bị loại khỏi danh sách), giá
khuyến mãi bằng giá bán.

## 4. Chính sách khóa sản phẩm lỗi (lock)

> **Chính sách**: *"Cứ cho insert vào database, nhưng quản lý trạng thái —
> không cho publish, không cho mua bán. Locked đến khi fix lại qua ai_audit
> hoặc manual_audit."*

Sản phẩm lỗi validation **vẫn được ghi** nhưng ở trạng thái khóa:

| Cột | Giá trị khi khóa | Ý nghĩa |
|---|---|---|
| `is_active` | `false` | Không hiển thị/bán |
| `status` | `'locked'` | Trạng thái riêng của bản ghi khóa |
| `ai_audit` | `false` | Chờ audit AI |
| `manual_audit` | `false` | Chờ/hoặc con người can thiệp |
| `validation_errors` | `{field: [messages]}` JSON | Lý do khóa — để người sửa biết lỗi gì |

Semantics giống BookCatalog (`008_audit_flags`):
**`ai_audit=false AND manual_audit=false` = pending audit**;
`manual_audit=true` = người sửa trực tiếp, loại khỏi AI.

**Đường mở khóa:**

1. **Re-import hợp lệ** — lần pull sau validate qua → `is_active` theo Nhanh,
   `status='active'/'inactive'`, `ai_audit=true`, `validation_errors=null`.
   (Tự động, không cần can thiệp tay.)
2. **manual_audit** — người sửa sửa dữ liệu tay rồi bấm **Đánh dấu đã sửa**
   ở màn hình kiểm duyệt (unlock API set `manual_audit=true` + bật trạng
   thái) — xem [bookpress-product-audit.md](bookpress-product-audit.md).

Sản phẩm hợp lệ khi import: `ai_audit=true` (đã qua validation của pipeline),
`manual_audit=false`. Sản phẩm tay tạo mặc định `0/0` (pending, như BookCatalog).

Cột `ai_audit`, `manual_audit`, `validation_errors` thêm vào `bow_products` bởi
migration `2026_11_07_000002_bow_products_audit_flags`.

## 5. Danh mục — import 2 pass

- **Namespace external_id** (không đụng surrogate `bp_cat_*`):
  - danh mục sản phẩm → `nhanh:<id>` (`CatalogNormalizer::CATEGORY_PREFIX`)
  - danh mục nội bộ → `nhanh_int:<id>` (`INTERNAL_CATEGORY_PREFIX`)
- **Pass 1** — upsert mọi node (không có `parent_id`, vì cha có thể chưa tồn
  tại trong feed); mapping + payload version cho từng node (`resource='category'`).
- **Pass 2** — với node có `parentId`: nếu cha có trong tập vừa pull **hoặc**
  tìm thấy trong DB (`findById`) → set `parent_id`; không thì node thành root.
  → Thứ tự feed cha đứng sau con **không quan trọng**.
- **Link sản phẩm**: `category_refs` của sản phẩm giao với tập local đã import
  → `ProductRepository::syncCategories()` (pivot
  `bow_product_categories` — bảng pivot unified, cột `category_id` = external
  id dạng `nhanh:<id>`). Khi `categories=false`, link **không bị đụng tới**.

Map field danh mục: `name` (rỗng → `Danh mục <id>`), `image`, `content`→
`description`, `order`→`sort_order`, `status` 1/2 → `is_active`, `payload` =
raw item.

## 6. Reference bên thứ 3 + Payload theo phiên bản

### 6.1 Reference — `bow_sync_mappings` (bảng có sẵn)

Mỗi bản ghi Nhanh ↔ local: `(platform='nhanh', scope, resource, external_id)
↔ local_id (row id)`, unique theo scope. Ghi qua
`SyncMappingRepository::upsert()` ở **mỗi lần import** (sản phẩm +
danh mục).

### 6.2 Payload version — `bow_sync_payload_versions` (migration 003 SyncCore)

| Cột | Ghi chú |
|---|---|
| `mapping_id` | FK logic → `bow_sync_mappings` (1 reference → N phiên bản) |
| `platform/scope/resource/external_id` | Denormalised — stats/export không cần join, sống sót khi mapping bị xóa |
| `version` | Tăng +1 mỗi lần sync cùng reference (UNIQUE với key trên) |
| `payload` | JSON raw đúng như nhận từ Nhanh (`NULL` sau khi archive) |
| `synced_at` | Thời điểm đồng bộ — **khóa xử lý & thống kê** |
| `expires_at` | `synced_at + 90 ngày` |
| `status` | `active` → `archived` |
| `archived_at`, `archive_ref` | Thời điểm + tham chiếu bản backup |

Chính sách version: **mỗi sync 1 version** (đủ dữ liệu thống kê theo
`synced_at`).

Repository: `SyncPayloadVersionRepository` —
`record()` (append version), `findExpired()`, `markArchived()`,
`findBetween(from, to)` (xử lý theo khoảng `synced_at`), `stats()`
(tổng/active/archived/pending + first/last `synced_at`).

## 7. Lưu trữ khi hết hạn 90 ngày (sheet backup)

Tóm tắt (chi tiết đầy đủ → **[sync-payload-retention.md](sync-payload-retention.md)**):

- Mỗi sync ghi 1 payload version với `expires_at = synced_at + 90 ngày`;
  cron hằng ngày:

  ```bash
  php witals sync:archive-expired              # lô mặc định 500 dòng
  php witals sync:archive-expired --limit=1000
  php witals sync:archive-expired --dry-run    # chỉ báo số dòng đến hạn
  ```

- Flow (`PayloadArchiveService`): `findExpired` → ghi sheet backup
  **TRƯỚC** → mới `markArchived` (`status='archived'`, `payload=NULL`).
  Ghi backup thất bại → exception, **không dòng nào bị đánh dấu** → retry
  lần sau. Sheet là bản backup của record.
- Backend qua `SheetArchiveInterface` (`config/sync.php` → env
  `SYNC_SHEET_ARCHIVE` / `SYNC_SHEET_ARCHIVE_URL`):
  - **CSV (mặc định)**: `CsvSheetArchive` —
    `storage/archive/sync-payloads-YYYY-MM-DD.csv`, ref `csv:<file>#L<a>-L<b>`;
  - **Google Sheets**: `GoogleSheetsArchive` — POST batch JSON
    `{archived_at, columns, rows}` (rows dùng chung `CsvSheetArchive::toRow()`)
    tới Apps Script web app, ref lấy từ response `{"ref": "<sheet!range>"}`;
    thiếu URL → `SyncCore\Module` fallback CSV nên archive không bao giờ dừng.
- Deploy Apps Script, cấu hình env, cron runbook, thống kê, test,
  troubleshooting: xem [sync-payload-retention.md](sync-payload-retention.md)
  (mục 6–12).

## 8. UI kiểm duyệt — Dashboard SPA (`bookpress-audit`)

Tóm tắt (chi tiết đầy đủ → **[bookpress-product-audit.md](bookpress-product-audit.md)**):

- Màn hình **"Kiểm duyệt sản phẩm"** trong Seller Center
  (`#/bookpress-audit`, icon Shield): tabs `locked`/`pending`/`all`, cột
  lỗi `validation_errors`, nút **Đánh dấu đã sửa** + panel `force` khi 409.
- API **account-scoped** (không có `{siteId}`):
  - `GET /bookpress/api/audit/products?state=locked|pending|all&page=&per_page=&site=&keyword=`
  - `POST /bookpress/api/audit/products/{id}/unlock` — body
    `{force?: bool, activate?: bool}`; **re-validate** dữ liệu hiện tại bằng
    `CatalogValidator`: còn lỗi → **409** + `validation_errors` (không đổi DB);
    `force=true` → bỏ qua; đạt → `manual_audit=true`, `validation_errors=null`,
    `status='active'` (`activate=false` → `inactive`).
- Quyền: 401 nếu chưa đăng nhập; ownership JOIN trong query
  (`stores.owner_id` = user) — sp người khác → **404**; không có root bypass.
- Code: `ProductAuditController` + `ProductRepository::searchForOwner()`
  (`applyState()`), `Module::registerAuditRoutes()`,
  `modules/BookPress/src/BookPressAuditScreen.tsx` (build:
  `cd modules/BookPress && npm run build`).
- Semantics trạng thái (`ai_audit`/`manual_audit`) và re-import ghi đè
  thao tác tay: xem [bookpress-product-audit.md](bookpress-product-audit.md)
  (mục 2–5).

## 9. Kiểm thử

| Suite | Trạng thái |
|---|---|
| BookPress (81 tests) | Xanh — gồm lock flow, category 2-pass, reference/payload, normalizer/validator unit, audit API (9 test: scope/401/405/404, re-validate 409, force, activate) |
| SyncCore `tests/Unit/SyncCore` (45 tests) | Xanh — gồm archive flow (happy/dry-run/failure retry), CSV ref, stats, GoogleSheetsArchive (injected transport) |
| Full suite | 751 tests — 75 errors + 3 failures **cùng tồn tại từ trước** (không phải của thay đổi này) |

Chạy riêng:

```bash
vendor/bin/phpunit --testsuite BookPress
vendor/bin/phpunit tests/Unit/SyncCore/
```

## 10. Còn lại / tiếp theo

1. **Credentials Nhanh.vn** (App ID / Business ID / Access Token) — tạo
   connection scope `account:<userId>` (SecretVault) rồi chạy import thật,
   verify tại `/bookpress/cheephub`.
2. **Deploy Apps Script** + đặt `SYNC_SHEET_ARCHIVE_URL` và bật cron
   `sync:archive-expired` hằng ngày — hướng dẫn:
   [sync-payload-retention.md](sync-payload-retention.md) (mục 7–9).
3. (Tùy chọn) AI audit cho BookPress — dùng `ai_audit` như BookCatalog
   (`AiAuditService`) để duyệt tự động thay cho re-import.
