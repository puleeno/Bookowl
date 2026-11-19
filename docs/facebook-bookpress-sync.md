# Đồng bộ sản phẩm từ Facebook profile → BookPress

Tính năng kết nối Facebook Graph API từ dashboard BookPress (`/bookpress/<siteId>/dashboard` → tab **Kết nối Facebook**), lưu access_token per-account vào `bow_bookpress_facebook_connections`, sau đó agents dùng token này để crawl posts, comments, images và import sách vào hệ thống một cách chính thống.

Thay thế cho cách tiếp cận CDP (Chrome DevTools Protocol) trước đó — giờ đây dùng **Facebook Graph API chính thức** qua OAuth 2.0, không cần Chrome/Chromium.

---

## 1. Tổng quan luồng xử lý

```
Người dùng (BookPress dashboard)
        │  1. Nhập App ID → nhấn "Authorize Facebook"
        ▼
Facebook OAuth dialog (developers.facebook.com)
        │  2. User cấp quyền (pages_read_engagement, pages_manage_posts, ...)
        ▼
Facebook redirect → /bookpress/api/facebook/oauth-callback?code=...
        │  3. Backend đổi code → long-lived access token
        │     Lưu vào bow_bookpress_facebook_connections (scope: account:<userId>)
        ▼
Người dùng chọn Facebook Page (tab "Chọn trang")
        │  4. Lưu page_id + page access token vào connection
        ▼
Agents (Python crawler / Rust daemon)
        │  5. Đọc token từ bow_bookpress_facebook_connections
        │  6. Gọi Graph API /{page-id}/posts, /{post-id}/comments, ảnh
        │  7. Trích xuất sách (Gemini hoặc rule-based), lưu bow_product_masters
        ▼
Sách hiển thị trên website con BookPress, quản lý tồn kho / đã bán / khóa bình luận
```

---

## 2. Bước 1: Tạo Facebook App trên Meta for Developers

1. Truy cập https://developers.facebook.com/apps/, nhấn **Create App** → chọn **Business** / **Consumer** tùy mục đích.
2. Sau khi tạo app, lấy:
   - **App ID** → đặt vào `FACEBOOK_APP_ID`
   - **App Secret** → đặt vào `FACEBOOK_APP_SECRET` (trong Settings → Basic)
3. Vào **Settings → Basic**, thêm **App Domains** (ví dụ: `bookowl.localhost`).
4. Vào **Facebook Login → Settings**, thêm **Valid OAuth Redirect URIs**:
   - `https://bookowl.localhost/bookpress/api/facebook/oauth-callback` (môi trường dev)
   - `https://bookowl.localhost/bookpress/{siteId}/api/facebook/oauth-callback` (multi-site, tùy prefix)
5. Cấp quyền cần thiết cho app (App Review nếu cần production):
   - `pages_read_engagement`
   - `pages_manage_posts`
   - `pages_show_content`
   - `instagram_basic` (tùy chọn, nếu muốn sync Instagram)
   - `instagram_content_publish` (tùy chọn)
   - `instagram_manage_comments` (tùy chọn)

> Lưu ý: access_token từ OAuth dialog ban đầu là **short-lived** (hết hạn ~1 giờ). Backend tự động đổi lấy **long-lived token** (hết hạn ~60 ngày) qua endpoint `oauth/access_token?grant_type=fb_exchange_token`.

---

## 3. Bước 2: Cấu hình biến môi trường

### Root `.env` (project root)

Sao chép từ mẫu và điền:

```bash
cp .env.example .env
```

Thêm/sửa các biến Facebook:

```ini
# -----------------------------------------------------------------------------
# Facebook OAuth (BookPress dashboard → Graph API authorize)
# -----------------------------------------------------------------------------
# Lấy từ Meta for Developers (https://developers.facebook.com/apps/)
FACEBOOK_APP_ID=123456789012345
FACEBOOK_APP_SECRET=abcdef1234567890abcdef1234567890
# Redirect URI: khớp với Valid OAuth Redirect URIs trên Facebook App
FACEBOOK_REDIRECT_URI=https://bookowl.localhost/bookpress/api/facebook/oauth-callback
```

### Rust daemon `.env` (agents/service/.env)

Nếu chạy crawler qua daemon `bookowl-agents-service`, thêm cùng các biến trên vào `agents/service/.env`:

```bash
cp agents/service/.env.example agents/service/.env
```

> Các biến `FB_PROFILE_URL`, `GEMINI_API_KEY`, v.v. (từ `.env.example` mục Facebook Profile Crawler) vẫn giữ nguyên nếu bạn còn dùng CDP crawler song song. Với cách tiếp cận Graph API mới, chỉ cần `FACEBOOK_*` là đủ.

---

## 4. Bước 3: Chạy migration

Tạo bảng `bow_bookpress_facebook_connections` lưu connection per-account:

```bash
cd /Users/puleeno/Projects/bookowl.org

# Chạy migration qua witals (nếu có CLI)
php witals migrate --module=BookPress

# Hoặc chạy trực tiếp migration file 011_bookpress_facebook_connections.php
```

Cấu trúc bảng:

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| `id` | bigint PK | |
| `business_id` | varchar(64) | Scope business_id (= user_id) |
| `scope_type` | varchar(32) | `account` |
| `scope_id` | varchar(128) | Scope id (= user_id) |
| `app_id` | varchar(64) | Facebook App ID |
| `page_id` | varchar(64) | Facebook Page ID đã chọn |
| `page_name` | varchar(255) | Tên Page |
| `access_token` | text | Long-lived page/user access token (lưu rõ ràng, dùng cho Graph API) |
| `expires_at` | bigint | Unix timestamp hết hạn token |
| `scopes` | text | Danh sách quyền đã cấp (JSON) |
| `status` | varchar(32) | `active`, `disconnected`, ... |
| `last_test_at` | bigint | Lần kiểm tra token cuối |
| `last_test_ok` | boolean | Kiểm tra token thành công hay không |
| `last_test_message` | text | Thông điệp kiểm tra |
| `created_at`, `updated_at` | bigint | |

Unique index: `(business_id, scope_type, scope_id)` → mỗi user chỉ có 1 connection.

---

## 5. Bước 4: Build lại dịch vụ

PHP (không cần build译, chỉ cần restart server):

```bash
# Nếu dùng RoadRunner / PHP server, restart để load route/controller mới
php witals cache:clear
```

React dashboard (BookPress module):

```bash
cd /Users/puleeno/Projects/bookowl.org/modules/BookPress
npm run build
```

Bundle mới được sinh ra tại `public/assets/modules/BookPress/`, dashboard sẽ load component `bookpress-facebook`.

Rust agents (nếu dùng agents crawl):

```bash
cd /Users/puleeno/Projects/bookowl.org/agents
cargo build --release
```

---

## 6. Bước 5: Sử dụng trên dashboard BookPress

Truy cập `https://bookowl.localhost/bookpress/<siteId>/dashboard` → menu **Marketing** → **Kết nối Facebook** (hoặc URL trực tiếp `#/bookpress-facebook`).

Màn hình có 5 tab:

### 6.1 Tổng quan
Hiển thị trạng thái kết nối (đã/chưa), App ID, trang đã chọn, lần kiểm tra cuối, cập nhật cuối. Giới thiệu 4 bước quy trình.

### 6.2 Kết nối & Cấu hình
- Nhập **Facebook App ID** → nhấn **Lưu App ID** (ghi vào DB).
- Nhấn **Authorize Facebook** → điều hướng đến Facebook OAuth dialog.
- Sau khi user cấp quyền, Facebook redirect về `/oauth-callback`, backend đổi code → long-lived token → lưu vào DB.
- Nhấn **Kiểm tra token** để gọi `GET /me` xác minh token còn hiệu lực.
- Nhấn **Ngắt kết nối** để xóa connection.

> Redirect URI hiển thị trên màn hình phải được đăng ký chính xác trên Facebook App (Valid OAuth Redirect URIs),否则 OAuth sẽ bị từ chối.

### 6.3 Chọn trang
Gọi `GET /pages` (Graph API `/me/accounts`) → liệt kê các Facebook Page user có quyền quản lý.
- Chọn 1 Page → lưu `page_id`, `page_name`, page access_token vào connection.
- Sau khi chọn, các tab **Bài đăng** và **Bình luận** sẽ hoạt động với token của Page đó.

### 6.4 Bài đăng
Gọi `GET /posts?page_id=<page-id>` (Graph API `/{page-id}/posts`) → hiển thị danh sách bài đăng của Page:
- Nội dung, ảnh đại diện, ngày tạo, số bình luận, số reaction, link xem trên Facebook.
- Nút **Tải thêm** để phân trang (`paging.next`).

### 6.5 Bình luận
- Nhập **Post ID** → nhấn **Xem bình luận** → gọi `GET /comments` (Graph API `/{post-id}/comments`).
- Hiển thị người bình luận, nội dung, ngày tạo, replies/likes.
- Phần dưới: nhập **Post ID** + nội dung → nhấn **Đăng** → gọi `POST /{post-id}/comments` đăng bình luận lên Facebook (ví dụ: "Đã bán", "Khóa bình luận").

---

## 7. Tham khảo API

Tất cả endpoint nằm dưới namespace `account-scoped` (không có `{siteId}`), xác thực qua session Bookowl, scope = `account:<userId>`.

Base path: `/bookpress/api/facebook`

| Method | Path | Mô tả |
|--------|------|-------|
| `GET` | `/connection` | Lấy connection hiện tại của user |
| `POST` | `/connection` | Lưu App ID (`{app_id}`) |
| `PUT` | `/connection` | Cập nhật connection (giống POST) |
| `DELETE` | `/connection` | Ngắt kết nối (xóa connection) |
| `POST` | `/connection/test` | Kiểm tra token (`GET /me`) |
| `GET` | `/oauth-callback` | Facebook OAuth callback (đổi code → token) |
| `GET` | `/pages` | Liệt kê Facebook Page (`/me/accounts`) |
| `GET` | `/posts` | Lấy bài đăng của Page (`/{page-id}/posts`, query `page_id`, `limit`) |
| `GET` | `/comments` | Lấy bình luận của post (`/{post-id}/comments`, query `post_id`, `limit`) |
| `POST` | `/posts/{postId}/comment` | Đăng bình luận (`/{post-id}/comments`, body `{message}`) |

### Ví dụ curl

```bash
# Lấy connection
curl -X GET https://bookowl.localhost/bookpress/api/facebook/connection \
  -H "Cookie: token=<session_token>"

# Lưu App ID
curl -X POST https://bookowl.localhost/bookpress/api/facebook/connection \
  -H "Content-Type: application/json" \
  -H "Cookie: token=<session_token>" \
  -d '{"app_id":"123456789012345"}'

# Kiểm tra token
curl -X POST https://bookowl.localhost/bookpress/api/facebook/connection/test \
  -H "Cookie: token=<session_token>"

# Lấy pages
curl "https://bookowl.localhost/bookpress/api/facebook/pages" \
  -H "Cookie: token=<session_token>"

# Lấy posts của page
curl "https://bookowl.localhost/bookpress/api/facebook/posts?page_id=1234567890&limit=25" \
  -H "Cookie: token=<session_token>"

# Đăng bình luận lên post
curl -X POST https://bookowl.localhost/bookpress/api/facebook/posts/1234567890_987654321/comment \
  -H "Content-Type: application/json" \
  -H "Cookie: token=<session_token>" \
  -d '{"message":"Đã bán. Cảm ơn quý khách!"}'
```

### Mã lỗi phổ biến

| Status | Lỗi | Nguyên nhân |
|--------|-----|-------------|
| `401` | Chưa đăng nhập | Không có session |
| `409` | Chưa kết nối Facebook cho tài khoản này | Chưa có connection trong DB |
| `409` | Facebook: Không lấy được access_token từ code | Code sai / hết hạn / redirect_uri không khớp |
| `409` | Vui lòng chọn trang (Page) trước khi lấy bài viết | Chưa chọn page |
| `400` | Nội dung bình luận không được để trống | `message` rỗng |

---

## 8. Cách agents crawl dữ liệu từ Facebook

Sau khi user đã kết nối và chọn Page, access_token được lưu trong `bow_bookpress_facebook_connections.access_token`. Agents (Python crawler hoặc Rust daemon) đọc token này và gọi Graph API:

### 8.1 Lấy posts của Page

```http
GET https://graph.facebook.com/v18.0/{page_id}/posts
  ?fields=id,message,created_time,permalink_url,full_picture,comments.summary(true),reactions.summary(true)
  &limit=25
  &access_token={page_access_token}
```

### 8.2 Lấy comments của post

```http
GET https://graph.facebook.com/v18.0/{post_id}/comments
  ?fields=id,message,created_time,from,comment_count,like_count
  &limit=25
  &access_token={page_access_token}
```

### 8.3 Lưu vào DB (bookowl_db)

Dùng `bookowl_db.save_book()` (PyO3) để ghi vào `bow_product_masters` + `bow_book_identifiers` + `bow_crawl_state`. Các trường Facebook-specific lưu vào `payload` (JSON):

- `source`: `facebook`
- `post_url`: permalink_url
- `cover_url`: full_picture
- `price`, `currency`: trích từ nội dung post / Gemini
- `description`: nội dung post gốc
- `crawl_date`: thời gian crawl

### 8.4 Quản lý trạng thái bán hàng

- Post đã bán → agent gọi `POST /posts/{postId}/comment` để đăng bình luận "Đã bán" trên Facebook, đồng thời cập nhật DB: `status='sold'`, `comments_locked=1`, `sold_comment_posted=1`.
- Tồn kho = 0 → `status='out_of_stock'`.

---

## 9. File liên quan

| File | Mô tả |
|------|-------|
| `modules/BookPress/Migrations/011_bookpress_facebook_connections.php` | Migration tạo bảng `bow_bookpress_facebook_connections` |
| `modules/BookPress/Service/FacebookConnectionService.php` | Service: authorize URL, exchange code, save/disconnect/test, Graph API (pages/posts/comments) |
| `modules/BookPress/Controllers/Http/FacebookAccountController.php` | Controller REST API (connection CRUD, oauth-callback, pages, posts, comments) |
| `modules/BookPress/Module.php` | Đăng ký routes Facebook + screen `bookpress-facebook` vào menu + shared admin bridge |
| `modules/BookPress/Controllers/Http/SiteDashboardController.php` | Thêm `bookpress-facebook` vào group 'tools' của menu |
| `modules/BookPress/src/BookPressFacebookScreen.tsx` | React component 5 tab (Tổng quan, Kết nối, Chọn trang, Bài đăng, Bình luận) |
| `modules/BookPress/src/index.tsx` | Đăng ký `w.__moduleScreens['bookpress-facebook']` |
| `modules/BookPress/src/BookPressFacebookCrawlScreen.tsx` | React component read-only: hiển thị tiến độ crawl Facebook qua CDP (không tạo/sửa job) |
| `modules/BookPress/src/index.tsx` | Đăng ký `w.__moduleScreens['bookpress-facebook-crawl']` |
| `agents/panel/src/pages/FacebookCrawl.tsx` | Agent Panel UI: quản lý kho hàng + tạo/xem crawl jobs CDP (thực thi thực tế) |
| `agents/python/crawlers/facebook_cdp_crawl.py` | Crawler Python: Chrome/CDP → Gemini → save_book (master products) |
| `modules/BookPress/Migrations/012_facebook_crawl_jobs.php` | Migration tạo bảng `bow_facebook_crawl_jobs` + `bow_facebook_crawl_job_results` |
| `agents/service/src/api_server.rs` | Endpoints `/v1/facebook/crawl/jobs` (create/list/get/finish/results) |
| `agents/panel/src/main.rs` | Endpoints `/api/facebook/crawl/jobs*` (mirror cho React SPA agent) |

---

## 10. Troubleshooting

### Lỗi OAuth: "URL không khớp với Valid OAuth Redirect URIs"
Kiểm tra `FACEBOOK_REDIRECT_URI` trong `.env` khớp chính xác với URL đã đăng ký trên Facebook App (Settings → Basic → App Domains, và Facebook Login → Settings → Valid OAuth Redirect URIs).

### Lỗi "Chưa kết nối Facebook cho tài khoản này" (409)
User chưa hoàn thành流程 OAuth. Vào dashboard → tab **Kết nối & Cấu hình** → nhấn **Authorize Facebook**.

### Lỗi token hết hạn
Long-lived token hết hạn sau ~60 ngày. Người dùng cần vào dashboard → **Kiểm tra token** → nếu lỗi, re-authorize lại qua **Authorize Facebook**.

### Không thấy Page nào trong tab "Chọn trang"
- Đảm bảo access_token có quyền `pages_read_engagement`.
- Đảm bảo user là admin/editor của ít nhất 1 Facebook Page.
- Kiểm tra lại App Review nếu app đang ở chế độ Development Mode (chỉ những người có vai trò trong app mới login được).

### Agents không crawl được dữ liệu
- Kiểm tra `bow_bookpress_facebook_connections.access_token` không rỗng và `status='active'`.
- Kiểm tra `last_test_ok = true` (token còn hiệu lực).
- Kiểm tra `page_id` đã được chọn.

### Lỗi build React
```bash
cd modules/BookPress
npm run build
```
Nếu thiếu `node_modules`, chạy `npm install` trước.

---

## 10.5 Crawl sách từ Facebook qua Chrome/CDP (Python crawler)

Ngoài Graph API (OAuth), BookPress hỗ trợ crawl sách từ Facebook profile/Fanpage qua **Chrome DevTools Protocol (CDP)** — không cần access_token, hoạt động với profile công khai. Crawler Python gọi Rust PyO3 (`scrape_facebook_profile`) để điều khiển Chrome, cuộn và trích xuất post, ảnh, bình luận; sau đó dùng **Gemini AI** để trích xuất tên sách/tác giả/NXB/giá và lưu vào `bow_product_masters`.

**Kiến trúc phân công:**
- **BookPress (PHP module)**: Chỉ nơi user xác thực Facebook API (OAuth App ID/Secret, lưu access_token) và **xem tiến độ crawl** (read-only). Không thực thi crawl.
- **Agent Panel (React, cổng 8888)**: Nơi quản lý crawl jobs và kho hàng (tạo job, chọn kho, xem kết quả, hủy job).
- **Agents (Rust daemon + Python crawler)**: Nơi thực thi crawl thực tế qua Chrome/CDP + Gemini, lưu vào `bow_product_masters`.

Bắt buộc các biến môi trường trên máy chạy agents:

```
CHROME_EXECUTABLE=/usr/bin/google-chrome-stable      # hoặc chromium
CHROME_USER_DATA_DIR=/tmp/bookowl-chrome-profile
FB_PROFILE_URL=https://www.facebook.com/ten-trang-sach
FB_MAX_POSTS=20
FB_SCROLL_COUNT=3
FB_REQUEST_DELAY_SEC=2.0
FB_HEADLESS=true
GEMINI_API_KEY=AIza...                                # bắt buộc để trích xuất sách
GEMINI_MODEL=gemini-1.5-flash-latest
API_BASE_URL=http://localhost:8888
CRAWL_BUSINESS_ID=default
FB_STORE_ID=                                          # tùy chọn
FB_STORE_NAME=                                        # tùy chọn
```

Chạy crawler:

```bash
cd agents/python
source .venv/bin/activate
export CHROME_EXECUTABLE=/usr/bin/google-chrome-stable
export FB_PROFILE_URL=https://www.facebook.com/ten-trang
export GEMINI_API_KEY=...
python -m crawlers.facebook_cdp_crawl
```

Luồng dữ liệu:

```
Chrome (CDP) ──► Rust scrape_facebook_profile() ──► JSON (post, ảnh, bình luận)
                                                  │
                                                  ▼
                                         Gemini AI (extract book info)
                                                  │
                                                  ▼
                                         Rust save_book() → bow_product_masters
                                                  │
                                                  ▼
                                         bow_facebook_crawl_jobs / _results
```

Tính năng chính:

- **Chrome/CDP**: Điều khiển trình duyệt thật, đăng nhập nếu cần (`FB_EMAIL`/`FB_PASSWORD`), cuộn để load thêm bài đăng.
- **Skip đã bán**: Kiểm tra bình luận chứa từ khóa "đặt hàng", "chốt", "mua", "đã bán" → bỏ qua post đó.
- **Gemini extraction**: Trích xuất `title`, `author`, `publisher`, `price`, `isbn`, `description`, `confidence` từ nội dung post.
- **Lưu master**: Gọi `bookowl_db.save_book()` để ghi vào `bow_product_masters` + `bow_product_variants`.
- **Job tracking**: Mỗi crawl tạo bản ghi trong `bow_facebook_crawl_jobs` (trạng thái, số bài tìm thấy/lưu/bỏ qua) và `bow_facebook_crawl_job_results` (chi tiết từng post, master_id nếu đã link).

Endpoints API (Rust panel, `/api/facebook/crawl/*`):

| Method | Path | Mô tả |
|--------|------|-------|
| POST | `/api/facebook/crawl/jobs` | Tạo crawl job mới |
| GET | `/api/facebook/crawl/jobs` | Liệt kê crawl jobs |
| GET | `/api/facebook/crawl/jobs/{id}` | Xem chi tiết một job |
| POST | `/api/facebook/crawl/jobs/{id}/finish` | Đánh dấu job hoàn tất / lỗi / hủy |
| GET | `/api/facebook/crawl/jobs/results?job_id=X` | Lấy kết quả chi tiết của job |

Màn hình quản lý: `BookPressFacebookCrawlScreen` (screen id `bookpress-facebook-crawl`) — tạo job, xem danh sách jobs, xem chi tiết kết quả. Đăng ký trong `Module.php` (menu 'marketing', position 66) và shared admin bridge.

Migration: `modules/BookPress/Migrations/012_facebook_crawl_jobs.php` tạo bảng `bow_facebook_crawl_jobs` + `bow_facebook_crawl_job_results`.

---

## 11. Tài liệu liên quan

- [facebook-crawler.md](facebook-crawler.md) — Cách tiếp cận CDP (Chrome DevTools Protocol) cũ, giữ lại làm reference.
- [nhanh-import-pipeline.md](nhanh-import-pipeline.md) — Pipeline import sản phẩm (pattern chuẩn hoá → validate → ghi catalog, tương tự áp dụng cho sách từ Facebook).
- [bookpress-product-audit.md](bookpress-product-audit.md) — Màn hình kiểm duyệt sản phẩm (áp dụng cho sách import từ Facebook).
- [dashboard-menu.md](dashboard-menu.md) — Cấu trúc menu Seller Center.
