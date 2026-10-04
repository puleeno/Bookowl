# Bookowl — Tính Năng Người Bán (Seller Center)

> Seller Center là khu vực quản lý bán hàng, route cơ sở `/seller`, khung render server-side (`bookowl/seller-nav`) + island theo từng mục.
> Điều kiện truy cập: vai trò hiện tại có capability `seller.access` trong `bow_role_caps`.

---

## 1. Tổng quan Seller Center

| Mục | Route | Mức | Island | Nội dung |
|---|---|---|---|---|
| Dashboard | `/seller` | `island` | `bow-dashboard` | Doanh thu, đơn, hiệu suất |
| Đơn hàng | `/seller/orders` | `island` | `bow-orders` | Quản lý vòng đời đơn |
| Kho hàng | `/seller/inventory` | `island` | `bow-inventory` | Tồn kho, nhập/xuất, lô cân |
| Hộp thư | `/seller/inbox` | `live` | `bow-inbox` | Chat đa kênh + đơn nháp |
| Đăng sách | `/seller/dang-sach` | `island` | `bow-book-form` | Tạo/sửa listing |
| Đấu giá | `/seller/dau-gia` | `island` | `bow-auction-form` | Tạo & quản lý phiên |
| BookPress | `/seller/bookpress` | `island` | `bow-press` | Cấu hình subsite |

Điều hướng giữa các mục là SSR thuần (đổi URL), giữ đúng nguyên tắc: mọi mục đều xem được khi JavaScript chưa tải xong.

---

## 2. Dashboard — `⬛` `bow-dashboard`

### 2.1 Số liệu
| Nhóm | Chỉ số |
|---|---|
| Doanh thu | Hôm nay · 7 ngày · 30 ngày (chỉ tính `delivered`) |
| Đơn hàng | Mới (`pending`) · đang xử lý · đã giao · hủy |
| Tin nhắn | Tổng chưa đọc theo từng kênh |
| Kho | Sắp hết (`available <= 2`) · hết hàng |
| Đấu giá | Phiên đang mở · lượt đặt giá hôm nay |

### 2.2 Biểu đồ
- Doanh thu theo ngày (sparkline 30 điểm)
- Cơ cấu doanh thu theo kênh — `Channel` enum, `GROUP BY source`
- Top sách bán chạy — `TOP 10` theo `SUM(quantity)` trong `bow_order_items`

### 2.3 Render
Shell (tiêu đề, khoảng thời gian chọn) render server-side; số liệu nạp qua `GET /fragment/bookowl/seller/dashboard?range=7d` trả HTML (biểu đồ vẽ bằng CSS/SVG inline — không thêm thư viện chart).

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
Fragment `GET /fragment/bookowl/seller/orders?status=&channel=&q=&page=` trả HTML bảng.
Bộ lọc: trạng thái (chip) · kênh (dropdown) · tìm mã đơn / tên khách · khoảng ngày.

Cột: mã đơn · kênh (badge màu) · khách · số sản phẩm · tổng tiền · trạng thái (chip) · thời gian · thao tác.

Bấm một dòng → island mở **drawer chi tiết** nạp fragment `GET /fragment/bookowl/seller/orders/{id}`. Drawer chứa: thông tin khách, dòng hàng (có snapshot giá), timeline `bow_order_events`, lịch sử hội thoại liên quan, nút hành động theo trạng thái.

### 3.4 Giữ đơn — `POST /api/bookowl/orders/{id}/hold`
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

### 3.5 Gộp đơn — `POST /api/bookowl/orders/merge`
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
`GET /fragment/bookowl/seller/orders/{id}/invoice` → HTML hoá đơn tự do, in qua CSS `@media print`. Không tích hợp tổ chức thuế ở MVP; các trường doanh nghiệp lưu ở `bow_stores.contact`.

---

## 4. Chat đơn hàng đa kênh — mức `live`, island `bow-inbox`

### 4.1 Danh sách hội thoại
Fragment `GET /fragment/bookowl/inbox?channel=&q=&unread=` → HTML danh sách. Mỗi dòng:
- Badge kênh màu (bảng màu ở `data-models.md` §2)
- Avatar + tên khách + social handle
- Tin nhắn cuối + thời gian
- Badge đỏ `unread_count`
- Tag phân loại (đọc từ `bow_conversations.tags`)

### 4.2 Cửa sổ chat
Island `bow-inbox` giữ 3 phần: danh sách · khung chat · panel thông tin khách.

- Lịch sử tin nhắn: phân biệt `customer` / `seller` / `system`
- **OrderCard nhúng trong chat** — tin nhắn `message_type='order_card'` render card đơn tương tác (Xác nhận / Giao hàng / Giữ đơn)
- Gửi tin nhắn: `POST /api/bookowl/conversations/{id}/messages` → chèn tin mới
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
Fragment `GET /fragment/bookowl/seller/inventory?q=&low=1` → HTML bảng.
Cột: ảnh · tên sách · SKU · tình trạng · tồn (`bow_inventory_items.quantity`) · đã khoá (`reserved_quantity`) · khả dụng · giá · cập nhật.

### 6.2 Nhập / xuất hàng
| Thao tác | Endpoint | Hiệu ứng |
|---|---|---|
| Nhập một mã | `POST /api/bookowl/inventory/adjust` | `quantity += delta`, ghi log |
| Nhập loạt (paste) | `POST /api/bookowl/inventory/bulk` | Parse từng dòng `SKU<TAB>số lượng<TAB>giá`; trả báo cáo dòng lỗi để seller sửa |
| Sửa giá | `PATCH /api/bookowl/inventory/{id}` | Đồng bộ `pw_post_book.price` |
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

Submit → `POST /api/bookowl/books` → tạo `pw_posts` + `pw_post_book` + terms + `bow_inventory_items` trong một transaction, phát event `bookowl.book.created`, đưa vào hàng đợi reindex.

### 7.2 Đăng kèm bài viết
Tùy chọn: tạo luôn `bw_post` với `action_type='buy_direct'` và BookCard trỏ tới sách vừa tạo → hiện ngay trên feed.

### 7.3 Đăng từ feed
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

## 9. Tạo & quản lý phiên đấu giá — `⬛` `bow-auction-form`

### 9.1 Tạo phiên
| Trường | Ghi vào |
|---|---|
| Sách (chọn từ catalog) | `post_bw_auction.book_id` |
| Ảnh (nhiều) | attachment |
| Tình trạng | `condition_tag` |
| ISBN / NXB | `isbn` / `compact_meta` |
| Giá khởi điểm | `starting_price` |
| Bước giá tối thiểu | `min_bid_step` |
| Giá sàn (tuỳ chọn) | `reserve_price` |
| Thời gian bắt đầu | `starts_at` |
| Thời gian kết thúc | `ends_at` |
| Ghi chú | `seller_note` |

Kiểm tra: `starts_at < ends_at`; `min_bid_step > 0`; `ends_at - starts_at >= 1 giờ`; seller phải sở hữu sách trong catalog.
Status khởi tạo `draft` → publish chuyển `upcoming` → khi tới `starts_at` chuyển `active`.

### 9.2 Danh sách phiên của seller
Fragment `GET /fragment/bookowl/seller/auctions?status=` → HTML bảng: sách, giá hiện tại / khởi điểm, số lượt đặt, thời gian còn lại, trạng thái, thao tác.

### 9.3 Kết thúc & thắng cuộc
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
| Tạo phiên đấu giá | ❌ | ✅ | ❌ | ✅ |
| Dashboard thống kê | ❌ | ✅ | ❌ | ✅ |
| Cấu hình BookPress | ❌ | ✅ | ❌ | ✅ |
| Chỉnh trọng số engine AI | ❌ | ❌ | ❌ | ✅ |

Phân quyền thực thi ở hai lớp: middleware `bow.auth` (xác thực) và `bow.capability:<cap>` (kiểm tra capability từ `bow_role_caps`). Kiểm tra thêm "chỉ được sửa đơn của chính mình" (`seller_id` khớp).