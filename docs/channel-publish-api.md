# Channel Publish API — BookPress ↔ Tuyco / Oreka

> Tài liệu chi tiết cho `ChannelPublishController`: API lấy danh sách sách chưa đăng lên nền tảng (`pending`) và đánh dấu đã đăng thành công (`published`). Dùng cho tích hợp Tuyco → Oreka (và các kênh khác).

---

## 1. Tổng quan & mục đích

BookPress sub-site là một cửa hàng trực tuyến độc lập. Tuyco (hay bất kỳ hệ thống uplader nào) cần:

1. **Lấy danh sách sách chưa đăng** lên một nền tảng kênh (ví dụ Oreka) để biết upload cuốn nào;
2. **Đánh dấu sách đã đăng thành công** → hệ thống loại sách ra khỏi hàng chờ các lần sau, đồng thời lưu ID sản phẩm + URL trên kênh để tra cứu sau này.

Tất cả hoạt động **scoped theo một BookPress sub-site cụ thể** (`{siteId}` trong URL) và yêu cầu **đăng nhập + quyền sở hữu** (chỉ owner của sub-site hoặc root được gọi).

---

## 2. Kiến trúc & phạm vi

| Thành phần | Đường dẫn | Vai trò |
|---|---|---|
| Controller | `modules/BookPress/Controllers/Http/ChannelPublishController.php` | Dispatch GET/POST, auth/ownership, present response |
| Repo channel sản phẩm | `ChannelProductRepositoryInterface` | `find()`, `save()` — bảng `channel_products` |
| Repo sách chính | `ProductMasterRepositoryInterface` | `find()` — chi tiết sách (tác giả, ảnh bìa, …) |
| Repo sách BookPress | `ProductRepositoryInterface` | `search()` — danh sách sách trong sub-site catalog |
| Sub-site resolver | `SiteContextResolver` | Giải quyết `siteId` → `business_id`, `store_id`, `owner_id` |

### Phạm vi dữ liệu

- Mọi thao tác đều nằm trong **một `business_id`** (được suy ra từ `siteId` qua `SiteContextResolver`).
- Sách được tìm trong `bow_products` của sub-site đó (`subsite_id = {siteId}`).
- Channel sản phẩm được lưu theo `(business_id, channel, external_id)`.

---

## 3. API tham chiếu

Base path: `/bookpress/api/{siteId}/channel`

Xác thực bằng session cookie (giống các API BookPress khác), route được đăng ký trong `routes/api.php`:
```php
$router->get('/bookpress/api/{siteId}/channel/pending', [ChannelPublishController::class, 'handle']);
$router->post('/bookpress/api/{siteId}/channel/published', [ChannelPublishController::class, 'handle']);
```

---

### 3.1 `GET /bookpress/api/{siteId}/channel/pending`

Trả về danh sách sách **chưa đăng** lên nền tảng `$platform`.

**Tham số query:**

| Param | Kiểu | Bắt buộc | Mặc định | Mô tả |
|---|---|---|---|---|
| `platform` | string | **Có** | — | Mã kênh (ví dụ: `oreka`, `shopee`) |
| `keyword` | string | Không | `""` | Tìm trong tên / SKU / mô tả sách |
| `page` | int | Không | `1` | Trang (≥ 1) |
| `per_page` | int | Không | `50` | Số dòng/trang (1–100) |

**Logic:**

1. Lấy `channel_products` của `channel = $platform` trong `business_id` hiện tại.
2. Lọc bỏ những `external_id` đã `publish_status = 'published'`.
3. Truy vấn `bow_products` qua `ProductRepository::search()` theo `subsite_id = {siteId}` + `keyword`.
4. Loại trừ sách đã published trên kênh này.
5. Kèm theo thông tin `product_masters` qua `ProductMasterRepository::find()`.

**Response 200:**

```json
{
  "success": true,
  "data": {
    "platform": "oreka",
    "site_id": "bookowl",
    "business_id": "biz-1",
    "subsite_id": "bookowl",
    "items": [
      {
        "external_id": "master_abc123",
        "name": "Nghĩ giàu làm giàu",
        "sku": "SKU-001",
        "price": 150000,
        "stock": 10,
        "subsite_id": "bookowl",
        "master": {
          "external_id": "master_abc123",
          "title": "Nghĩ giàu làm giàu",
          "authors": [...],
          "cover_image": "https://…/cover.jpg",
          "isbn13": "978-604-1-…",
          "publisher": "NXB …"
        },
        "platform": "oreka",
        "not_published_on": "oreka"
      }
    ],
    "total": 1,
    "page": 1,
    "per_page": 50
  }
}
```

**Mã lỗi:**

| Status | Khi nào |
|---|---|
| `400` | Thiếu tham số `platform` |
| `401` | Chưa đăng nhập |
| `403` | Không phải owner của sub-site (hoặc không phải root) |
| `404` | Sub-site `{siteId}` không tồn tại |
| `405` | Không phải `GET` |
| `500` | Lỗi nội bộ (message kèm trong `error`) |

**Ví dụ cURL:**

```bash
curl -X GET "https://bookowl.org/bookpress/api/bookowl/channel/pending?platform=oreka&page=1&per_page=20" \
  -b "token=<token_id>"
```

---

### 3.2 `POST /bookpress/api/{siteId}/channel/published`

Đánh dấu một sách đã đăng lên nền tảng thành công. Tuyco gọi sau khi upload lên Oreka xong.

**Request Body (JSON):**

| Field | Kiểu | Bắt buộc | Mô tả |
|---|---|---|---|
| `external_id` | string | **Có** | External ID của sách trong BookPress catalog |
| `platform` | string | **Có** | Mã kênh (ví dụ: `oreka`) |
| `channel_product_id` | string | Không | ID sản phẩm trên kênh (Oreka product ID) |
| `channel_url` | string | Không | URL sản phẩm trên kênh |
| `sku` | string | Không | SKU của sách (để tra cứu) |

**Logic:**

1. Tìm `channel_product` hiện có qua `ChannelProductRepositoryInterface::find(businessId, externalId)`.
2. Nếu chưa có → tạo mới; nếu có → cập nhật (upsert).
3. Set các cột: `publish_status = 'published'`, `published_at = now()`, `channel_product_id`, `channel_url`, plus `payload.marked_by = 'tuyco'`.
4. Lưu qua `ChannelProductRepositoryInterface::save(businessId, data)`.

**Response 200:**

```json
{
  "success": true,
  "data": {
    "external_id": "master_abc123",
    "platform": "oreka",
    "publish_status": "published",
    "published_at": 1733155200
  }
}
```

**Mã lỗi:**

| Status | Khi nào |
|---|---|
| `400` | Thiếu `external_id` hoặc `platform` |
| `401` | Chưa đăng nhập |
| `403` | Không phải owner của sub-site (hoặc không phải root) |
| `404` | Sub-site `{siteId}` không tồn tại |
| `405` | Không phải `POST` |
| `500` | Lỗi nội bộ |

**Ví dụ cURL:**

```bash
curl -X POST "https://bookowl.org/bookpress/api/bookowl/channel/published" \
  -H "Content-Type: application/json" \
  -b "token=<token_id>" \
  -d '{
    "external_id": "master_abc123",
    "platform": "oreka",
    "channel_product_id": "oreka-prod-456",
    "channel_url": "https://oreka.com/products/456",
    "sku": "SKU-001"
  }'
```

---

## 4. Luồng hoạt động với Tuyco

```
Tuyco (Oreka uploader)
    │
    ├─► GET /bookpress/api/bookowl/channel/pending?platform=oreka
    │       ← Danh sách sách chưa publish (external_id, name, sku, …)
    │
    ├─► Upload từng sách lên Oreka (lấy Oreka product ID + URL)
    │
    └─► POST /bookpress/api/bookowl/channel/published
            Body: { external_id, platform: "oreka",
                    channel_product_id, channel_url, sku }
            ← Đánh dấu published, lưu ID/URL kênh
```

Sau khi `published`, sách sẽ bị **loại khỏi** danh sách `pending` ở lần gọi tiếp theo (vì `publish_status = 'published'`).

---

## 5. Quyền truy cập & bảo mật

Kế thừa từ `AbstractSiteController::authorize()`:

1. **Auth:** Đọc `auth_user()` hoặc token cookie → lấy `user_id`. Thiếu → `401`.  
   ModuleRouter bypasses AuthMiddleware, nên controller tự fallback đọc token cookie nếu `auth_user()` null.
2. **Sub-site resolution:** `SiteContextResolver::resolve($siteId)` → `business_id`, `store_id`, `owner_id`. Không tìm thấy → `404`.
3. **Ownership:** `owner_id === user_id` hoặc root user (`BookPressAccess::isRootUser()`) → được phép. Ngược lại → `403`.

Không có endpoint nào cho phép sửa dữ liệu sản phẩm — chỉ thay đổi trạng thái publish trên kênh.

---

## 6. Triển khai kỹ thuật (cho developer)

| File | Vai trò |
|---|---|
| `modules/BookPress/Controllers/Http/ChannelPublishController.php` | Dispatch + `listPending()` / `markPublished()` |
| `modules/BookPress/Contracts/ChannelProductRepositoryInterface.php` | `find()`, `save()` |
| `modules/BookPress/Contracts/ProductMasterRepositoryInterface.php` | `find()` |
| `modules/BookPress/Contracts/ProductRepositoryInterface.php` | `search()` |
| `modules/BookPress/Service/SiteContextResolver.php` | `resolve($siteId)` → business/owner |
| `modules/BookPress/Module.php` | Route đăng ký trong `routes/api.php` |
| `routes/api.php` | Hai route channel (xem mục 3) |

### Yêu cầu DI container

Cần bind các interface sau trong container (thường qua `Module::bindRepositories()` của module BookCatalog/BookPress):

- `ChannelProductRepositoryInterface`
- `ProductMasterRepositoryInterface`
- `ProductRepositoryInterface`

Nếu chưa có, controller sẽ ném `RuntimeException` khi resolve.

### Invalidation cache routes

Module tự xóa `storage/framework/cache/routes.php` khi boot. Nếu route trả `404` sau khi thêm, hãy xóa file cache này rồi restart.

---

## 7. Kiểm thử

### Smoke test (không cần đăng nhập — chỉ kiểm tra route đăng ký & auth guard):

```bash
# GET pending thiếu platform → 400 (sau khi auth) hoặc 401 (chưa auth)
curl -i http://localhost:8081/bookpress/api/bookowl/channel/pending
# → 401 {"success":false,"error":"Vui lòng đăng nhập…"}

# POST published thiếu external_id → 400 (sau khi auth) hoặc 401
curl -i -X POST http://localhost:8081/bookpress/api/bookowl/channel/published \
  -H "Content-Type: application/json" -d '{"platform":"oreka"}'
# → 401 {"success":false,"error":"Vui lòng đăng nhập…"}
```

### Test full (có đăng nhập):

```bash
# 1. Lấy sách chưa publish trên Oreka
curl -s "https://bookowl.org/bookpress/api/bookowl/channel/pending?platform=oreka" \
  -b "token=<token_id>" | jq '.data.items[].external_id'

# 2. Đánh dấu đã publish
curl -s -X POST "https://bookowl.org/bookpress/api/bookowl/channel/published" \
  -H "Content-Type: application/json" -b "token=<token_id>" \
  -d '{"external_id":"master_abc123","platform":"oreka",
      "channel_product_id":"op-456","channel_url":"https://oreka.com/p/456"}' | jq
```

---

## 8. Troubleshooting

| Triệu chứng | Nguyên nhân / Cách xử lý |
|---|---|
| `401` dù đã đăng nhập | Session cookie khác domain/path; gọi cùng origin với `credentials: 'same-origin'` |
| `400` "Tham số platform là bắt buộc" | Thiếu query `?platform=oreka` |
| `403` Bạn không có quyền quản lý sub-site này | Token không phải owner của `{siteId}` (kiểm tra `stores.owner_id`) |
| Route trả `404` thay vì controller | Route chưa đăng ký — xóa `storage/framework/cache/routes.php` rồi restart |
| Sách vẫn xuất hiện trong `pending` sau khi gọi `published` | Kiểm tra `publish_status` đã `'published'` chưa; xem log lỗi DB |
| `published_at` = 0 | Controller set `time()` — kiểm tra DB có cột `published_at` không |

---

## 9. Mở rộng

- **Thêm kênh mới:** Chỉ cần gọi với `platform` mới (ví dụ `shopee`, `tiktok`) — không cần thay đổi code.
- **Lọc theo trạng thái khác:** Hiện `pending` chỉ loại trừ `publish_status = 'published'`. Có thể mở rộng filter `status` (`active`, `inactive`, …) trong `listPending()`.
- **Batch mark published:** Có thể mở rộng body để nhận mảng `external_id` và lưu cùng lúc.
