# Kiểm duyệt sản phẩm BookPress (Product Audit)

> Tài liệu đầy đủ cho tính năng kiểm duyệt sản phẩm: mô hình trạng thái
> (`ai_audit` / `manual_audit` / `validation_errors`), API đặt `manual_audit`
> + mở khóa, và màn hình **"Kiểm duyệt sản phẩm"** trong Seller Center.
>
> Pipeline import (normalize/validate/lock) xem
> [nhanh-import-pipeline.md](nhanh-import-pipeline.md).

---

## 1. Tổng quan & mục đích

Chính sách của catalog import: **sản phẩm lỗi dữ liệu vẫn được ghi vào DB**
(không bao giờ bị drop), nhưng bị **khóa** — không hiển thị, không bán — cho
đến khi được kiểm duyệt:

> *"Cứ cho insert vào database, nhưng quản lý trạng thái sản phẩm — không cho
> publish, không cho mua bán. Locked đến khi fix lại qua `ai_audit` hoặc
> `manual_audit`."*

Tính năng này cung cấp phần "con người" của chính sách đó:

| Thành phần | Vai trò |
|---|---|
| `GET /bookpress/api/audit/products` | Liệt kê sp đang khóa / chờ kiểm duyệt kèm lỗi dữ liệu |
| `POST /bookpress/api/audit/products/{id}/unlock` | Re-validate → set `manual_audit=true` → mở khóa |
| Màn hình `bookpress-audit` (Seller Center) | UI cho seller xem lỗi + bấm "Đánh dấu đã sửa" |

## 2. Mô hình trạng thái

### 2.1 Cột audit trên `bow_products`

Thêm bởi migration `database/migrations/2026_11_07_000002_bow_products_audit_flags.php`:

| Cột | Kiểu | Mô tả |
|---|---|---|
| `ai_audit` | `TINYINT(1)` default `0` | `1` = đã qua kiểm duyệt tự động (pipeline validation hợp lệ) |
| `manual_audit` | `TINYINT(1)` default `0` | `1` = con người xác nhận trực tiếp (qua unlock API) |
| `validation_errors` | `TEXT NULL` | JSON `{field: [messages]}` — lý do khóa; `NULL` khi sạch |
| `status` | `VARCHAR(32)` | `active` \| `inactive` \| **`locked`** |
| `is_active` | `TINYINT(1)` | `0` với mọi sp khóa |

Semantics giống BookCatalog (`008_audit_flags`):

- **`ai_audit=0 AND manual_audit=0` = pending audit** (chưa ai duyệt);
- `manual_audit=1` = người sửa trực tiếp, **loại khỏi AI audit**.

### 2.2 Tổ hợp trạng thái

| `status` | `is_active` | `ai_audit` | `manual_audit` | `validation_errors` | Ý nghĩa |
|---|---|---|---|---|---|
| `active` | 1 | 1 | 0 | `NULL` | ✅ Import hợp lệ — bán được |
| `active` | 1 | 1 | 1 | `NULL` | ✅ Đã audit lại sau khi sửa tay |
| `active`/`inactive` | 0/1 | 0 | 1 | `NULL` | ✅ Mở khóa bằng tay (unlock API) |
| `active` | 1 | 0 | 0 | `NULL` | ⏳ Tạo tay — chờ audit (pending) |
| **`locked`** | **0** | **0** | **0** | **{…}** | 🔒 Lỗi validation — không bán được |

### 2.3 Sơ đồ chuyển trạng thái

```
                    import HỢP LỆ
   (chưa tồn tại) ────────────────────► active, ai_audit=1, errors=NULL
         │                                    ▲         ▲
         │ import LỖI                         │         │ POST unlock
         ▼                                    │         │  (re-validate
   ┌──────────────────────────┐   re-import   │         │   đạt / force)
   │ locked                   │  hợp lệ ─────┘         │
   │ is_active=0              │                         │
   │ ai_audit=0, manual_audit=0│  re-import LỖI ◄───────┘ (data lại lỗi
   │ validation_errors={…}    │  ──► locked lại          → khóa lại!)
   └──────────────────────────┘
         │
         │ POST unlock (pending rows cũng unlock được — state=all)
         ▼
   active/inactive, manual_audit=1, errors=NULL
```

**Lưu ý quan trọng — re-import ghi đè thao tác tay:** mỗi lần import,
`CatalogImportService::mapNormalized()` luôn ghi `manual_audit=false` theo
kết quả validate (`ai_audit = !locked`). Nghĩa là:

- sp đã unlock bằng tay mà data vẫn ổn → lần re-import sau chuyển sang
  `ai_audit=1` (tự động) — không mất trạng thái duyệt;
- sp đã unlock bằng tay mà **data lại lỗi** → lần re-import sau **khóa lại**.

### 2.4 Hai đường mở khóa

1. **Re-import (ai_audit)** — tự động, không cần can thiệp: pull tiếp theo mà
   validate qua → mở khóa.
2. **Unlock API (manual_audit)** — con người sửa dữ liệu (tay hoặc qua API
   catalog) rồi bấm **Đánh dấu đã sửa** ở UI → re-validate → mở khóa.

## 3. API tham chiếu

Base: `/bookpress/api/audit` — **account-scoped**, không có `{siteId}`.
Xác thực bằng session đăng nhập (cookie, `credentials: same-origin`).

### 3.1 `GET /bookpress/api/audit/products`

**Tham số query:**

| Param | Mặc định | Giá trị | Ý nghĩa |
|---|---|---|---|
| `state` | `locked` | `locked` \| `pending` \| `all` | Hàng đợi cần xem (xem 3.3) |
| `page` | `1` | ≥ 1 | Trang |
| `per_page` | `20` | 1–100 | Số dòng/trang |
| `site` | `""` | subsite_id | Lọc theo sub-site (tùy chọn) |
| `keyword` | `""` | chuỗi | Tìm trong tên / SKU / mô tả |

**Response 200:**

```json
{
  "success": true,
  "data": {
    "items": [
      {
        "id": 42,
        "business_id": "biz-1",
        "external_id": "12345",
        "store_id": "1",
        "subsite_id": "cheephub",
        "source": "nhanh",
        "name": "Sách Hay",
        "sku": "SKU-1",
        "price": 100000,
        "sale_price": null,
        "stock": 5,
        "is_active": false,
        "status": "locked",
        "ai_audit": false,
        "manual_audit": false,
        "validation_errors": {
          "name": ["Tên sản phẩm không được để trống."]
        },
        "error_count": 1,
        "updated_at": 1796851200
      }
    ],
    "total": 1,
    "page": 1,
    "per_page": 20,
    "state": "locked"
  }
}
```

- `validation_errors` đã **decode** thành object (không phải chuỗi JSON);
  `error_count` = tổng số thông điệp (dùng cho badge).
- `ai_audit`/`manual_audit`/`is_active` là boolean; `price`/`stock` là số.
- Các cột khác của `bow_products` được trả kèm nguyên văn (ví dụ `images`,
  `payload` vẫn là chuỗi JSON — UI không dùng tới).

**Mã lỗi:**

| Status | Khi nào |
|---|---|
| `401` | Chưa đăng nhập |
| `405` | Không phải `GET` |
| `404` | Đường dẫn không khớp (`/audit/nope`) |
| `500` | Lỗi nội bộ (message kèm trong `error`) |

### 3.2 `POST /bookpress/api/audit/products/{id}/unlock`

`{id}` là **PK số** của `bow_products` (lấy từ `items[].id`).

**Body (JSON, đều optional):**

| Field | Mặc định | Ý nghĩa |
|---|---|---|
| `force` | `false` | Bỏ qua re-validation ("con người xác nhận là ok") |
| `activate` | `true` | `false` = duyệt xong nhưng giữ `inactive` (không bật bán) |

**Hành vi:** lấy sản phẩm (phải thuộc store của user) → chạy
`CatalogValidator` trên dữ liệu **hiện tại** (`name`, `price`, `sale_price`,
`stock`):

- **còn lỗi** → `409` kèm `validation_errors` (sửa dữ liệu trước, hoặc
  `force=true`);
- **đạt** (hoặc `force`) → ghi: `manual_audit=true`, `validation_errors=null`,
  `status=active|inactive` theo `activate`, `is_active` tương ứng.
  `ai_audit` **không đổi**.

**Response 200 (mở khóa thành công):**

```json
{
  "success": true,
  "data": {
    "product": {
      "id": 42,
      "name": "Sách Hay",
      "status": "active",
      "is_active": true,
      "ai_audit": false,
      "manual_audit": true,
      "validation_errors": null,
      "error_count": 0
    }
  }
}
```

**Response 409 (dữ liệu vẫn còn lỗi):**

```json
{
  "success": false,
  "error": "Dữ liệu sản phẩm vẫn còn lỗi — hãy sửa trước khi mở khóa (hoặc force=true).",
  "validation_errors": {
    "price": ["Giá bán lẻ phải lớn hơn 0."],
    "stock": ["Tồn kho không được là số âm."]
  }
}
```

(409 **không** thay đổi gì trong DB.)

**Mã lỗi khác:**

| Status | Khi nào |
|---|---|
| `401` | Chưa đăng nhập |
| `404` | Không có sản phẩm `{id}` thuộc store của user (gồm cả sp của người khác) |
| `405` | Không phải `POST` |
| `409` | Re-validation còn lỗi (xem trên) hoặc `RuntimeException` |
| `500` | Lỗi nội bộ |

**Ví dụ:**

```bash
# Mở khóa bình thường (re-validate trước)
curl -X POST -H 'Content-Type: application/json' \
  -b 'session=…' \
  https://<domain>/bookpress/api/audit/products/42/unlock

# Duyệt nhưng giữ tắt + bỏ qua lỗi
curl -X POST -H 'Content-Type: application/json' -b 'session=…' \
  -d '{"force": true, "activate": false}' \
  https://<domain>/bookpress/api/audit/products/42/unlock
```

### 3.3 `state` — ba hàng đợi

| Value | Điều kiện SQL | Dùng khi |
|---|---|---|
| `locked` (mặc định) | `status = 'locked'` | Xem sp lỗi import đang bị khóa |
| `pending` | `ai_audit = 0 AND manual_audit = 0` | Hàng đợi chờ duyệt (gồm cả sp tay tạo) |
| `all` | hợp của hai điều kiện trên | Tổng quan |

Giá trị `state` không hợp lệ → fallback về `locked`.
Sp đã audit (`ai_audit=1` hoặc `manual_audit=1`) **không bao giờ** xuất hiện
trừ khi `status='locked'` (tức `all`/`locked`).

## 4. Màn hình UI (Seller Center)

### 4.1 Vị trí

Seller Center → menu **Chức năng (marketing)** → **"Kiểm duyệt sản phẩm"**
(icon Shield, URL `#/bookpress-audit`).

Đăng ký: `Module::registerSiteScreens()` (screen + menu) +
`manifest.json` (`bookpress-audit` → bundle `bookpress-nhanh-screens`) +
`window.__moduleScreens['bookpress-audit']` trong
`modules/BookPress/src/index.tsx`.

### 4.2 Cấu trúc màn hình

```
┌ Kiểm duyệt sản phẩm ────────────────────────────────────────────┐
│ [Đang khóa] [Chờ audit] [Tất cả]     ← tabs, mỗi tab 1 state    │
│ 3 sản phẩm                        [Tải lại]                     │
├─────────────────────────────────────────────────────────────────┤
│ Sản phẩm │ Giá/Tồn │ Lỗi dữ liệu │ Trạng thái │ Cập nhật │ Thao │
│           │         │             │            │          │ tác  │
│ …name    │ 100.000₫│ name: …     │ [Đang khóa]│ …        │[Đánh│
│ SKU · id │ Tồn 5   │ price: …    │            │          │ dấu] │
├─────────────────────────────────────────────────────────────────┤
│                              [← Trước]  1 / 2  [Sau →]          │
└─────────────────────────────────────────────────────────────────┘
```

- **Tabs** — đúng 3 giá trị của `state` (mục 3.3), đổi tab → tải lại từ trang 1.
- **Cột Lỗi** — render `validation_errors` theo từng field, nhãn tiếng Việt
  (Tên sản phẩm / Giá bán lẻ / Giá khuyến mãi / Tồn kho / Mã SKU).
- **Cột Trạng thái** — badge: 🔴 `Đang khóa` / 🟡 `Chờ audit` / 🟢
  `Đã kiểm duyệt (tay)` hoặc `Đã audit`.
- **Phân trang** 20 dòng/trang + nút Tải lại.

### 4.3 Thao tác "Đánh dấu đã sửa"

1. Bấm **Đánh dấu đã sửa** → `POST …/unlock` (không force).
2. Thành công → toast xanh "Đã kiểm duyệt và mở khóa …", hàng rời khỏi
   hàng đợi, bảng tự tải lại.
3. **409** → panel vàng hiện ngay dưới hàng:

   ```
   ⚠ Dữ liệu vẫn còn lỗi — hãy sửa sản phẩm trước khi mở khóa:
     Giá bán lẻ: Giá bán lẻ phải lớn hơn 0.
   [Vẫn mở khóa (bỏ qua lỗi)]  [Đóng]
   ```

   - **Vẫn mở khóa** → gọi lại với `force=true`;
   - **Đóng** → bỏ qua (không thay đổi gì).

Nút disable + "Đang xử lý…" trong khi chờ phản hồi; lỗi chung (mạng, 401,
500) hiện ở alert phía trên.

## 5. Quyền truy cập & bảo mật

- **401** nếu không có session (`auth_user()` rỗng).
- **Ownership enforced trong SQL**: `ProductRepository::searchForOwner()`
  JOIN `bow_bookpress_subsites ON st.id = p.store_id` và lọc
  `st.owner_id = user_id` — client **không** gửi được siteId/ownerId để đọc
  hoặc unlock sp của người khác (unlock của người khác → `404`, không phải
  `403`, để không tiết lộ sự tồn tại).
- Controller **không** có nhánh root-user bypass (khác
  `AbstractSiteController`) — mỗi seller chỉ thấy sp của mình.
- Không có endpoint nào cho phép sửa dữ liệu sản phẩm — unlock chỉ đổi cột
  audit; việc sửa data nằm ở API catalog (`/catalog/products/{id}`) hoặc
  re-import.

## 6. Triển khai kỹ thuật (cho developer)

| File | Vai trò |
|---|---|
| `modules/BookPress/Controllers/Http/ProductAuditController.php` | Dispatch + list/unlock logic + `present()` |
| `modules/BookPress/Storage/BookPress/ProductRepository.php` | `searchForOwner()` (JOIN owner + `applyState()`) |
| `modules/BookPress/Contracts/ProductRepositoryInterface.php` | Khai báo `searchForOwner()` |
| `modules/BookPress/Module.php` | `registerAuditRoutes()` + screen/menu `bookpress-audit` |
| `modules/BookPress/src/BookPressAuditScreen.tsx` | UI screen |
| `modules/BookPress/src/index.tsx` | Đăng ký `window.__moduleScreens` |
| `modules/BookPress/manifest.json` | Map screen → bundle |
| `modules/BookPress/tests/Controllers/Http/ProductAuditControllerTest.php` | 9 test HTTP |

**Mở rộng:**

- *Thêm rule validation* → sửa `CatalogValidator` — áp dụng **cả cho import
  lẫn unlock** (unlock dùng chung class). Thêm test trong
  `CatalogValidatorTest`.
- *Thêm hàng đợi state mới* → thêm nhánh trong
  `ProductRepository::applyState()` + tab tương ứng ở
  `BookPressAuditScreen.tsx` + hằng `STATE_TABS`.
- *Đổi nhãn lỗi UI* → map `FIELD_LABELS` trong `BookPressAuditScreen.tsx`.

**Build UI sau khi sửa:**

```bash
cd modules/BookPress && npm run build   # → public/assets/modules/BookPress/
```

## 7. Kiểm thử

```bash
vendor/bin/phpunit --testsuite BookPress                                                   # 81/81
vendor/bin/phpunit modules/BookPress/tests/Controllers/Http/ProductAuditControllerTest.php  # 9/9
```

| Test | Bao phủ |
|---|---|
| `test_unauthenticated_gets_401` | Chưa đăng nhập → 401 |
| `test_locked_list_is_scoped_to_owned_stores` | Chỉ sp của mình; `validation_errors` decode; `error_count` |
| `test_pending_and_all_states` | `pending`/`all`/fallback `state` |
| `test_other_owner_sees_only_their_products` | Cách ly giữa 2 owner |
| `test_unlock_revalidates_and_unlocks` | 200 + DB state + rời khỏi hàng đợi |
| `test_unlock_of_still_invalid_row_requires_force` | 409 không đổi DB → `force=true` mở được |
| `test_unlock_can_keep_the_product_inactive` | `activate=false` |
| `test_unlock_foreign_or_unknown_product_gets_404` | Sp người khác / id lạ → 404 |
| `test_method_and_path_guards` | 405 / 404 |

Smoke test HTTP (không cần đăng nhập — chỉ kiểm tra route đăng ký):

```bash
curl -i http://localhost:8081/bookpress/api/audit/products
# → 401 {"success":false,"error":"Vui lòng đăng nhập…"}
```

## 8. Troubleshooting

| Triệu chứng | Nguyên nhân / Cách xử lý |
|---|---|
| `401` dù đã đăng nhập | Session cookie khác domain/path; gọi cùng origin với `credentials: 'same-origin'` |
| List luôn rỗng dù có sp lỗi | Sai `state` (mặc định `locked`); sp thuộc store không phải của user (kiểm tra `stores.owner_id`); sp chưa từng import lỗi |
| `409` khi unlock | **Đúng hành vi** — data còn lỗi; sửa data rồi unlock lại, hoặc `force=true` |
| Menu không thấy "Kiểm duyệt sản phẩm" | `php witals cache:clear` rồi reload; chắc `Module::registerSiteScreens()` chạy (boot module) |
| Vào screen thấy loader lỗi / console "not exported" | Bundle cũ → `cd modules/BookPress && npm run build`; kiểm tra `public/assets/modules/BookPress/.vite/manifest.json` |
| Route trả `404` thay vì `401` | Route chưa đăng ký — xóa `storage/framework/cache/routes.php` (Module tự xóa khi boot) rồi restart |
| Muốn sp hiển thị lại sau khi sửa lỗi | Re-import (`POST …/catalog/import`) mở khóa tự động, hoặc unlock API |
