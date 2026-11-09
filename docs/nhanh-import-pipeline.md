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
2. **manual_audit** — người sửa sửa dữ liệu tay rồi set `manual_audit=true`
   + bật trạng thái (UI audit cho BookPress đang để tương lai).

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
  `bow_bookpress_product_categories`, cột `category_id` = external id dạng
  `nhanh:<id>`). Khi `categories=false`, link **không bị đụng tới**.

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

## 7. Lưu trữ khi hết hạn 90 ngày (Google Sheets backup)

Cron hằng ngày:

```bash
php witals sync:archive-expired              # archive lô (mặc định 500 dòng)
php witals sync:archive-expired --limit=1000
php witals sync:archive-expired --dry-run    # chỉ báo số dòng đến hạn
```

Flow (`PayloadArchiveService`):

```
SELECT active WHERE expires_at <= now
  → SheetArchiveInterface::archive(rows)     # ghi backup TRƯỚC
  → UPDATE status='archived', archived_at, archive_ref
  → payload = NULL                           # sheet là bản backup của record
```

- **Thất bại khi ghi backup → exception, không dòng nào bị đánh dấu** →
  lần chạy sau retry.
- `SheetArchiveInterface` (`framework/presto/SyncCore/Domain/Contracts/`):
  - **CSV (mặc định)**: `CsvSheetArchive` — append
    `storage/archive/sync-payloads-YYYY-MM-DD.csv` (thư mục runtime, nằm dưới
    `storage/.gitignore` nên không commit). Ref dạng `csv:<file>#L<a>-L<b>`.
  - **Google Sheets**: `GoogleSheetsArchive` (`framework/presto/SyncCore/Archive/`)
    — POST một batch JSON `{"archived_at", "columns", "rows"}` (rows dùng chung
    `CsvSheetArchive::toRow()` nên cột giống hệt bản CSV) tới Apps Script web
    app; ref lấy từ response `{"ref": "<sheet!range>"}` (body plain-text cũng
    nhận). HTTP lỗi/network → throw → retry lần sau.
- **Cấu hình Google Sheets** (2 env, không đổi code):

  ```env
  SYNC_SHEET_ARCHIVE=PrestoWorld\Core\SyncCore\Archive\GoogleSheetsArchive
  SYNC_SHEET_ARCHIVE_URL=https://script.google.com/macros/s/<DEPLOY_ID>/exec
  ```

  (`config/sync.php` → `sheet_archive` / `sheet_webhook_url`). Thiếu URL thì
  `SyncCore\Module` tự fallback về CSV — archive không bao giờ dừng.
- **Deploy Apps Script** (một lần):
  1. Tạo Google Sheet mới → Extensions → Apps Script, dán:

     ```javascript
     function doPost(e) {
       const body = JSON.parse(e.postData.contents);
       const ss = SpreadsheetApp.getActiveSpreadsheet();
       let sheet = ss.getSheetByName('Sync Payloads') || ss.insertSheet('Sync Payloads');
       const rows = [body.columns].concat(body.rows);
       sheet.getRange(sheet.getLastRow() + 1, 1, rows.length, rows.length[0]).setValues(rows);
       const range = sheet.getName() + '!A' + (sheet.getLastRow() - rows.length + 2);
       return ContentService.createTextOutput(JSON.stringify({ ref: range }))
         .setMimeType(ContentService.MimeType.JSON);
     }
     ```

  2. Deploy → New deployment → **Web app** → Execute as *Me*, access
     *Anyone* → copy URL `/exec` vào `SYNC_SHEET_ARCHIVE_URL`.
  3. Kiểm tra: `php witals sync:archive-expired --dry-run` rồi chạy thật.
- **Cron hằng ngày** (server):

  ```cron
  0 3 * * *  cd /path/to/bookowl.org && php witals sync:archive-expired >> storage/logs/sync-archive.log 2>&1
  ```

- Sau khi backup xong: **payload xóa khỏi DB** (chỉ còn metadata + archive_ref).

## 8. UI kiểm duyệt — Dashboard SPA (`bookpress-audit`)

Màn hình **"Kiểm duyệt sản phẩm"** trong Seller Center: liệt kê sp đang khóa /
chờ audit, xem `validation_errors`, nút **Đánh dấu đã sửa** (set
`manual_audit` + mở khóa).

### 8.1 API (account-scoped, không cần siteId)

| Method | Đường dẫn | Ý nghĩa |
|---|---|---|
| `GET` | `/bookpress/api/audit/products?state=locked\|pending\|all&page=&per_page=&site=&keyword=` | Danh sách; `state` mặc định `locked` |
| `POST` | `/bookpress/api/audit/products/{id}/unlock` | Body `{force?: bool, activate?: bool}` |

- Quyền: đăng nhập + chỉ sp thuộc store mà `stores.owner_id` = user (join trong
  query — không tin client gửi siteId).
- `state`: `locked` = `status='locked'`; `pending` = `ai_audit=0 AND
  manual_audit=0`; `all` = hợp của hai loại.
- Unlock **re-validate** dữ liệu hiện tại bằng `CatalogValidator`:
  - còn lỗi → **409** + `validation_errors` (sửa dữ liệu trước);
  - `force=true` → bỏ qua lỗi (con người xác nhận là ok);
  - đạt → `manual_audit=true`, `validation_errors=null`, `status='active'`
    (`activate=false` → `inactive` nhưng vẫn unlock).
- Controller: `modules/BookPress/Controllers/Http/ProductAuditController.php`;
  routes đăng ký trong `Module::registerAuditRoutes()`; query:
  `ProductRepository::searchForOwner()`.

### 8.2 Screen SPA

- Component: `modules/BookPress/src/BookPressAuditScreen.tsx` (inline styles
  như các screen BookPress khác), đăng ký
  `window.__moduleScreens['bookpress-audit']` trong `src/index.tsx`.
- Backend: `Module::registerSiteScreens()` thêm screen + menu
  (`#/bookpress-audit`, icon Shield); `manifest.json` map
  `"bookpress-audit": "bookpress-nhanh-screens"` (bundle IIFE dùng chung).
- Build sau khi sửa UI:

  ```bash
  cd modules/BookPress && npm run build   # → public/assets/modules/BookPress/
  ```

## 9. Kiểm thử

| Suite | Trạng thái |
|---|---|
| BookPress (81 tests) | Xanh — gồm lock flow, category 2-pass, reference/payload, normalizer/validator unit, audit API (9 test: scope/401/405/404, re-validate 409, force, activate) |
| SyncCore `tests/Unit/SyncCore` (45 tests) | Xanh — gồm archive flow (happy/dry-run/failure retry), CSV ref, stats, GoogleSheetsArchive (injected transport) |
| Full suite | 737 tests — 75 errors + 3 failures **cùng tồn tại từ trước** (không phải của thay đổi này) |

Chạy riêng:

```bash
vendor/bin/phpunit --testsuite BookPress
vendor/bin/phpunit tests/Unit/SyncCore/
```

## 10. Còn lại / tiếp theo

1. **Credentials Nhanh.vn** (App ID / Business ID / Access Token) — tạo
   connection scope `account:<userId>` (SecretVault) rồi chạy import thật,
   verify tại `/bookpress/cheephub`.
2. **Deploy Apps Script** + đặt `SYNC_SHEET_ARCHIVE_URL` (mục 7) và bật cron
   `sync:archive-expired` hằng ngày.
3. (Tùy chọn) AI audit cho BookPress — dùng `ai_audit` như BookCatalog
   (`AiAuditService`) để duyệt tự động thay cho re-import.
