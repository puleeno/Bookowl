# Bookowl — Kiến Trúc Hệ Thống

## 1. Tổng quan kiến trúc

Bookowl chạy hoàn toàn trong PHP trên PrestoWorld. Không có tiến trình Node.js ở runtime, không có SPA thuần — HTML được render tại server bằng Gutenberg block renderer, rồi **một phần nhỏ** được hydrate phía client.

```
┌──────────────────────────────────────────────────────────────┐
│                        BROWSER                              │
│  ┌────────────────────────────────────────────────────────┐  │
│  │  HTML SSR đã có sẵn từ server (PostCard, BookCard...) │  │
│  │  ┌──────────────────────────────────────────────┐      │  │
│  │  │  <bow-island data-tier="island">              │      │  │
│  │  │    HTML SSR bên trong  +  component hydrated  │      │  │
│  │  │  </bow-island>                                 │      │  │
│  │  └──────────────────────────────────────────────┘      │  │
│  │  data-bow-action="like|save|follow|add-to-cart"        │  │
│  │  → event delegation, fetch JSON, swap fragment          │  │
│  └────────────────────────────────────────────────────────┘  │
│         ▲ fetch (same-origin)          ▲ long-poll cursor    │
└─────────┼─────────────────────────────┼──────────────────────┘
          │                             │
┌─────────▼─────────────────────────────▼──────────────────────┐
│                    Witals Framework                          │
│  Container · Http\Request/Response · Module\ModuleManager     │
│  Context\ContextLoader · Support\Assets\AssetRegistry         │
├───────────────────────────────────────────────────────────────┤
│                        PrestoWorld                            │
│  Schema (PostTypeSchemaManager, PostRepository)              │
│  Gutenberg (BlockParser, BlockRenderer, ThemeJson)           │
│  Search (SearchEngine, PW_Query)                             │
│  Admin (SkinManager)                                          │
├───────────────────────────────────────────────────────────────┤
│                     Bookowl (6 modules)                       │
│                                                              │
│  Bookowl ──┬── BookowlAi ──┬── BookowlTrade ── BookowlPress  │
│            ├── BookowlSocial                                │
│            └── BookowlAuction                               │
│                                                              │
│  Ai\Engine\  (rule/template thuần PHP — KHÔNG LLM)           │
└───────────────────────────────────────────────────────────────┘
          │
┌─────────▼────────────────────────────────────────────────────┐
│  Cycle Database — PostgreSQL / MySQL / SQLite                │
│  pw_posts · pw_post_book · pw_terms · bow_* · bow_ai_*       │
└──────────────────────────────────────────────────────────────┘
```

### 1.1 Ranh giới repository — quy tắc bất di bất dịch

Bookowl gồm **ba lớp triển khai riêng biệt**. Quy tắc số 1 của kiến trúc:

> **Code dùng chung của PrestoCMS không bao giờ được biết đến sách, người bán, đơn hàng hay bất kỳ khái niệm nghiệp vụ Bookowl nào.**
> Chiều phụ thuộc chỉ được đi từ domain về common, không bao giờ đi ngược lại.

```
┌─ Repo 1: Bookowl (repo này) ─────────────────────────────────┐
│                                                                │
│  framework/witals/        ← framework lõi (git submodule)    │
│  framework/presto/modules/← PrestoCMS common:                 │
│                             Admin · ClassicTheme · Gutenberg   │
│                             Schema · Search                    │
│                             ❌ không có code sách              │
│                                                                │
│  packages/bookowl/modules/ ← TOÀN BỘ nghiệp vụ sách:         │
│                             Bookowl · BookowlAi               │
│                             BookowlSocial · BookowlAuction    │
│                             BookowlTrade · BookowlPress        │
│                                                                │
│  content/themes/bookowl/   ← theme mặt đọc cho người đọc      │
│  resources/bookowl/        ← client islands (Vite) dùng chung │
└────────────────────────────────────────────────────────────────┘
                    ▲ chỉ đọc contract / gọi API
┌─ Repo 2: BookowlDashboard (repo riêng) ────────────────────────┐
│  Block theme Witals. Đây là toàn bộ Seller Center.            │
│  KHÔNG chứa nghiệp vụ, KHÔNG có bảng riêng, KHÔNG gọi DB.    │
│  Chỉ: theme.json · templates/ · parts/ · islands TS · UI     │
│  Tiêu thụ qua REST/JSON API + hook của Bookowl domain.        │
└────────────────────────────────────────────────────────────────┘
```

| Lớp | Sở hữu gì | Không được chứa |
|---|---|---|
| `framework/witals` | Container, HTTP, module manager, assets, console | Bất kỳ khái niệm `book`, `order`, `seller` |
| `framework/presto/modules` | PostTypeSchema, block parser/renderer, search adapter, admin skin, classic theme | Nghiệp vụ sách; `theme.json` mặc định không khai báo khối sách |
| `packages/bookowl` | Toàn bộ `bow_*` tables, workflow đơn hàng, engine AI, chat, đấu giá, BookPress | Không gọi code ngoài `framework/` và `app/` |
| `content/themes/bookowl` | Layout mặt đọc, templates, khối trình bày | Truy vấn DB trực tiếp; workflow |
| `BookowlDashboard` (repo riêng) | Seller Center UI, islands, các trang quản trị | Truy vấn DB; migration; service class |

Hệ quả bắt buộc:

- Một module của PrestoCMS **không được** `use` bất kỳ namespace `Bookowl\` nào. CI phải chặn vi phạm này (§9.2).
- `packages/bookowl` được nạp như **module path ngoài framework**. Cơ chế đăng ký path thuộc `ModuleManager` của Witals — hiện submodule chưa init nên chưa xác minh được; xem §7.
- `BookowlDashboard` chỉ biết **contract HTTP**, không biết SQL. Đổi schema `bow_*` không được phá vỡ dashboard.
- Dashboard không được `require` code trong `packages/bookowl`; mọi dữ liệu đi qua endpoint `api/bookowl/*` (§5.2).

---

## 2. Phân tầng module

Sáu module, tuân thủ `docs/module-guide.md`. Tên trong `manifest.json` là kebab-case; namespace là PascalCase.

> **Vị trí:** tất cả nằm trong `packages/bookowl/modules/<PascalCase>/`, namespace gốc `Bookowl\`.
> Không module nào nằm trong `framework/presto/modules/` — thư mục đó là PrestoCMS common và phải sạch nghiệp vụ sách.

| Manifest name | Path | Namespace | Priority | Type | Phụ thuộc | `provides` |
|---|---|---|---|---|---|---|
| `bookowl` | `packages/bookowl/modules/Bookowl/` | `Bookowl\Catalog\` | 65 | support | `schema`, `search`, `gutenberg` | `bookowl.catalog`, `bookowl.render`, `bookowl.blocks` |
| `bookowl-ai` | `packages/bookowl/modules/BookowlAi/` | `Bookowl\Ai\` | 67 | support | `bookowl`, `search` | `bookowl.ai.engine`, `bookowl.ai.assistant` |
| `bookowl-social` | `packages/bookowl/modules/BookowlSocial/` | `Bookowl\Social\` | 68 | support | `bookowl`, `schema` | `bookowl.feed`, `bookowl.clubs`, `bookowl.notifications` |
| `bookowl-auction` | `packages/bookowl/modules/BookowlAuction/` | `Bookowl\Auction\` | 70 | support | `bookowl` | `bookowl.auctions` |
| `bookowl-trade` | `packages/bookowl/modules/BookowlTrade/` | `Bookowl\Trade\` | 72 | support | `bookowl`, `bookowl-ai` | `bookowl.orders`, `bookowl.omni`, `bookowl.seller` |
| `bookowl-press` | `packages/bookowl/modules/BookowlPress/` | `Bookowl\Press\` | 85 | theme | `bookowl`, `bookowl-trade` | `bookowl.press` |

Thứ tự nạp đảm bảo: catalog (`bookowl`) → AI (cần catalog để khớp sách) → social/auction → trade (cần AI để tạo đơn nháp) → press (theme, nạp cuối).

> `bookowl-trade` cung cấp **contract + endpoint** cho Seller Center. Toàn bộ UI Seller Center nằm ở repo `BookowlDashboard`, không nằm trong module này.

### 2.1 Ranh giới trách nhiệm

```
Bookowl/                     BookowlAi/
├─ Catalog/                  ├─ Engine/Normalizer      (TextNormalizer)
│  ├─ BookRepository         ├─ Engine/Intent          (IntentClassifier)
│  ├─ BookQueryService       ├─ Engine/Entity          (EntityExtractor,
│  └─ BookConditionResolver  │                          QuantityParser,
├─ Taxonomy/                 │                          AddressParser)
│  Genre · Publisher         ├─ Engine/Matcher         (BookMatcher)
│  Condition · City           ├─ Engine/Composer        (TemplateComposer)
├─ Seller/                   ├─ Engine/Generator       (Summarizer,
│  SellerRepository          │                          ReviewGenerator,
│  SellerProfileService      │                          Recommender)
├─ Inventory/                ├─ Engine/Drafter         (OrderDrafter)
│  InventoryService          ├─ Engine/Guard           (ResponseGuard)
├─ Render/                   ├─ Cache/AiCache
│  HybridDecorator            ├─ Feedback/FeedbackStore
│  HybridContentRenderer      └─ Console/               (bow:ai:warm, bow:ai:tune)
│  IslandRegistry
│  FragmentRenderer
└─ Blocks/                   BookowlSocial/
   (đăng ký khối Gutenberg)   ├─ Feed/FeedRepository · FeedQuery
                             ├─ Story/StoryBarService
                             ├─ Comment/CommentRepository
                             ├─ Club/ClubRepository · EventService
                             ├─ Review/ReviewRepository
                             ├─ Reaction/ReactionRepository
                             └─ Notification/NotificationService
                             BookowlAuction/
                             ├─ Auction/AuctionRepository · AuctionService
                             ├─ Bid/BidPlacer · BidQuery
                             └─ Stream/StreamNotifier
BookowlTrade/
                             ├─ Order/OrderRepository · OrderWorkflow
                             ├─ Order/OrderDrafterBridge (gọi BookowlAi)
                             ├─ Checkout/CheckoutService
                             ├─ Inventory/BulkInventoryService · WeightLotService
                             ├─ Omni/ConversationRepository · MessageService
                             ├─ Omni/ChannelRegistry (8 kênh)
                             └─ Seller/SellerCenterApi   ← chỉ contract + controller
                                          (JSON API cho repo BookowlDashboard,
                                           KHÔNG có view/UI ở đây)
                             BookowlPress/
                             ├─ Store/StoreRepository · DomainResolver
                             └─ Render/PressThemeRenderer
```

> Dòng `Seller/SellerCenterApi` là **API-only**. Tĩnh phân phối của nó: mọi template, island và logic trình bày của Seller Center nằm ở repo `BookowlDashboard` (§1.1). Module này chỉ trả JSON và nhận intent từ UI.

### 2.2 Giao tiếp giữa các module

Theo `docs/module-guide.md`: **không gọi trực tiếp giữa các module**. Dùng:

1. **Container binding** — `$this->app->make(BookRepository::class)`
2. **Hooks** — `add_action('bookowl.order.created', ...)`, `apply_filters('bookowl.book.price_display', $price, $book)`
3. **Shared contract** — module `bookowl` định nghĩa interface, module khác implement

```php
// Bookowl/Contracts/CatalogProvider.php  (định nghĩa ở module bookowl)
interface CatalogProvider
{
    public function findBook(int $bookId): ?Book;
    public function searchBooks(string $query, int $limit = 10): array;
    public function resolveCondition(string $slug): ?BookCondition;
}
```

`bookowl-trade` phụ thuộc vào interface này, không phụ thuộc vào `BookRepository` cụ thể.

---

## 3. Partial Hybrid Rendering

### 3.1 Nguyên tắc

1. **Server render là mặc định.** Mọi nội dung người dùng cần đọc đều có trong HTML trả về. Không phụ thuộc JavaScript để hiển thị nội dung.
2. **Hydrate có chọn lọc.** Chỉ những vùng cần tương tác mới trở thành island. Mỗi island có một `<script type="application/json">` state riêng.
3. **Một payload JS duy nhất.** Mọi island dùng chung một entry point; island nặng (`bow-chat`, `bow-checkout`) dùng `import()` động.
4. **Không khung JS lớn.** Không React, không Vue. Custom Elements + TypeScript thuần (~15 KB gzip cho core runtime).
5. **CSP nghiêm ngặt.** Kernel đang đặt `script-src 'self'` — **không được inject inline script**. State truyền qua thẻ `application/json`.

### 3.2 Bốn mức render

Mỗi bề mặt (surface) được gán một mức. Mức nằm trong thuộc tính `data-bow-tier`.

| Mức | Tên | Server gửi | Client làm | Phù hợp |
|---|---|---|---|---|
| `ssr` | Static | HTML đầy đủ | Không JS | SEO, trang danh mục, trang sách, landing BookPress, trang CLB |
| `enhance` | Progressive | HTML đầy đủ + `data-bow-action` | Event delegation, `fetch` JSON, swap vi mục | Like, save, follow, lọc Stories, đổi filter |
| `island` | Island | HTML bên trong `<bow-*>`, skeleton nếu dưới fold | `customElements.define` + `connectedCallback` | Checkout, tìm kiếm, drawer bình luận, dashboard |
| `live` | Live | Island + cursor khởi tạo | Như `island` + long-poll | Chat inbox, bảng đặt giá, chuông thông báo |

Ánh xạ surface → mức:

| Surface | Route | Mức | Island |
|---|---|---|---|
| Trang chủ / feed | `/` | `enhance` | — |
| Trang sách | `/sach/{slug}` | `enhance` | — |
| Đọc thử | `/sach/{slug}/doc-thu` | `ssr` | — |
| Cửa hàng | `/cua-hang` | `enhance` | — |
| Checkout | `/thanh-toan` | `island` | `bow-checkout` |
| Tìm kiếm | `/tim-kiem` | `island` | `bow-search` |
| Drawer bình luận | mọi trang | `island` | `bow-comments` |
| Trợ lý sách | modal | `island` | `bow-assistant` |
| Đấu giá — danh sách | `/dau-gia` | `enhance` | `bow-countdown` |
| Đấu giá — chi tiết | `/dau-gia/{slug}` | `live` | `bow-bid-panel` |
| CLB | `/clb`, `/clb/{slug}` | `enhance` | `bow-rsvp` |
| CLB — sự kiện | `/clb/{slug}/su-kien/{id}` | `island` | `bow-rsvp` |
| Hồ sơ | `/tai-khoan` | `enhance` | — |
| Thông báo | dropdown | `live` | `bow-notifications` |
| Messages (reader) | `/tin-nhan` | `island` | `bow-chat` |
| Seller Center — đơn | `/seller/orders` | `island` | `bow-orders` |
| Seller Center — kho | `/seller/inventory` | `island` | `bow-inventory` |
| Seller Center — inbox | `/seller/inbox` | `live` | `bow-inbox` |
| Seller Center — dashboard | `/seller` | `island` | `bow-dashboard` |
| Seller Center — kho theo tấn | `/seller/inventory/tons` | `island` | `bow-inventory` |
| Seller Center — BookPress | `/seller/bookpress` | `island` | `bow-press` |
| Seller Center — placeholder | `/seller/promotions`, `/seller/events`, `/seller/stats` | `ssr` | — |
| Tạo đăng sách (+phiên đấu giá) | `/seller/dang-sach` | `island` | `bow-book-form` |
| Đấu giá — quản lý của tôi | `/dau-gia?mine=1` | `enhance` | `bow-auction-feed` |
| BookPress subsite | `*.domain` | `ssr` + `enhance` | — |

> Nhóm route `/seller/*` do **repo `BookowlDashboard`** render qua template Witals của theme đó. Module `bookowl-trade` chỉ khai báo route + controller trả JSON; không có template cho nhóm route này trong `content/themes/bookowl`.

### 3.3 Đường đi của một request render

```
Request vào App\Http\Kernel::handle()
  │
  ├─① Router (routes/*.php + routes trong manifest.json của Bookowl)
  │     → Bookowl dùng manifest routes (ModuleManager::registerModuleRoutes)
  │     Ưu tiên PRIORITY_MODULE nên đánh bại route mặc định
  │
  ├─② ContextLoader (Witals Context) — chỉ dùng cho theme templates,
  │     Bookowl KHÔNG đăng ký context để tránh tranh chấp với ③
  │
  └─③ PageService → ThemeEngineFactory
        │
        ├─ ThemeType::CLASSIC → ClassicThemeEngine
        └─ ThemeType::BLOCK   → BlockThemeEngineAdapter → Gutenberg\Module::renderTemplate()
              │
              ├─ BlockParser::parse('<theme>/templates/bookowl-home.html')
├─ BlockRenderer::render($blocks)
              │     ├─ decorateRecursive(): LayoutDecorator, StyleDecorator (Gutenberg)
              │     │        └─ Bookowl thêm HybridDecorator cho khối core/*
              │     ├─ registry['bookowl/feed']  → callback( attrs, innerHTML )
              │     │        └─ IslandRegistry::wrap() gắn data-bow-*, FragmentRenderer
              │     │        ⚠ khối trong registry KHÔNG đi qua decorator
              │     └─ BlockFactory::create() → $instance->render($context)
              │
              └─ RenderedContent { body, styles, complete:false }
                    → HybridContentRenderer::render()   ← Bookowl, tầng document
                          └─ IslandRegistry::hydrate(body): chèn state, skeleton, enqueue
                    → PageRenderer → HtmlComposer::compose()
```

**Quyết định quan trọng:** `ContextLoader` và `Gutenberg\Module::renderTemplate()` cùng đọc `<theme>/templates/`. Bookowl chọn **Gutenberg là chủ sở hữu duy nhất** của các template `bookowl-*`, và **không** đăng ký context cho các route đó — tránh việc hai pipeline trả về hai document khác nhau cho cùng một URL.

### 3.4 Khối Gutenberg của Bookowl

Đăng ký qua `BlockRenderer::register()` trong `Bookowl\Module::register()`:

| Tên khối | Server render | Tier mặc định |
|---|---|---|
| `bookowl/feed` | Vòng lặp PostCard + phân trang | `enhance` |
| `bookowl/post-card` | 1 bài viết + BookCard + CTA | `enhance` |
| `bookowl/story-bar` | 6 danh mục Stories | `enhance` |
| `bookowl/book-card` | Card sách (bìa, giá, tình trạng) | `enhance` |
| `bookowl/book-grid` | Lưới sách có phân trang + filter | `enhance` |
| `bookowl/book-detail` | Trang sách đầy đủ | `enhance` |
| `bookowl/sample-reader` | Khung đọc thử | `ssr` |
| `bookowl/checkout` | Island checkout | `island` |
| `bookowl/search-panel` | Island tìm kiếm | `island` |
| `bookowl/assistant` | Island trợ lý sách | `island` |
| `bookowl/auction-grid` | Danh sách phiên đấu giá + đếm ngược | `enhance` |
| `bookowl/auction-detail` | Chi tiết phiên + bảng giá | `live` |
| `bookowl/club-grid` | Danh sách CLB | `enhance` |
| `bookowl/review-list` | Danh sách review + chấm sao | `enhance` |
| `bookowl/order-list` | Đơn hàng (reader hoặc seller) | `enhance` |
| `bookowl/seller-nav` | Điều hướng Seller Center | `ssr` |
| `bookowl/dashboard` | Island dashboard | `island` |
| `bookowl/inbox` | Island chat đa kênh | `live` |
| `bookowl/inventory` | Island kho hàng | `island` |
| `bookowl/press-hero` | Hero BookPress | `ssr` |

### 3.5 Hai tầng hybrid: block-level và document-level

Cơ chế thật của Gutenberg quy định tranh chấp kiến trúc ở đây:

```php
// framework/presto/modules/Gutenberg/Renderer/Decorators/BlockDecoratorInterface.php
interface BlockDecoratorInterface
{
    public function decorate(array &$block): void;   // sửa MẢNG $block, không sửa HTML
}
```

`BlockRenderer::renderBlock()` gọi `decorateRecursive()` **trước**, rồi mới `BlockFactory::create()` và render. Hệ quả:

1. Decorator **không** thấy HTML → không thể post-process HTML ở tầng block.
2. `renderBlock()` **return sớm** khi khối có trong registry callback (`$this->registry[$name]`), tức là **mọi khối Bookowl đăng bằng `register()` đều không đi qua decorator**.

Vì vậy hybrid tách làm hai tầng riêng biệt.

#### Tầng 1 — `HybridDecorator` (block-level, cho khối `core/*` của theme)

```php
// packages/bookowl/modules/Bookowl/Render/HybridDecorator.php
namespace Bookowl\Catalog\Render;

use PrestoWorld\Modules\Gutenberg\Renderer\Decorators\BlockDecoratorInterface;

final class HybridDecorator implements BlockDecoratorInterface
{
    public function __construct(private IslandRegistry $islands) {}

    public function decorate(array &$block): void
    {
        $attrs  = &$block['attrs'];
        $tier   = $attrs['tier'] ?? null;

        if ($tier === null) {
            return;                       // khối SSR tĩnh — không đụng tới
        }

        $island = $this->islands->resolve($block['blockName'], $attrs);

        $attrs['bow_island']     = $island->name();          // vd: 'bow-checkout'
        $attrs['bow_tier']       = $tier;                     // island | live
        $attrs['bow_id']         = $island->stableId($block);
        $attrs['bow_deferred']   = ! $island->isAboveFold($attrs['bow_id']);
        $attrs['bow_state_src']  = $island->stateEndpoint($attrs);

        $block['classes'][] = 'bow-island';
        $block['classes'][] = 'bow-tier-' . $tier;
    }
}
```

Chỉ dùng được cho khối `core/*` mà theme Bookowl nhúng vào (`core/group`, `core/columns`, `core/query`…). Khối `bookowl/*` tự sinh thuộc tính qua `IslandRegistry::wrap()` trong callback của chính nó.

#### Tầng 2 — `HybridContentRenderer` (document-level, post-process HTML)

```php
// packages/bookowl/modules/Bookowl/Render/HybridContentRenderer.php
namespace Bookowl\Catalog\Render;

use App\Contracts\Services\ContentRenderer as ContentRendererContract;
use App\Contracts\Services\RenderedContent;

final class HybridContentRenderer implements ContentRendererContract
{
    public function __construct(
        private ContentRendererContract $inner,
        private IslandRegistry $islands,
    ) {}

    public function render(string $template, array $post = []): RenderedContent
    {
        $content = $this->inner->render($template, $post);

        return new RenderedContent(
            body:     $this->islands->hydrate($content->body),
            styles:   $content->styles,
            complete: $content->complete,   // giữ nguyên — Bookowl không ép full document
        );
    }
}
```

`RenderedContent` có constructor public (`body`, `styles`, `complete = false`) nên việc dựng lại là an toàn.

Binding trong `Bookowl\Module::register()`:

```php
use App\Contracts\Services\ContentRenderer as ContentRendererContract;
use App\Services\ContentRenderer as DefaultContentRenderer;
use PrestoWorld\Theme\ThemeEngineFactory;

$this->app->singleton(ContentRendererContract::class, fn ($app) => new HybridContentRenderer(
    new DefaultContentRenderer($app->make(ThemeEngineFactory::class)),   // lớp gốc, tự dựng
    $app->make(IslandRegistry::class),
));
```

#### Việc tầng 2 thực hiện trên HTML đã render

1. **Cân bằng thẻ island.** Quét `<bow-* …>` (không dùng regex thay thế trực tiếp — phải đếm thẻ mở/đóng để không vỡ HTML lồng nhau).
2. **Chèn state.** `<script type="application/json" data-bow-state>` từ `stateProvider` của island, hoặc nạp theo `data-bow-state-src`.
3. **Skeleton cho island dưới fold.** Thay nội dung trong island bằng `BlockInterface::renderSkeleton()` nếu `bow_deferred` — kích thước phải khớp để CLS = 0.
4. **Thu thập tài nguyên.** Island khai báo `getScripts()` / `getStyles()`; đưa vào enqueue của `AssetRegistryInterface` thay vì hardcode `<script>` như `PrestoSpaSkin` đang làm.
5. **Đánh dấu.** Thêm `data-bow-hydrated="0"` để client biết phần nào chưa gắn hành vi.

### 3.6 Runtime phía client

```
resources/bookowl/islands/
├── index.html
├── vite.config.ts            base: '/assets/bookowl/islands/', out: public/assets/bookowl/islands
├── package.json
└── src/
    ├── main.ts               đăng ký toàn bộ custom element
    ├── core/
    │   ├── registry.ts       registry island ↔ loader
    │   ├── state.ts          đọc <script type="application/json" data-bow-state>
    │   ├── partials.ts       fetchSwap(): lấy HTML fragment, thay thế node
    │   ├── enhance.ts        event delegation cho [data-bow-action]
    │   └── stream.ts         long-poll cursor client
└── islands/
        ├── bow-feed.ts       bow-comments.ts      bow-search.ts
        ├── bow-checkout.ts   bow-assistant.ts     bow-countdown.ts
        ├── bow-bid-panel.ts  bow-chat.ts
        ├── bow-notifications.ts  bow-rsvp.ts
        ├── bow-auction-feed.ts
        └── bow-book-form.ts        # dùng chung cho cả mặt đọc và form đăng sách
```

> **Islands của Seller Center nằm ở repo khác.** `bow-dashboard`, `bow-orders`, `bow-inventory`, `bow-inbox`, `bow-press` thuộc `BookowlDashboard/src/islands/`, không nằm trong cây trên. Cơ chế `readState()` và event delegation được dùng lại qua package `@bookowl/islands-core`, để không viết trùng.

**Vòng đời island:**

```
customElements.define('bow-checkout', class extends BowIsland)
   │
   ├─ connectedCallback()
   │     ├─ state = readState(this)          // từ <script type="application/json">
   │     ├─ if (!this.dataset.bowServer) render()   // chưa có HTML con → khung rỗng
   │     └─ hydrate behaviour (gắn listener, render phần động)
   │
   └─ disconnectedCallback() → dừng timer, đóng EventSource/long-poll
```

**Lazy-load island nặng:** `main.ts` chỉ đăng ký core + các island nhẹ. `bow-inbox`, `bow-chat`, `bow-dashboard` dùng `registry.register('bow-inbox', () => import('./islands/bow-inbox.ts'))` — chỉ tải khi element thật sự xuất hiện trong DOM (qua `IntersectionObserver`).

**Không hydration mismatch:** HTML island do server render; client chỉ *gắn hành vi*, không render lại toàn bộ. Vùng cần render lại (vd: sau khi bấm "Đặt ngay") thì lấy fragment từ server qua `partials.fetchSwap()`.

### 3.7 Truyền state & CSP

Kernel đặt CSP `script-src 'self'` — inline script bị chặn. Vì vậy:

```html
<!-- ❌ Không dùng -->
<script>window.__BOW__ = {...}</script>

<!-- ✅ Bookowl dùng -->
<bow-checkout data-bow-tier="island"
              data-bow-state-src="/fragment/bookowl/checkout-state?book=128">
  <script type="application/json" data-bow-state>
  {"book":{"id":128,"title":"Đắc nhân tâm","price":79000},"csrf":"a1b2c3"}
  </script>

  <!-- HTML SSR bên trong -->
  <form class="bow-checkout__form">…</form>
</bow-checkout>
```

Quy tắc:

- State **luôn** nằm trong thẻ `application/json`, không phải JS thực thi.
- Dữ liệu nhạy cảm (số điện thoại, địa chỉ của người khác) **không** nhúng vào state; client lấy qua fragment endpoint có kiểm tra quyền.
- CSRF token truyền qua header `X-Bow-Csrf` đọc từ thẻ `meta[name="bow-csrf"]`.
- Không dùng `style` attribute động cần nonce; mọi style động gắn qua CSSOM.

### 3.8 Realtime: cursor-based long-poll

Không dùng WebSocket/SSE (hạ tầng RR/FrankenPHP chưa có). Bookowl dùng **event log + cursor**:

```
Bảng: bow_stream_events (id BIGSERIAL, channel, event_type, payload JSON, created_at)
Index: (channel, id)

Publish:  StreamNotifier::publish('auction.42', 'bid.placed', ['amount'=>120000,'bidder'=>'…'])
Subscribe: GET /api/bookowl/stream/poll?channels=auction.42&since=10431&wait=20

→ Poll sạch (không có event): trả 204 sau `wait` giây → client tự poll lại
→ Có event: trả { events: [...], cursor: "10437" }
```

Client (`core/stream.ts`): poll tuần tự, backoff `1s → 5s` khi rảnh, `4s` khi bận, tự dừng khi tab ẩn (`visibilitychange`), resume bằng cursor đã lưu.

---

## 4. AI tự build — Rule/Template Engine

### 4.1 Triết lý & ràng buộc

| Ràng buộc | Thực thi |
|---|---|
| Không gọi API LLM ngoài | Không có HTTP client tới model provider trong `BookowlAi`. CI có test chặn. |
| Không cần API key | Không có `GEMINI_API_KEY` hay tương tự trong `.env` |
| Tất định (deterministic) | Cùng input + cùng `BOW_AI_RULESET_VERSION` ⇒ cùng output. Có thể unit-test. |
| Chạy offline | Chạm DB + Search module, không chạm mạng ngoài. |
| Có thể chỉnh sửa không cần deploy | Template & trọng số nằm trong `bow_ai_rules` + file `resources/bookowl/ai-templates/*.php` |
| Trung thực về độ tin cậy | Mọi trích xuất trả kèm `confidence`; dưới ngưỡng thì **không** điền, đánh dấu cần người xem lại |

### 4.2 Pipeline

```
                    ┌──────────────────────────────────────┐
  text / context ──►│ 1. TextNormalizer                   │  Unicode NFC, bỏ ký tự thừa,
                    │    - chuẩn hóa số & tiền            │  viết tắt, số tiếng Việt,
                    │    - tách từ vựng                    │  tách câu, tách từ
                    └───────────────┬──────────────────────┘
                                    ▼
                    ┌──────────────────────────────────────┐
                    │ 2. IntentClassifier                  │  chấm điểm rule → intent
                    │    - từ khoá + regex + phủ định     │  + confidence
                    └───────────────┬──────────────────────┘
                                    ▼
        ┌───────────────────────────┼───────────────────────────┐
        ▼                           ▼                           ▼
┌───────────────┐        ┌────────────────────┐      ┌────────────────────┐
│ 3a. Extractors│        │ 3b. BookMatcher    │      │ 3c. Genre/Mood     │
│ Quantity      │        │ Search + fuzzy     │      │  map từ khoá →     │
│ Phone · Email │        │ (title/author/isbn)│      │ trọng số thể loại  │
│ Address · Name│        │ → book_id + score  │      │ cho Recommender    │
└───────┬───────┘        └─────────┬──────────┘      └──────────┬─────────┘
        └───────────────────────────┼───────────────────────────┘
                                    ▼
                    ┌──────────────────────────────────────┐
                    │ 4. TemplateComposer                  │  slot {ten_sach} {so_luong}
                    │    - chọn template theo intent+mode  │  {tong_tien} {dia_chi}
                    │    - xoay biến thể câu (seed = hash) │  + biến thể tránh lặp
                    └───────────────┬──────────────────────┘
                                    ▼
                    ┌──────────────────────────────────────┐
                    │ 5. ResponseGuard                     │  chặn hứa hẹn giá/ship
                    │    + AiCache                         │  không có dữ liệu, lọc PII log
                    └──────────────────────────────────────┘
```

Mọi thành phần là class PHP thuần, **không phụ thuộc framework ngoài** ngoài `Cycle\Database` và contract của Search module. Tất cả nằm sau interface `BookowlAi\Contracts\AssistantEngine`:

```php
interface AssistantEngine
{
    public function run(AssistantRequest $request): AssistantResponse;
}

final readonly AssistantRequest
{
    public function __construct(
        public AiMode $mode,
        public string $prompt,
        public ?int $bookId,
        public array $context,       // conversation_id, moods, rating, tone…
        public string $rulesetVersion,
    ) {}
}

final readonly AssistantResponse
{
    public function __construct(
        public string $text,
        public array $sections,       // core_idea, lessons[], audience…
        public array $items,          // gợi ý sách
        public float $confidence,
        public array $meta,           // intent, matched_rule, cache_hit, elapsed_ms
    ) {}
}
```

### 4.3 Các thành phần

| Lớp | Trách nhiệm | Ghi chú triển khai |
|---|---|---|
| `Engine\Text\Normalizer` | Chuẩn hóa văn bản tiếng Việt | Unicode NFC; bảng viết tắt (`ko→không`, `dc→được`, `sp→sản phẩm`, `bh→bookowl`); số (`2tr5`→`2500000`, `1k`→`1000`, `300k`→`300000`, `hai`→`2`); chuẩn hóa khoảng trắng, bỏ ký tự lặp |
| `Engine\Token\Tokenizer` | Tách từ không dấu + giữ dạng có dấu | Dùng cho so khớp; sinh khóa so khớp `khoa` từ `khóa` |
| `Engine\Intent\IntentClassifier` | Gán intent | Mỗi intent là tập rule `{pattern, weight, negation?}` trong `bow_ai_rules`; điểm = tổng trọng số rule khớp; chuẩn hóa theo tổng trọng số khả dụng; xử lý phủ định (`không`, `chưa`, `đừng`) |
| `Engine\Entity\QuantityParser` | Số lượng | `2 cuốn`, `3 quyển`, `số lượng 1`, `mua cả bộ`, `tặng thêm 1`; mặc định 1 |
| `Engine\Entity\PhoneExtractor` | SĐT | `0\d{9}`, `(\+84|84)\d{8,10}`, `0\d{2,3}[ .\-]?\d{3}[ .\-]?\d{3,4}` |
| `Engine\Entity\EmailExtractor` | Email | Regex chuẩn + chuẩn hóa lowercase |
| `Engine\Entity\AddressExtractor` | Địa chỉ | Từ khoá mốc (`số nhà`, `đường`, `phường/xã`, `quận/huyện`, `tỉnh/thành`) + tra `bw_city` để chuẩn hóa tên tỉnh; nối lại thành 1 dòng |
| `Engine\Entity\NameExtractor` | Tên người nhận | Sau `tên là`, `tôi tên`, `anh/chị …`; loại trừ số điện thoại |
| `Engine\Matcher\BookMatcher` | Tên sách → `book_id` | `SearchEngine::search()` trước; nếu rỗng thì fuzzy: chuẩn hóa, `similar_text` + cosine token + boost theo `author_name`, `isbn13`, `sku`; ngưỡng chấp nhận `0.72`, ngưỡng mơ hồ `0.55` (→ `needs_review`) |
| `Engine\Composer\TemplateComposer` | Dựng câu | Template lưu ở `resources/bookowl/ai-templates/{mode}/{intent}.php`, trả về mảng câu; chọn câu bằng `crc32($templateKey . $seed)` |
| `Engine\Generator\Summarizer` | Tóm tắt sách | Nguồn: `description`, `excerpt`, `sample_excerpt`, metadata. Cắt câu → chấm điểm (vị trí, độ dài, tần suất từ khoá, trùng title) → chọn 3 câu đại diện → đóng khung template `ý chính / 3 bài học / đối tượng` |
| `Engine\Generator\ReviewGenerator` | Soạn review | Template theo thể loại + `rating` → tone (1–2★ tiêu cực, 3★ trung tính, 4–5★ tích cực); chèn tên sách/tác giả/NXB; cắm 1–2 emoji theo bảng; độ dài mục tiêu 150 từ, có `word_count` trong response |
| `Engine\Generator\Recommender` | Gợi ý sách | Content-based: vector hóa `genre + publisher + tags + price_bucket + rating`; cosine similarity; nếu có `moods` thì cộng trọng số từ bảng `mood → genre`; loại sách đã đọc, loài trừ tồn kho 0 |
| `Engine\Drafter\OrderDrafter` | Sinh đơn nháp | Ghép extractor + matcher; tính `ai_confidence` cho từng trường; tạo `bw_order` `status=draft`, `drafted_by_bookowl=1`; `needs_review[]` liệt kê trường dưới `BOW_AI_MIN_CONFIDENCE` |
| `Engine\Guard\ResponseGuard` | Chặn & làm sạch | Không cam kết giá/thời gian giao nếu thiếu dữ liệu thật; cắt PII khỏi log; giới hạn độ dài; chống lặp 3 lần cùng intent |
| `Cache\AiCache` | Cache kết quả | Key `sha256(mode|normalized_input|context_version|ruleset_version)`; TTL 24h cho summary/review, 10 phút cho chat; bảng `bow_ai_cache` |
| `Feedback\FeedbackStore` | Vòng lặp cải thiện | Seller sửa đơn nháp ⇒ lưu `(input_hash, output_hash, rating, corrected_payload)`; `bow:ai:tune` đề xuất nâng/hạ trọng số rule |

### 4.4 Hành vi theo `AiMode`

| `AiMode` | Input | Pipeline chính | Output |
|---|---|---|---|
| `chat` (mặc định) | câu hỏi tự do | Normalizer → Intent → (BookMatcher) → Composer | 1–3 câu tư vấn, kèm gợi ý sách nếu intent = `ask_recommendation` |
| `summary` | `book_id` | Summarizer + Composer | `{core_idea, lessons: [3], audience, source_sentences}` |
| `review_generator` | `book_id`, `rating?`, `tone?` | ReviewGenerator | `{text, word_count, tone_used}` |
| `recommendation` | `query` hoặc `moods[]` | Recommender | `items[]` kèm `score_breakdown` |
| `order_draft` | `conversation_id` | OrderDrafter | `{order, fields_confidence, needs_review[], reply_text}` |

### 4.5 Nguồn template

```
resources/bookowl/ai-templates/
├── chat/         place_order.php  ask_price.php  ask_stock.php  ask_shipping.php
│                 greet.php  thanks.php  smalltalk.php  negotiate.php  unknown.php
├── summary/      book.php
├── review/       positive.php  neutral.php  negative.php
└── order_draft/  missing_fields.php  confirmed.php
```

Mỗi file trả về `array{ id: string, text: string }`:

```php
<?php
// resources/bookowl/ai-templates/chat/place_order.php
return [
    ['id' => 'ask_name',     'text' => 'Dạ, cho em xin tên người nhận ạ?'],
    ['id' => 'ask_phone',    'text' => 'Dạ, số điện thoại để giao hàng là số nào ạ?'],
    ['id' => 'ask_address',  'text' => 'Dạ, địa chỉ nhận hàng của {ten_nguoi_nhan} là gì ạ?'],
    ['id' => 'need_book',    'text' => 'Dạ, mình đang tìm cuốn nào ạ? Cho em tên hoặc ảnh bìa nhé.'],
];
```

Cơ chế chọn câu: `Composer` lấy danh sách câu phù hợp với trạng thái thiếu dữ liệu, rồi chọn theo `crc32($templateKey . $conversationId . $turn)` — ổn định theo hội thoại nhưng không lặp nguyên hệ thống.

### 4.6 Hiệu năng

| Phép toán | Mục tiêu |
|---|---|
| `chat` (không cache) | < 40 ms |
| `summary` (cache hit) | < 10 ms |
| `summary` (cache miss) | < 120 ms |
| `order_draft` (10 tin nhắn) | < 200 ms |
| `recommendation` (limit 3, 5k sách) | < 150 ms |

Đạt được bằng: cache theo ruleset version, cache vector sách (`bw_book_vectors`), `similar_text` chỉ chạy trên tập ứng viên ≤ 50 dòng do Search trả về, và index theo `bow_stream_events`/`bow_ai_cache`.

---

## 5. Backend — Routes & Controllers

Bookowl khai báo route trong `manifest.json` (đường đã được chứng minh hoạt động bởi module `Admin`), không phụ thuộc `App\Providers\RouteServiceProvider` (đang thiếu — xem §7).

### 5.1 Điều hướng

| Method | Path | Handler | Mục đích |
|---|---|---|---|
| GET | `/` | `Bookowl\Render\HomeController` | Feed SSR |
| GET | `/sach` | `Bookowl\Render\CatalogController@index` | Cửa hàng |
| GET | `/sach/{slug}` | `…@show` | Trang sách |
| GET | `/sach/{slug}/doc-thu` | `…@sample` | Đọc thử |
| GET | `/cua-hang` | `…@shops` | Danh sách gian hàng |
| GET | `/dau-gia` | `BookowlAuction\Render\AuctionController@index` | Danh sách phiên |
| GET | `/dau-gia/{slug}` | `…@show` | Chi tiết phiên (live) |
| GET | `/clb` · `/clb/{slug}` | `BookowlSocial\Render\ClubController` | CLB |
| GET | `/tim-kiem` | `Bookowl\Render\SearchController` | Trang tìm kiếm (island) |
| GET | `/thanh-toan` | `BookowlTrade\Http\CheckoutController@show` | Trang checkout (island) |
| GET | `/tin-nhan` | `BookowlTrade\Http\ChatController@index` | Chat của người mua |
| GET | `/tai-khoan` | `Bookowl\Render\ProfileController` | Hồ sơ |
| GET | `/seller/**` | `BookowlTrade\Http\SellerCenterController` | Seller Center |

### 5.2 JSON API

| Method | Path | Mô tả |
|---|---|---|
| POST | `/api/bookowl/reactions/toggle` | like / save / follow |
| POST | `/api/bookowl/comments` | Tạo bình luận |
| GET | `/api/bookowl/books/{id}/comments?page=` | Danh sách bình luận |
| POST | `/api/bookowl/orders` | Tạo đơn |
| PATCH | `/api/bookowl/orders/{id}/status` | Chuyển trạng thái (seller) |
| POST | `/api/bookowl/orders/{id}/hold` | Giữ đơn |
| POST | `/api/bookowl/orders/merge` | Gộp đơn |
| GET | `/api/bookowl/inbox` | Danh sách hội thoại |
| POST | `/api/bookowl/conversations/{id}/messages` | Gửi tin nhắn |
| POST | `/api/bookowl/webhooks/{channel}` | Nhận tin từ kênh ngoài |
| POST | `/api/bookowl/auctions/{id}/bids` | Đặt giá |
| GET | `/api/bookowl/stream/poll` | Long-poll sự kiện |
| POST | `/api/bookowl/ai/assistant` | Trợ lý (`chat`) |
| POST | `/api/bookowl/ai/summary` | Tóm tắt |
| POST | `/api/bookowl/ai/review` | Soạn review |
| POST | `/api/bookowl/ai/recommend` | Gợi ý |
| POST | `/api/bookowl/ai/order-draft` | Trích xuất đơn nháp |

**Nhóm Seller Center** — chỉ repo `BookowlDashboard` gọi. Mọi request phải gửi header `X-Bookowl-Api: 1` (§7.12):

| Method | Path | Mô tả |
|---|---|---|
| GET | `/api/bookowl/seller/dashboard` | 4 metric + badge sidebar + số đơn nháp |
| GET | `/api/bookowl/seller/orders?status=&channel=&q=&page=` | Danh sách đơn (đã lọc theo seller trong token) |
| GET | `/api/bookowl/seller/orders/{id}` | Chi tiết đơn cho drawer |
| PATCH | `/api/bookowl/seller/orders/{id}/status` | Chuyển trạng thái |
| POST | `/api/bookowl/seller/orders/{id}/hold` | Giữ / bỏ giữ |
| POST | `/api/bookowl/seller/orders/merge` | Gộp đơn |
| GET | `/api/bookowl/seller/orders/{id}/invoice` | HTML hóa đơn tự in |
| GET | `/api/bookowl/seller/inventory?q=&low=` | Tồn kho bán lẻ |
| GET | `/api/bookowl/seller/inventory/lots` | Lô hàng cân |
| POST | `/api/bookowl/seller/inventory/adjust` | Nhập / xuất |
| GET | `/api/bookowl/seller/inbox?status=&channel=&q=` | Hội thoại đa kênh |
| POST | `/api/bookowl/seller/conversations/{id}/messages` | Gửi tin nhắn |
| POST | `/api/bookowl/seller/books` | Tạo listing (+ phiên đấu giá nếu có) |
| PATCH | `/api/bookowl/seller/books/{id}` | Sửa listing |
| GET | `/api/bookowl/seller/press` | Cấu hình BookPress |
| POST | `/api/bookowl/seller/press` | Lưu cấu hình / gắn tên miền |

> Endpoint `/seller/*` **không** nhận `seller_id` từ query string. Seller được lấy từ session sau khi kiểm `seller.access` — nếu không, trả `403`. Dashboard không được tự chọn seller khác.

### 5.3 Fragment (HTML trả về cho partial swap)

| Path | Trả về |
|---|---|
| `GET /fragment/bookowl/feed?page=&story=` | HTML khối feed |
| `GET /fragment/bookowl/books/{id}/comments?page=` | HTML khối bình luận |
| `GET /fragment/bookowl/orders/{id}/card` | OrderCard |
| `GET /fragment/bookowl/checkout-state?book=` | JSON state của island |
| `GET /fragment/bookowl/press/catalog?store=` | HTML catalog BookPress |

> **Không có fragment `/fragment/bookowl/seller/*`.** Repo `BookowlDashboard` không dùng cơ chế partial swap của mặt đọc: mỗi `/seller/*` là một template SSR riêng, dữ liệu động đi qua JSON API §5.2. Fragment chỉ dành cho island của theme mặt đọc.

Cùng một controller/service phục vụ cả fragment lẫn JSON — chỉ khác wrapper. Không viết logic render hai lần.

---

## 6. Data Layer

PrestoWorld dùng Cycle Database, không có ORM. Quy ước:

| Loại dữ liệu | Nơi lưu |
|---|---|
| Nội dung có tiêu đề/slug/trạng thái (sách, bài, CLB, phiên đấu giá, đơn, review) | `pw_posts` + bảng spoke `pw_post_{type}` qua `register_post_type()` |
| Phân loại | `pw_terms` + `pw_term_relationships` + `pw_tax_{taxonomy}` |
| Thuộc tính riêng nhiều giá trị / lịch sử / realtime | Bảng độc lập `bow_*` |
| Cấu hình engine AI, trọng số rule | `bow_ai_rules` |

Quy tắc bắt buộc cho Bookowl:

1. **Không dùng `PostRepository` cho truy vấn phức tạp.** Nó chỉ `find()` theo `post_type`/`status`, không phân trang, không order, không lọc term, và prefix `pw_` bị hardcode. Bookowl viết repository riêng dùng `DatabaseInterface` trực tiếp.
2. **Cột JSON dùng cho dữ liệu linh hoạp.** `pw_posts.compact_meta` cho nội dung bài; `pw_post_bw_order.ai_confidence` cho kết quả trích xuất.
3. **Tiền tệ:** `decimal(15,2)`, ký hiệu `VND`. Không dùng float.
4. **Mọi bảng có `created_at`/`updated_at`.**
5. **Migration** đặt ở `database/migrations/` (thư mục mà `SchemaMigrationManager` thực sự quét) và khai báo qua `MigrationInterface`.

Chi tiết bảng: xem `specs/data-models.md`.

---

## 7. Khoảng trống của framework & công việc bắt buộc

Những phần Bookowl dựa vào **đang không tồn tại** trong checkout hiện tại. Mỗi mục đều có lựa chọn: làm trong phạm vi Bookowl, hoặc đóng góp ngược lên framework.

| # | Khoảng trống | Bằng chứng | Lựa chọn đề xuất |
|---|---|---|---|
| 7.1 | `App\Http\Routing\Contracts\RouterInterface`, `RouteRegistryInterface`, `App\Providers\RouteServiceProvider`, `App\Http\Middleware\*` đều không tồn tại → `Application::boot()` bỏ qua toàn bộ route | `app/Foundation/Application.php:121-136` | **Không phụ thuộc**: Bookowl khai báo route trong `manifest.json`, dùng `ModuleManager::registerModuleRoutes()` (đường đã chạy với module `Admin`) |
| 7.2 | `ContextLoaderInterface` **không** khai báo `renderCsrBlock()` / `renderHybridBlock()` (chỉ có trên class) | `phpstan-baseline.neon` | **Làm trong Bookowl**: hai tầng `HybridDecorator` (block) + `HybridContentRenderer` (document), không cần sửa interface. PR mở rộng interface là việc sau |
| 7.2b | `BlockRenderer::renderBlock()` return sớm cho khối trong registry callback ⇒ khối `bookowl/*` không bao giờ qua decorator | `Gutenberg/Renderer/BlockRenderer.php:68-74` | Khối Bookowl tự gắn thuộc tính qua `IslandRegistry::wrap()`; `HybridDecorator` chỉ phục vụ khối `core/*` của theme |
| 7.3 | Hai pipeline cùng đọc `<theme>/templates/`: `ContextLoader` và `Gutenberg\Module::renderTemplate()` | `app/Foundation/Application.php:99-106` vs `Gutenberg\Module.php` | Bookowl **không** đăng ký Context cho route `bookowl-*`; Gutenberg là chủ sở hữu duy nhất |
| 7.4 | Không có bảng user/role/capability ở chế độ native; `UsersController` đọc bảng WordPress không tồn tại | `db:init` không tạo `users` | Bookowl cung cấp `bw_users` + `bw_role_caps`, đặt sau interface `IdentityProvider` để sau này chuyển sang `Witals\Auth` |
| 7.5 | `SchemaMigrationManager` chỉ quét `<basePath>/database/migrations`, bỏ qua `modules/*/migrations/` dù `docs/module-guide.md` mô tả | `framework/presto/Database/SchemaMigrationManager.php` | Đặt migration của Bookowl vào `database/migrations/`; hoặc thêm tham số path cho manager |
| 7.6 | `SchemaVerifier` chỉ kiểm tra 9 bảng lõi; bảng `pw_post_*` và `bow_*` không được kiểm tra | `SchemaVerifier::REQUIRED_*` | `bow:doctor` lệnh riêng kiểm tra đầy đủ bảng Bookowl |
| 7.7 | `terms.count` luôn ghi `0`, không bao giờ tăng; `saveTags()` xoá luôn quan hệ của `saveCategories()` | `PostsController.php` | Bookowl duy trì bộ đếm riêng (`bow_social_counts`) và ghi taxonomy qua repository riêng, một lần ghi cả categories lẫn tags |
| 7.8 | Không có CSRF/session ở tầng first-party | tìm toàn repo không có | `BowCsrf` service + middleware `bow.csrf` tự viết, token trong `<meta name="bow-csrf">` |
| 7.9 | `PostTypeSchemaManager` tự bật live DDL khi `APP_ENV !== 'production'` và mapper `registerMeta` bỏ sót kiểu | `PostTypeSchemaManager::mapColumnType` | Dùng `columns` trong `register_post_type()` (mapper đầy đủ) + `PW_FORCE_MIGRATE` chỉ khi dev |
| 7.10 | `content/themes/jankx` và `framework/witals` là submodule **chưa init** | `.gitmodules` | Không thể build/test end-to-end cho tới khi `git submodule update --init` chạy được |
| 7.11 | Chưa xác minh được `ModuleManager` có hỗ trợ nạp module từ path ngoài `framework/presto/modules/` hay không — submodule Witals rỗng nên không đọc được source | `framework/witals/` rỗng | **Xác minh sau khi init submodule.** Nếu `ModuleManager` chỉ quét path cố định, phải thêm path config cho domain package (đóng góp ngược về Witals), **không** copy 6 module vào `framework/presto/modules/` để lách |
| 7.12 | Không có cơ chế công bố API version cho theme repo riêng | — | Dùng content-negotiation trên header `X-Bookowl-Api: 1`; theme gửi kèm mọi request, server trả `406` nếu phiên bản không còn hỗ trợ. Không dùng đường dẫn URL versioned để giữ URL sạch |

---

## 8. Testing

| Lớp | Công cụ | Phạm vi |
|---|---|---|
| Unit — AI engine | PHPUnit | Mỗi rule trong `bow_ai_rules` có ca test; `Normalizer`, `PhoneExtractor`, `QuantityParser`, `AddressExtractor`; tính tất định của `TemplateComposer` |
| Unit — matcher | PHPUnit | `BookMatcher` trên bộ dữ liệu tên sách viết tắt/không dấu/sai chính tả |
| Unit — recommender | PHPUnit | Cosine similarity đúng giá trị lý thuyết; loại trừ sách đã đọc |
| Feature — order workflow | PHPUnit + DB test | Chuyển trạng thái hợp lệ/không hợp lệ; gộp đơn; giữ đơn khóa tồn kho |
| Feature — bidding | PHPUnit + DB test | Hai bid đồng thời: chỉ một cái thắng; lệnh `FOR UPDATE` hoạt động |
| Feature — hybrid render | PHPUnit | `HybridContentRenderer` cân bằng thẻ island lồng nhau, chèn state hợp lệ, skeleton khi dưới fold; `HybridDecorator` gắn đúng `data-bow-*` |
| Integration — hybrid | PHPUnit | Đăng ký khối thật, render template thật, khẳng định không có inline script (CSP) |
| Guardrail | PHPUnit + CI lint | **Fail build nếu** `BookowlAi` chứa lời gọi HTTP tới host ngoài `127.0.0.1`/`localhost`, hoặc xuất hiện chuỗi `generativelanguage`/`api.openai`/`anthropic` |
| Guardrail — ranh giới repo | CI lint | **Fail build nếu** file trong `framework/` chứa `use Bookowl\` hoặc chuỗi `bow_` (ngoại trừ `Schema` khai báo `pw_post_*`) |
| Guardrail — theme không nghiệp vụ | CI lint trong `BookowlDashboard` | **Fail build nếu** theme `require`/`use` `Bookowl\`, hoặc chứa chuỗi SQL (`SELECT `, `INSERT INTO`, `pw_posts`, `bow_`) |
| Contract — schema vs dashboard | CI | Fail nếu endpoint `api/bookowl/*` đổi shape mà `BookowlDashboard` chưa cập nhật type tương ứng (§5.2) |

---

## 9. Build & Deploy

```bash
# Khởi động submodule (bắt buộc — hiện tại đang rỗng)
git submodule update --init --recursive

# Cài dependency
composer install
npm --prefix resources/bookowl/islands install

# Database
php presto db:init
php presto migrate

# Dữ liệu mẫu & index
php presto bow:seed
php presto bow:reindex
php presto bow:ai:warm

# Chạy dev
php presto serve

# Build
npm --prefix resources/bookowl/islands run build   # → public/assets/bookowl/islands/
php presto config:cache

# Build dashboard (repo riêng, chạy từ thư mục repo BookowlDashboard)
npm --prefix C:/Users/Administrator/Projects/BookowlDashboard run build
```

Repo `BookowlDashboard` được cài như theme: đặt/symlink vào `content/themes/bookowl-dashboard/`, hoặc publish bản build vào đó. Dashboard **không** build cùng pipeline với islands của site mặt đọc.

### Kiểm tra trước khi deploy

| Kiểm tra | Lệnh |
|---|---|
| Kiểu & phân tích tĩnh | `composer lint` · `composer stan` |
| Test | `composer test` |
| Không còn tham chiếu Gemini | `rg -i "gemini|generativelanguage|@google/genai"` → phải rỗng |
| Framework không lẫn nghiệp vụ sách | `rg -l "use Bookowl\\\\" framework/` → phải rỗng |
| Dashboard không lẫn nghiệp vụ | `rg -i "SELECT \|INSERT INTO\|bow_\|pw_posts" ../BookowlDashboard/` → phải rỗng |
| Không có inline script trong render | test Integration ở §8 |
| Schema đầy đủ | `php presto bow:doctor` |

### Artifact

```
public/assets/bookowl/islands/
├── main-[hash].js         # core runtime + island nhẹ
├── chunk-[hash].js        # island nặng (inbox, chat, dashboard)
└── islands-[hash].css
storage/framework/cache/bookowl-ai/     # cache AI
storage/framework/cache/bookowl-blocks/ # cache khối
```
