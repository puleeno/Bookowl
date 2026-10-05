# Bookowl — Tổng Quan Dự Án

## 1. Giới thiệu

**Bookowl** là nền tảng cộng đồng sách trực tuyến dành cho thị trường Việt Nam, kết hợp mạng xã hội đọc sách, chợ mua bán sách (mới & cũ), đấu giá sách hiếm, và trung tâm quản lý bán hàng đa kênh cho người kinh doanh sách.

Bookowl **không phải một ứng dụng riêng** — nó là một hệ thống tính năng (feature set) chạy trên nền **PrestoWorld** + **Witals Framework**:

```
┌─────────────────────────────────────────────┐
│  Bookowl  (6 modules nghiệp vụ)             │
├─────────────────────────────────────────────┤
│  PrestoWorld  (framework/presto)            │
│  Schema · Gutenberg · Search · Admin        │
├─────────────────────────────────────────────┤
│  Witals Framework  (framework/witals)       │
│  Container · HTTP · Module · Context        │
└─────────────────────────────────────────────┘
```

Ba định hướng kiến trúc cốt lõi:

| # | Định hướng | Nghĩa là gì |
|---|---|---|
| 1 | **Partial Hybrid Rendering** | HTML render server-side, chỉ "đánh bừng" (hydrate) những vùng cần tương tác. Không phải SPA thuần, cũng không phải SSR tĩnh. |
| 2 | **AI tự build (rule/template engine)** | Không gọi LLM vendor nào (không Gemini, không OpenAI). Toàn bộ tóm tắt / gợi ý / trích xuất đơn hàng chạy bằng quy tắc + mẫu câu ngôn ngữ **viết bằng PHP**. |
| 3 | **Module hóa theo Witals** | Mỗi miền nghiệp vụ là một module có `manifest.json`, `Module.php`, `migrations/`, `routes/`, `views/` riêng. |

---

## 2. Mục tiêu sản phẩm

| Mục tiêu | Mô tả |
|---|---|
| Cộng đồng | Không gian chia sẻ, review, thảo luận sách cho độc giả Việt Nam |
| Thương mại | Kết nối người bán và người mua sách mới, cũ trực tiếp trên nền tảng |
| Đấu giá | Tổ chức phiên đấu giá sách hiếm, sách sưu tầm minh bạch |
| Seller Tools | Bộ công cụ quản lý bán hàng đa kênh (Bookowl + MXH + sàn TMĐT) |
| AI nội bộ | Trợ lý tóm tắt sách, gợi ý đọc, soạn review, tạo đơn nháp từ hội thoại |

---

## 3. Đối tượng người dùng

### 3.1 Độc giả (Reader)
- Tìm kiếm, review, trao đổi sách
- Tham gia câu lạc bộ đọc sách, sự kiện offline
- Mua sách mới, sách cũ, đặt giá sách hiếm

### 3.2 Người bán sách (Seller)
- Nhà sách, tiệm sách cũ, cá nhân thanh lý sách
- Vận hành gian hàng đa kênh: Bookowl, Facebook, Instagram, TikTok, Zalo, Shopee
- Quản lý đơn hàng, kho sách, chat với khách

### 3.3 Câu lạc bộ sách (Book Club)
- Tổ chức, quản lý CLB đọc sách
- Tổ chức sự kiện, buổi thảo luận tác giả

---

## 4. Phạm vi tính năng (MVP)

> Mức render: `SSR` = HTML tĩnh · `E` = progressive enhancement · `I` = island (hydrate) · `L` = live (island + realtime)

### Người dùng / Độc giả

| # | Tính năng | Mức render | Module |
|---|---|---|---|
| 4.1 | Social Feed — bài viết sách theo danh mục | SSR + E | `bookowl-social` |
| 4.2 | Stories Bar — lọc nhanh theo chủ đề | SSR + E | `bookowl-social` |
| 4.3 | Mua sách — checkout từ bài viết hoặc trang sách | SSR + I | `bookowl-trade` |
| 4.4 | Đọc thử — xem trước chương mẫu | SSR | `bookowl` |
| 4.5 | Đấu giá sách — đặt giá, theo dõi realtime | SSR + L | `bookowl-auction` |
| 4.6 | Câu lạc bộ — follow CLB, đăng ký sự kiện | SSR + E | `bookowl-social` |
| 4.7 | Đánh giá sách — review + chấm sao | SSR + E | `bookowl-social` |
| 4.8 | Trợ lý sách (Book Assistant) | I | `bookowl-ai` |
| 4.9 | Sách Nói — nghe audio tóm tắt | I | `bookowl-ai` |
| 4.10 | Tìm kiếm — sách, tác giả, bài viết | I | `bookowl` |
| 4.11 | Thông báo — đơn hàng, bình luận, sự kiện | SSR + L | `bookowl-social` |
| 4.12 | Hồ sơ cá nhân — đơn hàng, bài đã lưu | SSR + E | `bookowl-trade` |

### Người bán / Seller

| # | Tính năng | Mức render | Module |
|---|---|---|---|
| 4.13 | Seller Center — khu vực quản lý bán hàng | SSR + I | `bookowl-trade` |
| 4.14 | Đăng sách — tạo listing lên cộng đồng | I | `bookowl` |
| 4.15 | Quản lý kho — nhập/xuất, tồn kho, lô hàng cân | I | `bookowl-trade` |
| 4.16 | Chat đơn hàng đa kênh — 8 kênh trong 1 inbox | I + L | `bookowl-trade` |
| 4.17 | Tạo đơn từ chat — AI trích xuất đơn nháp | I + L | `bookowl-ai` + `bookowl-trade` |
| 4.18 | Quản lý đơn hàng — xác nhận, giữ đơn, gộp đơn | I | `bookowl-trade` |
| 4.19 | BookPress — website cửa hàng tên miền riêng | SSR | `bookowl-press` |
| 4.20 | Dashboard — doanh thu, đơn hàng, hiệu suất | SSR + I | `bookowl-trade` |
| 4.21 | Tạo phiên đấu giá | SSR + I | `bookowl-auction` |

---

## 5. Luồng người dùng chính

### 5.1 Luồng mua sách (Partial Hybrid)

```
GET / (trang chủ — SSR: shell + PostCard render tại server)
  │  Người dùng bấm CTA "Đặt Ngay"
  │  → progressive enhancement, KHÔNG reload trang
  ▼
<bow-checkout> island hydrate (mức I)
  │  điền thông tin giao hàng, chọn thanh toán
  │  → POST /api/bookowl/orders
  ▼
Tạo Order (status=pending) + mở hội thoại bookowl với shop
  │  ghi bow_notifications, bow_stream_events
  ▼
Trả HTML fragment OrderCard → swap vào island (partial update)
```

### 5.2 Luồng đấu giá (Live)

```
GET /auctions/{slug} — SSR toàn bộ trang + đồng hồ đếm ngược (island)
  │  Người dùng nhập giá → validate client
  │  → POST /api/bookowl/auctions/{id}/bids
  ▼
BidPlacer mở transaction → kiểm tra giá → ghi bw_bids
  │  phát event vào bow_stream_events (channel: auction.{id})
  ▼
Tất cả client đang mở trang poll cursor → nhận giá mới → swap bảng giá (mức L)
```

### 5.3 Luồng bán hàng (Seller)

```
GET /seller — Seller Center (SSR layout + island theo tab)
  ├─ /seller/orders      → island bảng đơn + drawer chi tiết
  ├─ /seller/inventory   → island bảng tồn kho, nhập/xuất
  ├─ /seller/inbox       → island ChatOrderCenter (live)
  └─ /seller/bookpress   → cấu hình subsite
```

### 5.4 Luồng AI — đơn nháp từ chat

```
Khách nhắn tin trên bất kỳ kênh nào (Facebook / Zalo / TikTok / ...)
   │
   ▼
POST /api/bookowl/webhooks/{channel}   (hoặc long-poll từ inbox)
   │
   ▼
OrderDrafter (rule/template engine, PHP thuần)
   ├─ TextNormalizer      — chuẩn hóa tiếng Việt, số, viết tắt
   ├─ IntentClassifier    — chấm điểm intent: place_order / ask_price / ...
   ├─ EntityExtractor    — tên sách, số lượng, SĐT, email, địa chỉ, tên người nhận
   ├─ BookMatcher        — khớp tên sách → book_id qua Search + fuzzy match
   └─ TemplateComposer   — dựng câu trả lời + payload đơn nháp
   │
   ▼
Tạo Order { status: 'draft', drafted_by_bookowl: true, ai_confidence: {...} }
   │
   ▼
Seller xem lại (field có confidence thấp bị đánh dấu) → Xác nhận / Sửa
```

---

## 6. Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| Ngôn ngữ chính | PHP `^8.1` |
| Framework lõi | Witals Framework (`framework/witals`, submodule) |
| Nền tảng dùng chung | PrestoCMS (`framework/presto`) — Schema, Gutenberg, Search, Admin, ClassicTheme |
| Domain nghiệp vụ | Bookowl (`packages/bookowl`) — 6 module, namespace `Bookowl\` |
| Cơ sở dữ liệu | Cycle Database — PostgreSQL (chính), MySQL/SQLite (fallback) |
| Render server-side | Gutenberg block renderer (`BlockParser` → `BlockRenderer`) |
| Theme | Block theme Witals (`theme.json`, `templates/*.html`, `parts/*`) |
| Dashboard | **Repo riêng** `BookowlDashboard` — block theme, UI-only, gọi JSON API |
| Client islands | TypeScript thuần + Custom Elements, build bằng Vite |
| Realtime | Cursor-based long-poll (`bow_stream_events`) — không cần WebSocket |
| Search | Search module — `TNTSearchAdapter` / Typesense / Meilisearch |
| Icon | Lucide (qua sprite do theme phát) |
| Test | PHPUnit |

> **Không còn phụ thuộc**: `@google/genai`, Gemini API, `GEMINI_API_KEY`, Express, React runtime ở phía người dùng.

---

## 7. Ba lớp triển khai

Bookowl không phải một khối code lớn. Nó là **ba lớp** với ranh giới phụ thuộc một chiều:

| Lớp / Repo | Nội dung | Quy tắc |
|---|---|---|
| **PrestoCMS** — `framework/witals`, `framework/presto/modules` | Container, HTTP, module manager, Schema, Gutenberg, Search, Admin | Sạch tuyệt đối: không có khái niệm sách/đơn/seller. Không `use Bookowl\` |
| **Bookowl domain** — `packages/bookowl` | 6 module nghiệp vụ, mọi bảng `bow_*`, engine AI, đơn hàng, chat, đấu giá, BookPress | Chỉ phụ thuộc xuống lớp common. Không code trình bày |
| **BookowlDashboard** — repo riêng | Toàn bộ Seller Center dạng block theme + islands TypeScript | UI-only. Truy vấn qua `api/bookowl/*`, không có SQL, không `require` domain |

Ba repo lớn: `Bookowl` (lõi + domain), `BookowlDashboard` (theme dashboard). Theme mặt đọc (`content/themes/bookowl`) nằm trong repo lõi vì nó phụ thuộc trực tiếp khối Gutenberg tùy biến.

Chi tiết sơ đồ và quy tắc cấm: `specs/architecture.md` §1.1.

---

## 8. Cấu trúc dự án

```
Bookowl/                            # repo lõi + domain
├── framework/witals/               # framework lõi (submodule) — sạch nghiệp vụ
├── framework/presto/modules/       # PrestoCMS common: Admin, ClassicTheme,
│                                   #   Gutenberg, Schema, Search — KHÔNG có code sách
│
├── packages/bookowl/modules/       # ← TOÀN BỘ nghiệp vụ sách (namespace Bookowl\)
│   ├── Bookowl/                    # bookowl — catalog sách, taxonomy, khối render, hybrid runtime
│   ├── BookowlSocial/              # bookowl-social — feed, stories, bình luận, CLB, thông báo
│   ├── BookowlTrade/               # bookowl-trade — đơn hàng, checkout, kho, chat đa kênh,
│   │                               #   SellerCenterApi (JSON, không có UI)
│   ├── BookowlAuction/             # bookowl-auction — phiên đấu giá, đặt giá, realtime
│   ├── BookowlAi/                  # bookowl-ai — engine rule/template, assistant, soạn review, đơn nháp
│   └── BookowlPress/               # bookowl-press — subsite BookPress, multi-tenant domain
│
├── resources/bookowl/              # nguồn client islands dùng chung (Vite)
│   └── islands/src/
│       ├── main.ts                 # entry, đăng ký custom elements
│       ├── partials.ts             # fetch + swap HTML fragment
│       ├── state.ts                # đọc state từ <script type="application/json">
│       └── islands/                # bow-feed, bow-checkout, bow-chat, bow-assistant, ...
│
├── content/themes/bookowl/         # block theme mặt đọc (nằm trong repo lõi)
│   ├── theme.json
│   ├── templates/bookowl-*.html
│   └── parts/bookowl-*.html
│
├── public/assets/bookowl/          # output Vite (được gitignore)
├── app/                            # bootstrap, controller dùng chung
├── config/                         # bookowl.php, bookowl-ai.php
├── database/migrations/            # migration của Bookowl (SchemaMigrationManager quét thư mục này)
└── specs/                          # tài liệu này

BookowlDashboard/                   # ← REPO RIÊNG: toàn bộ Seller Center
├── theme.json                      # theme Witals, khai báo template dashboard
├── templates/                      # bow-dashboard, bow-orders, bow-inbox, bow-inventory, ...
├── parts/                          # khối layout dùng chung
├── src/islands/                    # TypeScript: charts-less dashboard, order table, chat
└── package.json                    # build độc lập, không phụ thuộc repo lõi
```

Quy tắc đặt code:

| Loại code | Vị trí | Namespace |
|---|---|---|
| Tính năng nghiệp vụ Bookowl | `packages/bookowl/modules/<Module>/` | `Bookowl\<Module>\` |
| Tiện ích framework dùng chung | `framework/witals/src/` | `Witals\Framework\` |
| PrestoCMS common module | `framework/presto/modules/<Module>/` | `PrestoWorld\Modules\<Module>\` |
| Controller dùng chung / bootstrap | `app/` | `App\` |
| Seller Center UI | `../BookowlDashboard/` | `Dashboard\` (TS) — không có PHP |

> Vị trí module đã đổi khỏi `framework/presto/modules/Bookowl*` sang `packages/bookowl/modules/` để giữ PrestoCMS common sạch. Cơ chế nạp path mới cần xác minh với `ModuleManager` — xem `specs/architecture.md` §7.11.

---

## 9. Môi trường & Triển khai

| Lệnh | Tác dụng |
|---|---|
| `php presto serve` | Chạy dev server |
| `php presto db:init` | Tạo bảng lõi (`pw_posts`, `pw_terms`, ...) |
| `php presto migrate` | Chạy migration trong `database/migrations/` |
| `php presto db:verify` | Kiểm tra schema (9 bảng lõi) |
| `php presto bow:seed` | Nạp dữ liệu mẫu cho Bookowl |
| `php presto bow:reindex` | Đồng bộ search index cho sách |
| `php presto bow:ai:warm` | Nạp cache sẵn cho rule/template engine |

### Biến môi trường

| Biến | Mặc định | Mô tả |
|---|---|---|
| `PW_TABLE_PREFIX` | `pw_` | Prefix bảng lõi |
| `BOW_PREFIX` | `bow_` | Prefix bảng nghiệp vụ Bookowl |
| `BOW_RENDER_DEFAULT_TIER` | `enhance` | Mức render mặc định |
| `BOW_AI_RULESET_VERSION` | `1.0.0` | Phiên bản bộ quy tắc AI (khoá cache) |
| `BOW_AI_MIN_CONFIDENCE` | `0.65` | Ngưỡng tin cậy để auto-fill trường đơn |
| `BOW_STREAM_POLL_INTERVAL` | `4000` | Chu kỳ poll (ms) phía client |

> `GEMINI_API_KEY` **đã bị loại bỏ hoàn toàn**.