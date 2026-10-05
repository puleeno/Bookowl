# Bookowl — Tính Năng Người Bán (Seller Center)

> Seller Center là khu vực quản lý bán hàng, base route `/seller`, khung render server-side (`bookowl/seller-nav`) + island theo từng mục.
> Điều kiện truy cập: vai trò hiện tại có capability `seller.access` trong `bow_role_caps`.

> **Ranh giới repo:** toàn bộ Seller Center nằm ở repo riêng **`BookowlDashboard`** (block theme Witals + islands TypeScript). Module `bookowl-trade` trong `packages/bookowl` chỉ cung cấp **contract + JSON API** (`api/bookowl/seller/*`), tuyệt đối không chứa view hay template. Xem `specs/architecture.md` §1.1.

> **Tham chiếu parity:** mã nguồn tham chiếu `SellerCenterPage.tsx` có **10 tab**, **không có thư viện chart**, **không có chart widget**, **không có bộ chọn khoảng thời gian**, và **không có skeleton/loading**. Ba tab `promotions`, `events`, `stats` trong tham chiếu chỉ là placeholder "sắp ra mắt". Spec này bám theo đúng thực tế đó — không tự thêm biểu đồ.

---

## 1. Tổng quan Seller Center

| # | Tab id | Nhãn (tiếng Việt) | Route | Icon | Mức | Island | Nội dung |
|---|---|---|---|---|---|---|---|
| 1 | `overview` | Tổng Quan | `/seller` | `LayoutDashboard` | `island` | `bow-dashboard` | Metric cards + ô hành động |
| 2 | `orders` | Quản Lý Đơn Hàng | `/seller/orders` | `ShoppingBag` | `island` | `bow-orders` | Vòng đời đơn, giữ, gộp |
| 3 | `inventory` | Quản Lý Kho | `/seller/inventory` | `Boxes` | `island` | `bow-inventory` | Tồn kho bán lẻ |
| 4 | `bulk_inventory` | Nhập Kho Theo Tấn | `/seller/inventory/tons` | `Scale` | `island` | `bow-inventory` | Lô hàng cân (kg/tấn) |
| 5 | `add_book` | Đăng Sách Mới | `/seller/dang-sach` | `UploadCloud` | `island` | `bow-book-form` | Tạo listing + bài viết |
| 6 | `messages` | Tin Nhắn Đa Kênh SNS | `/seller/inbox` | `MessageSquare` | `live` | `bow-inbox` | Chat đa kênh + đơn nháp |
| 7 | `bookpress` | BookPress Domain | `/seller/bookpress` | `Globe` | `island` | `bow-press` | Cấu hình subsite, tên miền |
| 8 | `promotions` | Combo & Voucher | `/seller/promotions` | `Gift` | `ssr` | — | Placeholder (không có chức năng) |
| 9 | `events` | Sự Kiện & Hội Sách | `/seller/events` | `Calendar` | `ssr` | — | Placeholder (không có chức năng) |
| 10 | `stats` | Thống Kê Doanh Thu | `/seller/stats` | `BarChart2` | `ssr` | — | Placeholder (không có chức năng) |

Layout: header có ô tìm kiếm toàn cục (`placeholder="Tìm kiếm kho sách, ISBN, SKU, tác giả..."`, điều hướng `/seller?q=` → `bow-orders`/`bow-inventory`), sidebar trái gồm 10 mục trên. Mỗi mục có `id="seller-sidebar-{tab}"` để test và deep-link.

Badge sidebar (thứ tự ưu tiên khi có nhiều):

| Mục | Badge |
|---|---|
| `orders` | `{n_on_hold} giữ` nếu có đơn `on_hold` · `{n_draft} nháp` nếu có đơn `draft` · không badge nếu rỗng |
| `inventory` | `count = ` tổng số đầu sách trong kho |
| `bulk_inventory` | Tổng khối lượng nhập chưa xử lý, định dạng `12.8 Tấn` |
| `messages` | `{n_unread} mới` nếu có tin chưa đọc, ngược lại `SNS` |
| `bookpress` | `Sub-site` |
| `stats` / `promotions` / `events` | Không badge |

Ngoài badge, sidebar hiển thị `count` nhỏ ở góc phải cho `orders` (tổng đơn) và `inventory` (tổng đầu sách).

Điều hướng giữa các mục là SSR thuần (đổi URL), giữ đúng nguyên tắc: mọi mục đều xem được khi JavaScript chưa tải xong.

---

## 2. Dashboard (tab `overview`) — `⬛` `bow-dashboard`

### 2.1 Khối tiêu đề
- Tiêu đề: `Tổng Quan Hoạt Động Bán Hàng Sub-site`
- Phụ đề: `Số liệu kinh doanh thời gian thực tại Nhà Sách Phương Nam & BookPress Sub-site`
- Ba nút hành động (điều hướng sang tab tương ứng):
  - `Quản Lý Đơn Hàng ({orders.length})` → tab `orders`
  - `Đăng Sách Mới` → tab `add_book`
  - `Hộp Thư SNS ({unreadMessagesCount})` → tab `messages`

### 2.2 Bốn thẻ số liệu

Grid `2 cột / 4 cột` responsive. Mỗi thẻ: nhãn · icon bo góc · giá trị lớn (`tabular-nums`) · phụ chú thích.

| Nhãn | Icon / màu | Giá trị | Nguồn dữ liệu | Phụ chú thích |
|---|---|---|---|---|
| Doanh Thu Tháng | `TrendingUp` / emerald | `18.450.000đ` | Tổng `delivered` trong tháng hiện tại | `↑ 12.5% so với tháng trước` — tính từ `bow_order_items` tháng trước |
| Sách Đã Bán | `ShoppingBag` / blue | `{n} cuốn` | `SUM(quantity)` của đơn `delivered` | `{n} đơn hoàn tất` |
| Kho Sản Phẩm | `Boxes` / indigo | `{n} đầu sách` | Số dòng `bow_inventory` còn hiệu lực | Vị trí kệ lấy từ cấu hình seller, không hardcode |
| Tin Nhắn Đa Kênh | `MessageSquare` / amber | `{n} hội thoại` | `COUNT` từ `bow_conversations` của seller | `{n} tin chưa đọc` |

> Trong mã nguồn tham chiếu, `18.450.000đ`, `248 cuốn`, `32 đơn hoàn tất` và chuỗi `Kệ A1 - D3` đang là **số liệu hardcode**. Bookowl thay bằng truy vấn thật; vị trí kệ đọc từ dữ liệu cấu hình, không để chuỗi tĩnh trong template.

### 2.3 Bốn thẻ hành động

| Thẻ | Nhãn tag | Nội dung | Điều hướng |
|---|---|---|---|
| Gradient amber→orange | `Bookowl Drafts` | `Quản Lý Đơn Hàng` — `{n_draft} đơn nháp chờ confirm`, nếu không có thì `{n} đơn từ Sàn Bookowl, BookPress & SNS` | `orders` |
| Gradient blue→indigo | `Omnichannel SNS` | `Tin Nhắn Đa Kênh SNS` — `Đồng bộ chat Facebook, Instagram, TikTok, Zalo, Shopee...` | `messages` |
| Nền trắng, viền emerald | `Active SSL` | `BookPress Custom Domain` — tên miền riêng đang dùng | `bookpress` |
| Nền trắng, viền blue | `{n} mặt hàng` | `Kiểm Kê Kho Hàng` — `In tem mã vạch, xuất Excel và đồng bộ kho các sàn TMĐT` | `inventory` |

### 2.4 Render
Shell (header, sidebar, khối tiêu đề, bốn thẻ số liệu) render **server-side**. Số liệu và badge nạp qua `GET /api/bookowl/seller/dashboard` trả JSON, island `bow-dashboard` đổ các node `data-bow-metric="revenue|sold|stock|conversations"` và các badge sidebar. Không vẽ biểu đồ, không có thư viện chart, không có bộ chọn khoảng thời thời gian — khớp với tham chiếu.

### 2.5 Ba tab placeholder (`promotions`, `events`, `stats`)
Giữ nguyên trạng thái của tham chiếu: một card trung tâm nền trắng, icon lớn bo góc, tiêu đề, mô tả, và một nút hành động.

| Tab | Icon | Tiêu đề |
|---|---|---|
| `promotions` | `Gift` | `Chương Trình Khuyến Mãi & Voucher Đa Kênh` |
| `events` | `Calendar` | `Quản Lý Sự Kiện & Hội Sách Định Kỳ` |
| `stats` | `BarChart2` | `Báo Cáo Doanh Thu Bán Hàng & Chuyển Đổi` |

Mô tả chung: `Công cụ hỗ trợ tăng trưởng doanh số đa nền tảng dành riêng cho đối tác Nhà Sách Phương Nam trên Bookowl Seller Center.` — **thay tên đối tác bằng tên seller hiện tại lấy từ session**, không để chuỗi tĩnh.

Nút hành động: `Xem Kho Sách` → tab `inventory`.

> Nâng cấp `stats` thành báo cáo thật là phạm vi **sau MVP**, cần người dùng duyệt. Không tự thêm vào bản port đầu tiên vì sẽ lệch "giống code tham chiếu".

---

## 3. Quản lý đơn hàng — `⬛` `bow-orders`

### 3.1 Nguồn đơn
`pw_post_bw_order.source` lưu `Channel`. Bookowl hỗ trợ **8 kênh**:

| Kênh | Mô tả | Nguồn sự kiện |
|---|---|---|
| `bookowl` | Đặt trực tiếp trên Bookowl | Island checkout |
| `bookpress` | Website cửa hàng riêng | Press storefront |
| `facebook` | Facebook Messenger | `POST /api/bookowl/webhooks/facebook` |
| `instagram` | Instagram Direct | `POST /api/bookowl/webhooks/instagram` |
| `tiktok` | TikTok Shop / Livestream | `POST /api/bookowl/webhooks/tiktok` |
| `zalo` | Zalo OA Doanh Nghiệp | `POST /api/bookowl/webhooks/zalo` |
| `shopee` | Shopee Mall Chat | `POST /api/bookowl/webhooks/shopee` |
| `web` | Live chat website | `POST /api/bookowl/webhooks/web` |

### 3.2 Vòng đời đơn
```
draft → pending → confirmed → shipping → delivered
                          │         │
                          ├──► on_hold ──► pending | confirmed
                          └──► cancelled
```
| `OrderStatus` | Tiếng Việt | Nghĩa |
|---|---|---|
| `draft` | Nháp | Engine AI sinh từ hội thoại, chờ seller xác nhận |
| `pending` | Chờ xử lý | Đã tiếp nhận, chưa xác nhận |
| `confirmed` | Đã xác nhận | Shop xác nhận, chuẩn bị hàng |
| `shipping` | Đang giao | Đã bàn giao shipper |
| `delivered` | Đã giao | Hoàn tất |
| `cancelled` | Đã hủy | Đơn bị hủy |
| `on_hold` | Đang giữ đơn | Tạm giữ theo yêu cầu khách |

Chuyển trạng thái hợp lệ được kiểm tra ở server (`OrderWorkflow::assertTransition()`); chuyểm sai trả `422` kèm trạng thái hiện tại.

### 3.3 Danh sách đơn
`GET /api/bookowl/seller/orders?status=&channel=&q=&page=` trả JSON; island `bow-orders` dựng bảng.
Bộ lọc: trạng thái (chip) · kênh (dropdown) · tìm mã đơn / tên khách · khoảng ngày.

Cột: mã đơn · kênh (badge màu) · khách · số sản phẩm · tổng tiền · trạng thái (chip) · thời gian · thao tác.

Bấm một dòng → island mở **drawer chi tiết** nạp `GET /api/bookowl/seller/orders/{id}`. Drawer chứa: thông tin khách, dòng hàng (có snapshot giá), timeline `bow_order_events`, lịch sử hội thoại liên quan, nút hành động theo trạng thái.

> Server luôn lọc theo seller trong session và kiểm `seller.access`; không nhận `seller_id` từ client. Yêu cầu sai seller trả `403`, không trả `404` để tránh dò id.

### 3.4 Giữ đơn — `POST /api/bookowl/seller/orders/{id}/hold`
```
Nhập: hold_until (ngày giữ đến) · hold_reason · hold_notes
      └─ hold_reason ∈ {chờ_gom_đơn, chờ_lương, hẹn_ngày_lấy, chờ_sách_mới_về, khác}
```
Hiệu ứng — thực hiện trong **cùng transaction** với đổi trạng thái:
1. `status = 'on_hold'`
2. `stock_reserved += locked_stock_count` (khoá tồn kho)
3. Ghi `bow_order_events` type `order_held`
4. `bow_stream_events` channel `seller.{id}` → seller khác không cần nhìn thấy
5. Tin nhắn hệ thống trong hội thoại: "Đơn #… đang được giữ đến {hold_until}"

Khi hết hạn giữ (`bow:orders:expire-hold` cron): tự nhả khoá + chuyển về `pending`, ghi log.

### 3.5 Gộp đơn — `POST /api/bookowl/seller/orders/merge`
Chỉ gộp đơn cùng `customer_phone` + cùng `seller_id` + trạng thái trong `{draft, pending, on_hold}`.
```
1. Chọn đơn cha
2. Gom bow_order_items của các đơn con vào đơn cha (snapshot giá giữ nguyên)
3. Cộng shipping_fee, cộng discount
4. Tính lại total_amount
5. Đánh dấu đơn con: is_merged = 1, merged_into_order_id = <đơn cha>
6. Ghi bw_order_merges
7. Tin nhắn hệ thống order_merged trong hội thoại
```
Không gộp đơn đã `shipping`/`delivered` — server từ chối `409`.

### 3.6 Vận chuyển
Nhập `shipping_carrier` (Giao Hỏa Tống, Giao Nhanh, Viettel Post, GHN, đơn vị khác) + `shipping_code` khi chuyển `confirmed → shipping`. Hiển thị nút tra cướng — chỉ là liên kết tra ngoài, không nhúng SDK.

### 3.7 Xuất hóa đơn
`GET /api/bookowl/seller/orders/{id}/invoice` → HTML hoá đơn tự do, in qua CSS `@media print`. Không tích hợp tổ chức thuế ở MVP; các trường doanh nghiệp lưu ở `bow_stores.contact`. Endpoint này trả HTML (không phải JSON) vì được mở trực tiếp bằng `window.print()` / tab mới.

---

## 4. Chat đơn hàng đa kênh — mức `live`, island `bow-inbox`

### 4.1 Danh sách hội thoại
`GET /api/bookowl/seller/inbox?channel=&q=&unread=` trả JSON; island `bow-inbox` dựng danh sách. Mỗi dòng:
- Badge kênh màu (bảng màu ở `data-models.md` §2)
- Avatar + tên khách + social handle
- Tin nhắn cuối + thời gian
- Badge đỏ `unread_count`
- Tag phân loại (đọc từ `bow_conversations.tags`)

### 4.2 Cửa sổ chat
Island `bow-inbox` giữ 3 phần: danh sách · khung chat · panel thông tin khách.

- Lịch sử tin nhắn: phân biệt `customer` / `seller` / `system`
- **OrderCard nhúng trong chat** — tin nhắn `message_type='order_card'` render card đơn tương tác (Xác nhận / Giao hàng / Giữ đơn). Card này do **server render** (`fragment/bookowl/orders/{id}/card`) rồi đưa vào khung chat, không phải JSON thuần — vì nó dùng chung component với feed.
- Gửi tin nhắn: `POST /api/bookowl/seller/conversations/{id}/messages` → chèn tin mới
- Panel khách: tên, trạng thái online, SĐT, email, địa chỉ, social handle, lịch sử đơn

### 4.3 Realtime
```
StreamNotifier::publish("seller.{$sellerId}", 'message.received', [
    'conversation_id' => 88,
    'preview' => 'Cho em hỏi còn sách…',
    'unread_count' => 3,
])
```
Seller đang mở `/seller/inbox` poll `channels=seller.{id}` → danh sách cập nhật, badge tổng tin nhắn chưa đọc trên nav tăng, âm báo (mặc định tắt).

Tổng chưa đọc: `SELECT SUM(unread_count) FROM bow_conversations WHERE seller_id = :seller`.

### 4.4 Tin nhắn hệ thống
`sender_type='system'`, `order_action_type`:

| `order_action_type` | Sinh ra khi |
|---|---|
| `draft_created` | Engine AI tạo đơn nháp từ hội thoại |
| `order_confirmed` | Seller xác nhận đơn |
| `order_shipping` | Giao cho shipper |
| `order_delivered` | Giao thành công |
| `order_held` | Giữ đơn |
| `order_merged` | Gộp đơn |
| `order_cancelled` | Huỷ đơn |

---

## 5. Đơn nháp tự động — `⬛` (engine quy tắc, không LLM)

### 5.1 Luồng
```
Khách nhắn tin trên bất kỳ kênh nào
   │
   ▼
POST /api/bookowl/webhooks/{channel}        (webhook) hoặc MessageService::append() (nội bộ)
   │
   ▼
IntentClassifier gán intent
   │   intent = place_order ? tiếp : kết thúc
   ▼
EntityExtractor: số lượng · SĐT · email · địa chỉ · tên người nhận
BookMatcher: tên sách trong tin → book_id + score
   │
   ▼
Đủ điều kiện tạo draft?
   ├─ có ≥1 book khớp (score ≥ 0.55) → tạo pw_post_bw_order
   │      status = 'draft'
   │      drafted_by_bookowl = 1
   │      ai_confidence = { book_id: 0.81, customer_phone: 0.94, … }
   │      ai_needs_review = ["customer_address"]
   └─ không → chỉ trả lời bằng template chat, chưa tạo đơn
   │
   ▼
Tin nhắn hệ thống order_action_type = 'draft_created'
   kèm draft_payload = { items[], recipient_name, recipient_phone,
                         recipient_address, subtotal, shipping_fee, total_amount }
   │
   ▼
Seller xem đơn nháp trong inbox
   ├─ Trường confidence ≥ 0.65 (BOW_AI_MIN_CONFIDENCE) → điền sẵn, viền xanh
   ├─ Trường confidence <  0.65 hoặc thiếu     → để trống, viền cam, gắn nhãn "cần xác nhận"
   └─ Nút "Duyệt nháp" → chọn sửa → Xác nhận (draft → confirmed)
```

### 5.2 Trích xuất — giới hạn đã biết
Engine **không** bịa dữ liệu. Mọi trường đều có nguồn rõ:

| Trường | Nguồn | Ví dụ |
|---|---|---|
| `items[].book_id` | `BookMatcher` trên catalog của seller | "sách đắc nhân tâm" → `book_id=128`, score 0.83 |
| `items[].quantity` | `QuantityParser` | "mua 2 cuốn" → `2`; không nói → `1` |
| `customer_phone` | `PhoneExtractor` | "0905123456" → `0.905123456` |
| `customer_address` | `AddressExtractor` + tra `pw_tax_book_city` | "số 12 nguyễn huệ q1" → "12 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh" |
| `recipient_name` | `NameExtractor` | "tôi tên là chị Lan" → "chị Lan" |
| `shipping_fee` | Tra cấu hình seller theo `city_term_id` | Không xác định → để seller tự nhập |

Không trường nào được điền bằng giá trị bịa. Thiếu ⇒ để trống + đánh dấu.

### 5.3 Cải thiện qua phản hồi
Khi seller sửa đơn nháp, `FeedbackStore` ghi `(input_hash, output_hash, corrected_payload)` vào `bow_ai_feedback`. Lệnh `php presto bow:ai:tune` dựa trên dữ liệu này để đề xuất nâng/hạ trọng số rule trong `bow_ai_rules` — đề xuất, **không** tự áp dụng.

### 5.4 Trả lời tự động trong chat
Sau khi trích xuất, `TemplateComposer` sinh câu hợp lý để gửi khách:
- Thiếu thông tin → hỏi đúng một trường, theo thứ tự ưu tiên: tên sách → số lượng → tên → SĐT → địa chỉ
- Đủ thông tin → xác nhận tổng tiền, hỏi khách chốt
- `ResponseGuard` chặn mọi câu hứa hẹn về giá/thời gian giao khi dữ liệu chưa có, và không ghi PII vào log

---

## 6. Quản lý kho — `⬛` `bow-inventory`

### 6.1 Danh sách tồn kho
`GET /api/bookowl/seller/inventory?q=&low=1` trả JSON; island `bow-inventory` dựng bảng.
Cột: ảnh · tên sách · SKU · tình trạng · tồn (`bow_inventory_items.quantity`) · đã khoá (`reserved_quantity`) · khả dụng · giá · cập nhật.

Tham chiếu có hai sub-tab trong nhóm kho: **bán lẻ** (`inventory`) và **nhập theo tấn** (`bulk_inventory`) — route `/seller/inventory` và `/seller/inventory/tons` (§1). Cùng một island `bow-inventory`, khác `data-bow-mode="retail|tons"`.

### 6.2 Nhập / xuất hàng
| Thao tác | Endpoint | Hiệu ứng |
|---|---|---|
| Nhập một mã | `POST /api/bookowl/seller/inventory/adjust` | `quantity += delta`, ghi log |
| Nhập loạt (paste) | `POST /api/bookowl/seller/inventory/bulk` | Parse từng dòng `SKU<TAB>số lượng<TAB>giá`; trả báo cáo dòng lỗi để seller sửa |
| Sửa giá | `PATCH /api/bookowl/seller/inventory/{id}` | Đồng bộ `pw_post_book.price` |
| Xuất sau giao | Tự động | Khi đơn → `delivered`: `stock_total -= locked`, `stock_reserved -= locked` |

Nhập/xuất chỉ đi qua `InventoryService` để giữ invariant: **không bao giờ** để `stock_reserved > stock_total`.

### 6.3 Cảnh báo tồn kho
Dashboard hiển thị sách `available <= 2` (sắp hết) và `= 0` (hết hàng). Ngưỡng cấu hình ở `config/bookowl.php`.

### 6.4 Lô hàng cân (sách cũ mua theo kg)
Bảng `bow_inventory_lots`. Mỗi lô: tên · khối lượng (kg) · giá/kg · tổng tiền · số lượng sách ước tính.
Danh sách lô render server-side; nhập lô mới qua modal trong island `bow-inventory`.

---

## 7. Đăng sách — `⬛` `bow-book-form`

### 7.1 Tạo listing
| Trường | Bắt buộc | Ghi vào |
|---|---|---|
| Tên sách | ✓ | `pw_posts.title` |
| Tác giả | ✓ | `post_book.author_name` |
| ISBN-13 / ISBN-10 | | `post_book.isbn13` / `isbn10` |
| NXB | | term `book_publisher` |
| Số trang | | `post_book.pages` |
| Thể loại | ✓ | term `book_genre` |
| Tình trạng | ✓ | `post_book.condition_slug` |
| Giá bán / giá gốc | ✓ | `post_book.price` / `original_price` |
| Tồn kho | ✓ | `bow_inventory_items.quantity` |
| Ảnh bìa | ✓ | `post_book.cover_attachment` |
| Đoạn trích mẫu | | `post_book.sample_excerpt` |
| Cam kết giao | | `post_book.delivery_time` |
| Mô tả | | `pw_posts.compact_meta.content` |

Submit → `POST /api/bookowl/seller/books` → tạo `pw_posts` + `pw_post_book` + terms + `bow_inventory_items` (+ `pw_post_bw_auction` nếu tích §7.3) trong một transaction, phát event `bookowl.book.created`, đưa vào hàng đợi reindex.

### 7.2 Đăng kèm bài viết
Tùy chọn: tạo luôn `bw_post` với `action_type='buy_direct'` và BookCard trỏ tới sách vừa tạo → hiện ngay trên feed.

### 7.3 Đăng kèm phiên đấu giá
Tùy chọn (checkbox `Tạo thêm phiên đấu giá sách này`, mặc định tắt — khớp tham chiếu). Khi tích, hiện bộ trường §9.1 ngay dưới form, giá khởi điểm mặc định bằng giá bán. Cùng transaction tạo `pw_post_bw_auction`. Không tích ⇒ không tạo phiên.

### 7.4 Đăng từ feed
Từ island soạn bài (`bookowl/post-composer`), seller gắn sách đã có sẵn qua ô tìm kiếm → post có BookCard + CTA "Đặt Ngay".

---

## 8. BookPress — website cửa hàng riêng — `○` + `⚡`

### 8.1 Mô tả
Mỗi seller có một subsite riêng, render bằng pipeline Gutenberg với template `bookowl-press-*.html` — **không** phải modal giả lập. Người mua vào `/{seller_slug}.books.vn` hoặc tên miền riêng, không cần tài khoản Bookowl.

### 8.2 Cấu hình store
`bow_stores`:
| Trường | Ý nghĩa |
|---|---|
| `store_name` | "Nhà Sách Phương Nam" |
| `slug` | `nhasachphuongnam` — dùng cho URL dự phòng `/{slug}` |
| `custom_domain` | `nhasachphuongnambooks.vn` |
| `logo_attachment` / `banner_attachment` | Ảnh |
| `description` | Giới thiệu cửa hàng |
| `primary_color` / `accent_color` | Màu thương hiệu → phát ra CSS variable |
| `contact` (json) | Điện thoại, email, địa chỉ, giờ mở cửa |
| `socials` (json) | Facebook, Instagram, TikTok, Zalo, Shopee |
| `theme_settings` (json) | Bố cục trang chủ, màu khối, số sách hiển thị |
| `status` | `draft` \| `published` |

### 8.3 Phân giải tên miền
`DomainResolver` chạy trước middleware theme:
```
Host → bow_stores.custom_domain (đã xác minh)  → store
     → bow_store_domains.domain                  → store
     → subdomain {slug}.books.vn                 → store
     → cử hàng mặc định / trang 404
```
Store chưa `published` ⇒ chuyển hướng về trang "cửa hàng đang mở sớm" có form đăng ký.

### 8.4 Các trang của subsite
| Template | Nội dung | Mức |
|---|---|---|
| `bookowl-press-home` | Hero (banner, logo, màu thương hiệu), sách nổi bật, sự kiện CLB | `ssr` |
| `bookowl-press-catalog` | Lưới toàn bộ sách + lọc `book_genre`, `book_condition`, khoảng giá | `enhance` |
| `bookowl-press-book` | Trang sách riêng của store | `enhance` |
| `bookowl-press-about` | Giới thiệu, liên hệ, mạng xã hội | `ssr` |

**Nút "Tóm tắt"** xuất hiện ngay trên trang sách của subsite: cùng cơ chế §8.3 ở `features-user.md` — gọi `POST /api/bookowl/ai/summary`, cache 24h, chèn fragment kết quả.

**Mua sách** trên subsite tạo đơn với `source='bookpress'` và mở hội thoại `bookpress` trong Seller Center — tách biệt hoàn toàn với đơn của Bookowl chính.

### 8.5 Tên miền riêng
Seller khai báo tên miền → hệ thống tạo bản ghi `bow_store_domains` với `verified_at = NULL` → hiển thị hướng dẫn cấu hình CNAME về `stores.bookowl.vn` → sau khi xác minh, `DomainResolver` bắt đầu phục vụ. Tài liệu hướng dẫn render từ `theme_settings`, không hardcode trong theme.

---

## 9. Phiên đấu giá — tạo từ form Đăng Sách, quản lý ngoài Seller Center

> **Khác biệt với tham chiếu:** mã nguồn tham chiếu **không có tab đấu giá trong Seller Center**. Đấu giá được tạo từ checkbox `Tạo thêm phiên đấu giá sách này` trong tab `add_book`, và được quản lý ở màn hình `AuctionsView` phía người đọc. Bookowl giữ nguyên mô hình đó; §7.2 mô tả checkbox, `bow-auction` island không nằm trong dashboard.

### 9.1 Tạo phiên (kèm khi đăng sách)
| Trường | Ghi vào | Bắt buộc |
|---|---|---|
| Sách (vừa tạo trong `add_book`) | `post_bw_auction.book_id` | Có |
| Ảnh (nhiều) | attachment | Không |
| Tình trạng | `condition_tag` (mặc định lấy từ form đăng sách) | Có |
| ISBN / NXB | `isbn` / `compact_meta` | Không |
| Giá khởi điểm | `starting_price` | Có |
| Bước giá tối thiểu | `min_bid_step` | Có |
| Giá sàn (tuỳ chọn) | `reserve_price` | Không |
| Thời gian bắt đầu | `starts_at` | Có |
| Thời gian kết thúc | `ends_at` | Có |
| Ghi chú | `seller_note` | Không |

Kiểm tra: `starts_at < ends_at`; `min_bid_step > 0`; `ends_at - starts_at >= 1 giờ`; seller phải sở hữu sách trong catalog.
Status khởi tạo `draft` → publish chuyển `upcoming` → khi tới `starts_at` chuyển `active`.
Nếu không tích checkbox, không tạo `bw_auction`.

### 9.2 Danh sách & theo dõi phiên của seller
Không phải tab Seller Center. Tham chiếu dùng `AuctionsView` ở khu vực người đọc, dữ liệu từ `mockData`. Bookowl đặt ở `/auctions` với island `bow-auction-feed`, lọc `GET /api/bookowl/auctions?status=&mine=1`: sách, giá hiện tại / khởi điểm, số lượt đặt, thời gian còn lại, trạng thái. `mine=1` dùng cho seller xác nhận sách của mình.

### 9.3 Kết thúc & thắng cuộy
`php presto bow:auction:settle` (cron mỗi phút):
1. Khoá phiên `active` có `ends_at <= NOW()` (`FOR UPDATE`)
2. `current_price < reserve_price` ⇒ huỷ phiên (`status='cancelled'`, ghi chú "Không đạt giá sàn")
3. Ngược lại: `status='ended'`, `winner_user_id`, `is_winning = 1` cho bid cao nhất
4. Tạo `pw_post_bw_order` `status='pending'` cho người thắng, khoá tồn kho sách
5. Mở hội thoại `bookowl` + thông báo cho người thắng và seller

---

## 10. Ma trận quyền

| Tính năng | Reader | Seller | Club admin | Admin |
|---|:---:|:---:|:---:|:---:|
| Xem feed, bài viết | ✅ | ✅ | ✅ | ✅ |
| Like, bình luận, chia sẻ | ✅ | ✅ | ✅ | ✅ |
| Mua sách | ✅ | ✅ | ✅ | ✅ |
| Tham gia đấu giá | ✅ | ✅ | ✅ | ✅ |
| Đăng bài viết | ✅ | ✅ | ✅ | ✅ |
| Viết review | ✅ | ✅ | ✅ | ✅ |
| Tạo & quản lý CLB | ❌ | ❌ | ✅ | ✅ |
| Đăng sách bán | ❌ | ✅ | ❌ | ✅ |
| Vào Seller Center | ❌ | ✅ | ❌ | ✅ |
| Quản lý đơn hàng | ❌ | ✅ | ❌ | ✅ |
| Giữ đơn / gộp đơn | ❌ | ✅ | ❌ | ✅ |
| Chat đơn hàng đa kênh | ❌ | ✅ | ❌ | ✅ |
| Quản lý kho, lô cân | ❌ | ✅ | ❌ | ✅ |
| Tạo phiên đấu giá kèm khi đăng sách | ❌ | ✅ | ❌ | ✅ |
| Xem thống kê doanh thu | ❌ | ❌ | ❌ | ❌ |
| Cấu hình BookPress | ❌ | ✅ | ❌ | ✅ |
| Chỉnh trọng số engine AI | ❌ | ❌ | ❌ | ✅ |

Ba tab `promotions`, `events`, `stats` **không có quyền truy cập chức năng** vì chưa có chức năng (§2.5) — route trả template placeholder cho mọi role, ai vào cũng thấy placeholder. Không gán capability giả.

Phân quyền thực thi ở hai lớp: middleware `bow.auth` (xác thực) và `bow.capability:<cap>` (kiểm tra capability từ `bow_role_caps`). Kiểm tra thêm "chỉ được sửa đơn của chính mình" (`seller_id` khớp). Với endpoint `/api/bookowl/seller/*`, phải thêm middleware `bow.seller` kiểm tra `seller.access` trước khi tới controller — controller không tự tra `seller_id` từ request.