# OwlPress

OwlPress là module phân phối đa kênh (single-instance), thuộc sở hữu/quản trị bởi **root**. Tất cả người dùng, kể cả khách vãng lai (guest), đều có thể truy cập storefront công khai. 

## Khác biệt so với BookPress

| Khía cạnh | BookPress | OwlPress |
|---|---|---|
| Kiểu | Multi-tenant (nhiều subsite) | Single-instance (chỉ 1 OwlPress duy nhất) |
| Phân quyền | Chủ store sở hữu subsite tương ứng | Root quản trị; mọi người đều truy cập được storefront |
| Định tuyến công khai | `/bookpress/{siteId}/...` | `/owlpress/...` (không có `siteId`) |
| Nguồn dữ liệu sản phẩm | Chủ yếu catalog riêng của BookPress (`pw_owlpress_products`/`pw_bookpress_products`) theo subsite | Lấy **toàn bộ** từ BookCatalog master (`pw_product_masters` + variants/options) làm nguồn chính. Theo mô hình "master + slave/attribute", dữ liệu dạng slave (trước đây là sản phẩm con/riêng) được biểu diễn như thuộc tính của master data, tích hợp với **WarehousePricing** |
| Bảng dữ liệu | Cần bảng subsite/store/domain/voucher/catalog riêng | Thiết kế đơn giản hoá cho single-instance; không bắt buộc phải có bảng `owlpress_subsites` để phục vụ route công khai (route resolver có fallback mặc định) |

## Cấu trúc

```
modules/OwlPress/
├── Config/owlpress.php
├── ContextLoader/OwlPressContextLoader.php  # SSR + Gutenberg layout
├── Controllers/Http/                       # Routes/controllers (single-instance)
├── Headless/OwlPressProvider.php
├── Migrations/                             # owlpress_* migrations (tùy nhu cầu)
├── Models/, Contracts/, Service/, Storage/, Support/
├── Views/Routes/template-canvas.php
└── Module.php
```

## Định tuyến

- Công khai: `GET /owlpress`, `GET /owlpress/`, `GET /owlpress/{pageType}`, `GET /owlpress/{pageType}/{slug}`, `GET /owlpress/product/{sku}`
- Tài nguyên tĩnh: `GET /owlpress/assets/{path}`
- Admin/Dashboard (chỉ root): `/owlpress/dashboard`, `/owlpress/site-editor`, `/owlpress/layout/...`, API `/owlpress/api/*`, kết nối Nhanh.vn `/owlpress/api/nhanh/*`

Cấu hình qua `config/owlpress.php` hoặc env: `OWLPRESS_ROUTE_PREFIX`, `OWLPRESS_HEADLESS_BUSINESS_ID`, `OWLPRESS_THEME_DEFAULT`, v.v.

## Nguồn dữ liệu (quan trọng)

- **Master product**: lấy từ `BookCatalog` (`PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface`) - toàn bộ sản phẩm theo business.
- **Slave/thuộc tính**: các biến thể (variant/option) và thuộc tính (attributes) được xử lý theo mô hình master+slave, kết hợp với `WarehousePricing` để xác định giá/tổ hợp thuộc tính.
- **Catalog import/Nhanh**: vẫn hỗ trợ thông qua các service/controller giống BookPress nhưng áp dụng cho single-instance.

## Quyền truy cập

- **Công khai**: mọi người dùng, kể cả guest, đều có thể xem storefront `/owlpress`.
- **Quản trị/Root**: chỉ người dùng có role `root` (hoặc `administrator` với user_login `root`) mới được truy cập dashboard/admin của OwlPress.

## Lưu ý triển khai

- Không yêu cầu `siteId` trong URL công khai.
- `RouteResolverRepository` có fallback trả về cấu hình mặc định cho `owlpress` nếu không tìm thấy bảng `owlpress_subsites` (hoặc không cần bảng đó).
- Module được đăng ký và có thể hoạt động mà không cần chạy migration `owlpress_subsites` bắt buộc cho route công khai.
