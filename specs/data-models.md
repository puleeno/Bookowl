# Bookowl — Data Models

> Khai báo theo quy tắc PrestoWorld: post type đi qua `register_post_type()`, taxonomy qua `register_taxonomy()`, dữ liệu động lập nằm ở bảng `bow_*`.
> Chi tiết về giới hạn của `PostRepository` và lý do Bookowl viết repository riêng: xem `architecture.md` §6 và §7.7.

> **Ai sở hữu bảng nào:** toàn bộ bảng `bow_*` và mọi `pw_post_bw_*` thuộc **domain package `packages/bookowl`**. PrestoCMS common (`framework/`) không sở hữu và không được đọc trực tiếp bảng `bow_*` — nó chỉ biết bảng `pw_*` lõi. Repo `BookowlDashboard` không có bảng nào; nó đọc dữ liệu qua `api/bookowl/seller/*`.

---

## 1. Quy ước đặt tên

| Loại | Quy tắc | Ví dụ |
|---|---|---|
| Prefix bảng lõi | `PW_TABLE_PREFIX`, mặc định `pw_` | `pw_posts`, `pw_post_book` |
| Prefix nghiệp vụ | `BOW_PREFIX`, mặc định `bow_` | `bow_conversations`, `bow_bids` |
| Post type | `book`, `bw_post`, `bw_review`, `bw_club`, `bw_auction`, `bw_order` | |
| Bảng spoke | `pw_post_{post_type}` | `pw_post_bw_order` |
| Bảng taxonomy | `pw_tax_{taxonomy}` | `pw_tax_book_genre` |
| Tiền tệ | `decimal(15,2)`, đơn vị `VND` | |
| Timestamp | `datetime`, mặc định `CURRENT_TIMESTAMP` | |
| JSON | cột `json` (PostgreSQL) hoặc `longText` chứa JSON | `ai_confidence` |

---

## 2. Enums

### Channel — nguồn hội thoại / đơn hàng
```php
enum Channel: string {
    case BookOwl    = 'bookowl';    // Kênh native của Bookowl
    case BookPress  = 'bookpress';  // Subsite cửa hàng riêng
    case Facebook   = 'facebook';
    case Instagram  = 'instagram';
    case TikTok     = 'tiktok';
    case Zalo       = 'zalo';
    case Shopee     = 'shopee';
    case Web        = 'web';        // Live chat trên website
}
```
| Channel | Badge màu |
|---|---|
| `bookowl` | Tím |
| `bookpress` | Xanh lá |
| `facebook` | Xanh dương |
| `instagram` | Hồng/tím |
| `tiktok` | Đen |
| `zalo` | Xanh dương đậm |
| `shopee` | Cam |
| `web` | Xám |

### OrderStatus — trạng thái đơn hàng
```php
enum OrderStatus: string {
    case Draft     = 'draft';
    case Pending   = 'pending';
    case Confirmed = 'confirmed';
    case Shipping  = 'shipping';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case OnHold    = 'on_hold';
}
```
```
draft → pending → confirmed → shipping → delivered
                          │         │
                          ├──► on_hold ──► (pending | confirmed)
                          └──► cancelled
```

### HoldReason — lý do giữ đơn
`chờ_gom_đơn` · `chờ_lương` · `hẹn_ngày_lấy` · `chờ_sách_mới_về` · `khác`

### BookConditionSlug — tình trạng sách
| Slug | Nhãn | Ảnh hưởng giá gợi ý |
|---|---|---|
| `new` | Sách mới 100% | 100% |
| `like_new_98` | 98% Likenew | 92% |
| `like_new_90` | 90% Likenew | 85% |
| `used_good` | Đã sử dụng, tốt | 70% |
| `used_fair` | Đã sử dụng, khá | 55% |
| `rare` | Sưu tầm hiếm | Không áp dụng — dùng đấu giá |

### AuctionStatus
`draft` → `upcoming` → `active` → `ended` (kèm `cancelled` từ `draft`/`upcoming`)

### NotificationType
`order` · `comment` · `club` · `auction` · `system`

### AiMode — chế độ của engine rule/template
`chat` (mặc định) · `summary` · `review_generator` · `recommendation` · `order_draft`

### IntentLabel — intent do `IntentClassifier` gán
| Intent | Ý nghĩa | Template dùng |
|---|---|---|
| `place_order` | Khách muốn đặt mua | `chat/place_order.php` |
| `ask_price` | Hỏi giá | `chat/ask_price.php` |
| `ask_stock` | Hỏi còn hàng không | `chat/ask_stock.php` |
| `ask_shipping` | Hỏi phí/thời gian giao | `chat/ask_shipping.php` |
| `confirm` | Xác nhận đơn | `chat/confirm.php` |
| `cancel` | Huỷ đơn | `chat/cancel.php` |
| `negotiate` | Xin giảm giá | `chat/negotiate.php` |
| `ask_recommendation` | Gợi ý sách | `chat/recommend.php` |
| `greet` | Chào | `chat/greet.php` |
| `thanks` | Cảm ơn | `chat/thanks.php` |
| `smalltalk` | Nói chuyện phiếm | `chat/smalltalk.php` |
| `unknown` | Không xác định | `chat/unknown.php` |

### RenderTier — mức render
`ssr` · `enhance` · `island` · `live` (xem `architecture.md` §3.2)

---

## 3. Post types

### 3.1 `book` — catalog sách

Đăng ký:
```php
register_post_type('book', [
    'columns' => [
        'author_name'      => 'string',
        'isbn13'           => 'string',
        'isbn10'           => 'string',
        'pages'            => 'integer',
        'published_year'   => 'integer',
        'language'         => 'string',
        'condition_slug'   => 'string',
        'delivery_time'    => 'string',
        'price'            => 'decimal',
        'original_price'   => 'decimal',
        'currency'         => 'string',
        'cover_attachment' => 'integer',
        'rating_avg'       => 'decimal',
        'rating_count'     => 'integer',
        'stock_total'      => 'integer',
        'stock_reserved'   => 'integer',
        'view_count'       => 'integer',
        'series'           => 'string',
        'description'      => 'text',
        'sample_excerpt'   => 'text',
    ],
]);
```

| Cột | Kiểu | Ghi chú |
|---|---|---|
| `post_id` | `integer` | Khóa ngoại tới `pw_posts.id`, unique index |
| `author_name` | `string` | Tên tác giả (không phải user) |
| `isbn13` / `isbn10` | `string` | Index; dùng cho `BookMatcher` |
| `pages` | `integer` | Số trang |
| `condition_slug` | `string` | Xem `BookConditionSlug` |
| `delivery_time` | `string` | Cam kết giao, vd: "Giao trong 15-20 phút" |
| `price` / `original_price` | `decimal(15,2)` | VND |
| `cover_attachment` | `integer` | ID của attachment — xem §5.11 |
| `rating_avg` | `decimal(3,2)` | 0.00–5.00, cập nhật khi có review |
| `stock_total` / `stock_reserved` | `integer` | Khả dụng = `stock_total - stock_reserved` |
| `description` / `sample_excerpt` | `text` | Nguồn cho `Summarizer` |

Nội dung mô tả dài còn nằm ở `pw_posts.compact_meta.content` (quy ước PrestoWorld). `description` ở spoke table là bản rút gọn phục vụ listing.

### 3.2 `bw_post` — bài viết feed

```php
register_post_type('bw_post', [
    'columns' => [
        'book_id'         => 'integer',
        'action_type'     => 'string',
        'cta_text'        => 'string',
        'cta_style'       => 'string',
        'image_attachment'=> 'integer',
        'likes_count'     => 'integer',
        'comments_count'  => 'integer',
        'shares_count'    => 'integer',
        'linked_event_id' => 'integer',
        'published_at'    => 'datetime',
    ],
]);
```

| `action_type` | CTA | Hành vi |
|---|---|---|
| `buy_direct` | Đặt Ngay | Mở island checkout |
| `buy_marketplace` | Mua Ngay | Mở island checkout |
| `follow_club` | Follow CLB | Toggle `bow_follows` |
| `read_sample` | Đọc Thử | Điều hướng `/sach/{slug}/doc-thu` |
| `discussion` | Thảo luận | Mở island `bow-comments` |

`cta_style`: `pink` · `blue` · `coral` · `outline`

### 3.3 `bw_review` — review sách
Cột: `book_id integer` · `rating integer` (1–5) · `title string` · `body text` · `likes_count integer` · `is_verified_purchase boolean`

### 3.4 `bw_club` — câu lạc bộ
Cột: `cover_attachment integer` · `intro text` · `member_count integer` · `city_term_id integer` · `is_public boolean` · `joined_count integer`

### 3.5 `bw_auction` — phiên đấu giá
Cột: `book_id integer` · `isbn string` · `condition_tag string` · `starting_price decimal(15,2)` · `reserve_price decimal(15,2)` · `min_bid_step decimal(15,2)` · `current_price decimal(15,2)` · `bid_count integer` · `bidder_count integer` · `starts_at datetime` · `ends_at datetime` · `ended_at datetime null` · `status string` · `winner_user_id integer null` · `seller_note text`

### 3.6 `bw_order` — đơn hàng
Cột:
| Cột | Kiểu | Ghi chú |
|---|---|---|
| `post_id` | `integer` | unique |
| `order_code` | `string` | `ORD-2026-SNS-108`, unique |
| `seller_id` | `integer` | `bow_sellers.id` |
| `buyer_id` | `integer null` | null = khách chưa có tài khoản |
| `source` | `string` | `Channel` |
| `source_conversation_id` | `integer null` | `bow_conversations.id` |
| `source_message_snippet` | `text null` | Trích đoạn tin khách đặt |
| `customer_name` / `customer_phone` / `customer_address` | `string`/`text` | Snapshot tại thời điểm đặt |
| `subtotal` / `shipping_fee` / `discount` / `total_amount` | `decimal(15,2)` | |
| `status` | `string` | `OrderStatus` |
| `payment_method` | `string` | `cod` · `momo` · `vnpay` · `atm_card` |
| `is_paid` | `boolean` | |
| `paid_at` | `datetime null` | |
| `shipping_code` / `shipping_carrier` | `string null` | |
| `confirmed_at` / `shipped_at` / `delivered_at` / `cancelled_at` | `datetime null` | |
| `is_merged` | `boolean` | |
| `merged_into_order_id` | `integer null` | Đơn cha sau khi gộp |
| `hold_until` | `datetime null` | |
| `hold_reason` | `string null` | `HoldReason` |
| `hold_notes` | `text null` | |
| `locked_stock_count` | `integer` | Số lượng tồn kho bị khoá |
| `drafted_by_bookowl` | `boolean` | `true` = sinh từ hội thoại |
| `ai_confidence` | `json null` | `{ "customer_phone": 0.94, "book_id": 0.81, … }` |
| `ai_needs_review` | `json null` | Danh sách trường dưới ngưỡng |
| `ai_ruleset_version` | `string null` | Khóa cache engine |

### 3.7 `bw_listing` — listing của seller
Cột: `book_id integer` · `seller_id integer` · `listing_type string` (`new` \| `used`) · `stock integer` · `unit_price decimal(15,2)` · `is_published boolean`

---

## 4. Taxonomies

| Taxonomy | Gắn vào | Hierarchical | Cột riêng trong `pw_tax_*` |
|---|---|---|---|
| `book_genre` | `book` | Có | `icon_url string`, `color string` |
| `book_condition` | `book` | Không | `price_ratio decimal` |
| `book_publisher` | `book` | Không | `country string` |
| `book_city` | `book`, `bw_club` | Có | `region string`, `shipping_fee integer` |
| `bw_story` | `bw_post` | Không | `accent_color string`, `sort_order integer` |
| `book_audience` | `book` | Không | `age_min integer` |

### `bw_story` — danh mục Stories Bar
| `slug` | Nhãn hiển thị |
|---|---|
| `banchay` | Nhà Sách |
| `sachcu` | Chợ Sách |
| `clb` | Quán Sách |
| `review` | Review |
| `audio` | Sách Nói |

`sort_order` quyết định thứ tự hiển thị; "Tạo tin" là phần tử UI đặc biệt, **không** phải một term.

---

## 5. Bảng độc lập `bow_*`

### 5.0 Sở hữu theo module

Mỗi module trong `packages/bookowl/modules/` **sở hữu** bảng của mình và là nơi duy nhất được ghi/chạy migration liên quan. Module khác không được truy vấn trực tiếp bảng không sở hữu — đi qua repository hoặc contract.

| Prefix / bảng | Module sở hữu | Path trong package |
|---|---|---|
| `pw_post_book`, `pw_tax_book_*` | `bookowl` | `packages/bookowl/modules/Bookowl/` |
| `bow_users`, `bow_role_caps`, `bow_auth_*` | `bookowl` | `packages/bookowl/modules/Bookowl/` |
| `bow_inventory_items`, `bow_inventory_lots`, `bow_inventory_logs` | `bookowl` (đọc) / `bookowl-trade` (ghi) | `packages/bookowl/modules/BookowlTrade/` |
| `bow_sellers`, `bow_stores` | `bookowl` (profile) / `bookowl-press` (store config) | `packages/bookowl/modules/Bookowl/` |
| `bow_social_*` (feed, comment, club, reaction, notification, count) | `bookowl-social` | `packages/bookowl/modules/BookowlSocial/` |
| `bow_auctions`, `bow_bids` | `bookowl-auction` | `packages/bookowl/modules/BookowlAuction/` |
| `bow_orders`, `bow_order_items`, `bow_order_events`, `bow_order_merges`, `bow_conversations`, `bow_messages`, `bow_channel_*` | `bookowl-trade` | `packages/bookowl/modules/BookowlTrade/` |
| `bow_press_*` | `bookowl-press` | `packages/bookowl/modules/BookowlPress/` |
| `bow_ai_*` | `bookowl-ai` | `packages/bookowl/modules/BookowlAi/` |
| `bow_stream_events` | `bookowl-auction` (đăng) — đọc bởi `bookowl-trade` qua contract | — |
| `pw_posts`, `pw_postmeta`, `pw_terms` | **PrestoCMS** | `framework/presto/modules/Schema/` |

Ghi chè `bow_inventory_*`: định nghĩa cột nằm ở module `bookowl`, nhưng mọi thay đổi số lượng phải qua `InventoryService` của `bookowl-trade` để giữ invariant `stock_reserved <= stock_total` (§7.3). Module `bookowl` không tự trừ kho.

### 5.1 Tài khoản

**`bow_users`**
| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | `integer` PK | |
| `username` | `string(60)` unique | |
| `display_name` | `string` | |
| `email` | `string(191)` unique | |
| `phone` | `string(20)` | index |
| `avatar_attachment` | `integer null` | |
| `role` | `string(30)` | `reader` \| `seller` \| `club_admin` \| `admin` |
| `status` | `string(20)` | `active` \| `pending` \| `blocked` |
| `password_hash` | `string` | |
| `created_at` / `updated_at` | `datetime` | |

**`bow_role_caps`** — `role string(30)` · `capability string(60)` · unique `(role, capability)`

| Capability | Ý nghĩa |
|---|---|
| `book.read` · `book.create` · `book.edit.own` · `book.edit.any` | Sách |
| `order.create` · `order.manage.own` | Đơn hàng |
| `auction.bid` · `auction.create` | Đấu giá |
| `club.create` · `club.manage.own` | CLB |
| `post.create` · `comment.create` | Cộng đồng |
| `seller.access` | Vào Seller Center |
| `press.manage` | Quản lý BookPress |

> Framework chưa có bảng user ở chế độ native (`architecture.md` §7.4). Bảng này nằm sau interface `IdentityProvider` để thay bằng `Witals\Auth` sau này.

### 5.2 Người bán

**`bow_sellers`**
`user_id integer unique` · `shop_name string` · `slug string unique` · `bio text` · `logo_attachment integer` · `cover_attachment integer` · `city_term_id integer` · `phone string` · `zalo string` · `facebook string` · `instagram string` · `tiktok string` · `shopee string` · `rating_avg decimal(3,2)` · `rating_count integer` · `response_rate integer` (0–100) · `is_verified boolean` · `status string` · `created_at/updated_at datetime`

### 5.3 Cộng đồng

**`bow_reactions`** — `object_type string` (`post`\|`book`\|`review`\|`comment`\|`auction`) · `object_id integer` · `user_id integer` · `kind string` (`like`\|`save`) · `created_at datetime` · unique `(object_type, object_id, user_id, kind)`

**`bow_comments`** — `id` · `object_type string` · `object_id integer` · `parent_id integer null` · `user_id integer` · `body text` · `like_count integer` · `status string` · `created_at datetime` · index `(object_type, object_id, status)`

**`bow_follows`** — `target_type string` (`user`\|`club`\|`seller`) · `target_id integer` · `user_id integer` · `created_at datetime` · unique `(target_type, target_id, user_id)`

**`bow_club_members`** — `club_id integer` · `user_id integer` · `role string` (`member`\|`manager`) · `joined_at datetime` · unique `(club_id, user_id)`

**`bow_events`** — `club_id integer` · `title string` · `description text` · `starts_at datetime` · `ends_at datetime null` · `place string` · `city_term_id integer null` · `capacity integer null` · `book_id integer null` · `created_at datetime`

**`bow_event_rsvps`** — `event_id integer` · `user_id integer` · `status string` (`going`\|`maybe`\|`declined`) · `created_at datetime` · unique `(event_id, user_id)`

**`bow_social_counts`** — đếm thủ công (vì `terms.count` của PrestoWorld luôn bằng `0` — `architecture.md` §7.7)
`object_type string` · `object_id integer` · `metric string` (`likes`\|`comments`\|`saves`\|`followers`\|`members`) · `value integer` · unique `(object_type, object_id, metric)`

**`bow_notifications`** — `id` · `user_id integer` · `type string` (`NotificationType`) · `title string` · `body text` · `object_type string null` · `object_id integer null` · `actor_id integer null` · `is_read boolean` · `read_at datetime null` · `created_at datetime` · index `(user_id, is_read, id)`

### 5.4 Đấu giá

**`bw_bids`**
| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | `integer` PK | |
| `auction_id` | `integer` | index |
| `user_id` | `integer` | |
| `amount` | `decimal(15,2)` | Số tiền đặt |
| `max_amount` | `decimal(15,2) null` | Số tiền tối đa (đấu giá tự động) |
| `placed_at` | `datetime` | |
| `is_auto` | `boolean` | |
| `is_winning` | `boolean` | Được hệ thống cập nhật |

Index: `(auction_id, amount)` desc · unique `(auction_id, user_id, amount)`

### 5.5 Đơn hàng

**`bow_order_items`**
`id` · `order_id integer` · `book_id integer null` · `title_snapshot string` · `cover_snapshot integer null` · `unit_price decimal(15,2)` · `quantity integer` · `line_total decimal(15,2)` · index `(order_id)`

> `title_snapshot`/`cover_snapshot` cố ý sao chép: đơn cũ không được đổi mô tả khi seller sửa listing.

**`bow_order_events`** — nhật ký trạng thái
`id` · `order_id integer` · `actor_type string` (`seller`\|`buyer`\|`system`) · `actor_id integer null` · `type string` · `payload json null` · `created_at datetime` · index `(order_id, id)`

**`bow_order_merges`** — `parent_order_id integer` · `child_order_id integer` · `merged_at datetime` · `merged_by integer` · unique `(child_order_id)`

### 5.6 Kho hàng

**`bow_inventory_items`**
`seller_id integer` · `book_id integer null` · `sku string` · `condition_slug string` · `quantity integer` · `reserved_quantity integer` · `unit_price decimal(15,2)` · `location string` · `updated_at datetime` · unique `(seller_id, sku)`

**`bow_inventory_lots`** — lô hàng cân (sách cũ mua theo kg)
`id` · `seller_id integer` · `name string` · `weight_kg decimal(10,3)` · `price_per_kg decimal(15,2)` · `total_price decimal(15,2)` · `estimated_books integer` · `received_at datetime` · `note text`

### 5.7 Chat đa kênh

**`bow_conversations`**
| Cột | Kiểu | Ghi chú |
|---|---|---|
| `channel` | `string` | `Channel` |
| `channel_account_id` | `string null` | Page/Zalo OA tương ứng |
| `external_thread_id` | `string null` | ID hội thoại phía provider; unique theo channel |
| `customer_user_id` | `integer null` | null = khách chưa đăng nhập |
| `customer_name` / `customer_phone` / `customer_email` / `customer_address` | | Snapshot |
| `social_handle` | `string null` | `fb.com/…`, `@instagram` |
| `seller_id` | `integer` | |
| `linked_order_id` | `integer null` | |
| `unread_count` | `integer` | |
| `tags` | `json null` | `["Giao Hỏa Tốc", "Xuất VAT"]` |
| `is_online` | `boolean` | |
| `last_message_at` | `datetime` | index |
| `created_at/updated_at` | `datetime` | |

**`bow_messages`**
`id` · `conversation_id integer` · `sender_type string` (`customer`\|`seller`\|`system`) · `sender_id integer null` · `body text` · `media_attachment integer null` · `message_type string` (`text`\|`order_card`\|`draft`) · `linked_order_id integer null` · `draft_payload json null` · `order_action_type string null` · `is_read boolean` · `created_at datetime` · index `(conversation_id, id)`

| `order_action_type` | Ý nghĩa |
|---|---|
| `draft_created` | Engine vừa tạo đơn nháp từ hội thoại |
| `order_confirmed` | Đơn đã xác nhận |
| `order_shipping` | Đã giao cho shipper |
| `order_delivered` | Đã giao thành công |
| `order_held` | Đang giữ đơn |
| `order_merged` | Đã gộp với đơn khác |
| `order_cancelled` | Đơn bị hủy |

### 5.8 BookPress (subsite)

**`bow_stores`**
`id` · `seller_id integer unique` · `store_name string` · `slug string unique` · `custom_domain string unique null` · `logo_attachment integer null` · `banner_attachment integer null` · `description text` · `primary_color string` · `accent_color string` · `contact json null` · `socials json null` · `theme_settings json null` · `status string` (`draft`\|`published`) · `published_at datetime null`

**`bow_store_domains`** — `store_id integer` · `domain string unique` · `is_primary boolean` · `verified_at datetime null`

### 5.9 Engine AI

**`bow_ai_rules`**
| Cột | Kiểu | Ghi chú |
|---|---|---|
| `rule_key` | `string` unique | Ví dụ `intent.place_order.keyword.cho` |
| `mode` | `string null` | `AiMode`; null = áp dụng chung |
| `kind` | `string` | `keyword` \| `regex` \| `negation` \| `template` |
| `pattern` | `text` | Mẫu so khớp |
| `weight` | `decimal(4,2)` | Trọng số điểm |
| `enabled` | `boolean` | |
| `notes` | `string null` | |

**`bow_ai_templates`**
`template_key string unique` (`chat.place_order.ask_name`) · `mode string` · `intent string` · `text text` · `slots json` · `weight decimal(4,2)` · `enabled boolean`

**`bow_ai_cache`**
`cache_key string unique` · `mode string` · `payload json` · `hit_count integer` · `created_at datetime` · `expires_at datetime` · index `(mode, expires_at)`

**`bow_ai_feedback`**
`id` · `mode string` · `input_hash string` · `output_hash string` · `rating string` (`up`\|`down`\|`corrected`) · `corrected_payload json null` · `actor_id integer null` · `created_at datetime` · index `(mode, input_hash)`

**`bow_book_vectors`** — vector đặc trưng cho `Recommender`
`book_id integer unique` · `genre_vector json` · `price_bucket integer` · `rating decimal(3,2)` · `vector_version string` · `updated_at datetime`

### 5.10 Realtime

**`bow_stream_events`**
| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | `bigInteger` PK auto | **Con trỏ (cursor)** cho client |
| `channel` | `string` | `auction.42` · `inbox.seller.7` · `user.13` |
| `event_type` | `string` | `bid.placed` · `message.received` · `order.updated` |
| `payload` | `json` | Dữ liệu nhỏ để client swap |
| `created_at` | `datetime` | |

Index `(channel, id)`. Client lưu cursor và gửi `?since=<id>`.

Bảng này phải được cắt tỉa định kỳ (giữ 7 ngày) — `bow:prune` trong cron.

### 5.11 Attachment
PrestoWorld **không có bảng media riêng**. `MediaController` lưu ảnh như một dòng `pw_posts` với `post_type = 'attachment'`, đường dẫn file nằm trong `pw_postmeta` khoá `_wp_attached_file`, metadata kích thước/khác trong `pw_postmeta` cùng `post_id`.

Hệ quả cho Bookowl:

| Vấn đề | Xử lý |
|---|---|
| `pw_postmeta` không được `db:init` tạo (`architecture.md` §7) | Bookowl thêm `pw_postmeta` vào migration của mình, hoặc dùng khoá meta trong `pw_posts.compact_meta` cho MVP |
| `post_type='attachment'` lẫn vào `pw_posts`, dễ lọc nhầm | Mọi truy vấn của Bookowl **luôn** kèm `post_type = '<type cụ thể>'`, không bao giờ bỏ điều kiện |
| Không có bảng riêng để join ảnh | Bookowl dùng `cover_attachment`/`logo_attachment`/`avatar_attachment` trỏ tới `pw_posts.id` |

Do đó các cột `*_attachment` trong tài liệu này đều là **ID của dòng `pw_posts` loại attachment**, không phải ID bảng media.

---

## 6. Quan hệ giữa các entity

```
pw_posts ──1:1── pw_post_book ──n:m── pw_terms (book_genre / book_condition / …)
   │
   ├──1:1── pw_post_bw_post ──n:1── pw_post_book        (bài viết kèm sách)
   │           └──1:n── bow_comments
   │           └──1:n── bow_reactions   (like / save)
   │
   ├──1:1── pw_post_bw_review ──n:1── pw_post_book
   │           └──1:n── bow_comments
   │
   ├──1:1── pw_post_bw_club ──1:n── bow_club_members ──n:1── bow_users
   │           └──1:n── bow_events ──1:n── bow_event_rsvps
   │
   ├──1:1── pw_post_bw_auction ──1:n── bw_bids ──n:1── pw_post_book
   │           └──n:1── bow_sellers
   │
   └──1:1── pw_post_bw_order ──1:n── bow_order_items ──n:1── pw_post_book
               ├──1:n── bow_order_events
               ├──1:n── bow_order_merges
               ├──n:1── bow_sellers
               ├──n:1── bow_users (buyer)
               └──n:1── bow_conversations ──1:n── bow_messages
                                                   └── bow_messages.draft_payload
                                                        └──► sinh pw_post_bw_order (draft)

bow_users ──1:1── bow_sellers ──1:1── bow_stores ──1:n── bow_store_domains
    │                    │
    └──1:n── bow_notifications        bow_inventory_items
    └──1:n── bow_follows              bow_inventory_lots
```

---

## 7. Truy vấn mẫu

### 7.1 Feed kèm sách, lọc theo Stories
```sql
SELECT p.id, p.title, p.slug, p.created_at,
       bp.action_type, bp.cta_text, bp.cta_style,
       b.id AS book_id, b.title AS book_title, b.price, b.cover_attachment,
       b.condition_slug, b.stock_total, b.stock_reserved, b.rating_avg,
       b.author_name, b.delivery_time
FROM pw_posts p
JOIN pw_post_bw_post bp ON bp.post_id = p.id
LEFT JOIN pw_post_book b ON b.post_id = bp.book_id
LEFT JOIN pw_term_relationships tr ON tr.object_id = p.id
LEFT JOIN pw_terms t ON t.id = tr.term_id AND t.taxonomy = 'bw_story'
WHERE p.post_type = 'bw_post' AND p.status = 'publish'
  AND (:story IS NULL OR t.slug = :story)
ORDER BY p.created_at DESC, p.id DESC
LIMIT :limit OFFSET :offset;
```

### 7.2 Đặt giá — kiểm tra trong transaction
```sql
BEGIN;
-- khóa phiên đấu giá trước khi kiểm tra giá
SELECT current_price, min_bid_step, ends_at, status
  FROM pw_post_bw_auction WHERE post_id = :auction FOR UPDATE;

SELECT MAX(amount) AS top FROM bw_bids WHERE auction_id = :auction;

INSERT INTO bw_bids (auction_id, user_id, amount, placed_at, is_auto)
VALUES (:auction, :user, :amount, NOW(), :is_auto);

UPDATE pw_post_bw_auction
   SET current_price = :amount, bid_count = bid_count + 1
 WHERE post_id = :auction;

INSERT INTO bow_stream_events (channel, event_type, payload, created_at)
VALUES (CONCAT('auction.', :auction), 'bid.placed', :payload, NOW());
COMMIT;
```

### 7.3 Tồn kho khả dụng
```sql
SELECT b.id, b.title,
       b.stock_total - b.stock_reserved AS available
  FROM pw_post_book b
  JOIN bow_inventory_items i ON i.book_id = b.post_id
 WHERE i.seller_id = :seller AND i.quantity > 0;
```
Khi giữ đơn: `stock_reserved += locked_stock_count`, khi `delivered` thì `stock_total -= locked`, `stock_reserved -= locked` — thực hiện trong cùng transaction với đổi trạng thái đơn.

### 7.4 Hội thoại theo kênh + số chưa đọc
```sql
SELECT c.id, c.channel, c.customer_name, c.last_message_at, c.unread_count,
       (SELECT body FROM bow_messages
         WHERE conversation_id = c.id ORDER BY id DESC LIMIT 1) AS last_message,
       (SELECT id FROM pw_post_bw_order WHERE post_id = c.linked_order_id) AS order_code
  FROM bow_conversations c
 WHERE c.seller_id = :seller AND c.channel IN (:channels)
 ORDER BY c.last_message_at DESC;
```