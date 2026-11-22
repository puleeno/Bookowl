# Trang Đơn hàng (`/orders`)

Tài liệu mô tả trang đơn hàng phía người dùng cuối: nguồn dữ liệu, cách lọc theo
user đang đăng nhập, các trạng thái, và cách mở rộng.

## 1. Tổng quan

- **Route:** `GET /orders` — `routes/web.php`
- **Controller:** `App\Http\Controllers\OrderController`
- **Read model:** `App\Services\Frontend\OrderDataProvider`
- **View:** `resources/views/frontend/pages/orders.php` (render qua `BookowlView`)

Trang hiển thị **đơn hàng của chính user đang đăng nhập**, không phân biệt
user mua ở site nào (BookOwl, BookPress sub-site, POS, Shopee/TikTok/Lazada đã
đồng bộ về `bow_orders`). Nếu user có mua trên platform thì đơn hàng sẽ xuất
hiện ở đây.

## 2. Lấy user đang đăng nhập

`OrderController::index()` lấy `user_id` theo thứ tự:

1. `auth_user()` (AuthContext token) — khi request đi qua auth middleware.
2. Fallback đọc cookie `token` trực tiếp (giống `AbstractSiteController`):
   `TokenStorageInterface::load($tokenId)->getPayload()['user_id']`.

Nếu không xác định được user (`user_id` rỗng) → **không lọc**, tức là danh sách
rỗng/demo (không lộ đơn của người khác).

## 3. Lọc đơn hàng theo user

`OrderDataProvider::fetchOrders(?string $userId)`:

- Lọc `bow_orders` theo điều kiện:
  - `customer_id = {userId}` **HOẶC**
  - `customer_mobile = {phone của user}` (lấy từ `bow_users.phone`).
- Sắp xếp `created_at DESC`, giới hạn `RECENT_LIMIT = 500` đơn gần nhất.
- Nếu bảng `bow_orders` không tồn tại → fallback `demoOrders()` (để trang không
  trống khi mới cài).

> Lưu ý: với đơn đồng bộ từ Nhanh.vn/external, `customer_id` thường rỗng nhưng
> `customer_mobile` được map từ `shippingAddress.mobile`, nên so khớp theo SĐT
> giúp đơn external vẫn hiện đúng cho user.

## 4. Map dữ liệu (view shape)

`OrderDataProvider::mapOrder()` sinh các field hiển thị:

| Field | Nguồn | Ghi chú |
|---|---|---|
| `code` | `bow_orders.code` | Mã đơn. Với đơn external (Nhanh, Shopee...) đây là mã gốc từ sàn. |
| `status` / `statusLabel` / `statusTone` | `bow_orders.status` | Nhãn + màu theo `LABELS`/`TONES`. |
| `sourceLabel` | `bow_orders.source` | VD: Website, BookPress, Cửa hàng, Shopee... |
| `createdLabel` | `created_at` | Format ngày. |
| `items` / `itemCount` | `bow_orders.items` (JSON) | Decode qua `OrderDataProvider::decodeItems`. |
| `subtotal` / `shippingFee` / `discountTotal` / `total` | các cột tương ứng | `total` fallback = subtotal + ship - discount. |
| `customerName` | `customer_name` | |

### Trạng thái (status vocabulary)

`draft`, `pending`, `confirmed`, `processing`, `shipped`, `delivered`,
`cancelled`, `returned`, `refunded`.

- Nhóm cho summary/filter: `delivered`, `cancelled` (gồm returned/refunded),
  còn lại là `active`.

## 5. Filter & phân trang

- Query params: `?status=all|active|delivered|cancelled`, `?page=N`.
- `PAGE_SIZE = 10` đơn/trang.
- Summary hiển thị: tổng, active, delivered, cancelled.

## 6. Liên quan

- **BookPress dashboard orders:** `bookpress-orders` — danh sách đơn của site
  BookPress đang truy cập, dùng chung UI `ShopOrdersPage` (React).
- **Chi tiết đơn:** `/dashboard/order-detail?order={id}` và
  `/bookpress/{siteId}/dashboard/bookpress-order-detail?order={id}`.
- **Đồng bộ đơn Nhanh:** `modules/NhanhDataConnector/Sync/OrderPuller.php`.
- **Mã đơn hiển thị (BookPress):** đơn external giữ mã gốc; đơn nội bộ sinh
  `ORD-<ymd>-<random>` (xem `SiteCatalogController::generateDisplayId`).

## 7. Mở rộng

- Muốn thêm nguồn đơn mới: bổ sung nhãn vào `OrderDataProvider::SOURCES`.
- Muốn thêm trạng thái: cập nhật `LABELS`, `TONES`, `FILTERS`, và
  `groupStatic()`.
- Muốn đổi tiêu chí "đơn của tôi": chỉnh `fetchOrders()` (và `userPhone()` nếu
  cần thêm email/ID khác).