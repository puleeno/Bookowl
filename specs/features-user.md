# Bookowl — Tính Năng Người Dùng & Cộng Đồng

> Mỗi tính năng ghi rõ **mức render** (`ssr` / `enhance` / `island` / `live`), khối Gutenberg phục vụ, và API liên quan.
> Quy ước: ⬛ = island, ⚡ = progressive enhancement, ○ = HTML tĩnh.

---

## 1. Social Feed — `○` + `⚡`

### 1.1 Mô tả
Trang chủ `GET /` render server-side toàn bộ danh sách bài viết. Người dùng không cần JavaScript để đọc feed. JavaScript chỉ dùng cho like/save/follow và phân trang.

### 1.2 Stories Bar
Khối `bookowl/story-bar`, render tĩnh, lọc bằng `⚡` (đổi query string + swap fragment, không reload).

| `slug` | Nhãn | Nội dung |
|---|---|---|
| *(nút)* | Tạo tin | Mở form tạo bài |
| `banchay` | Nhà Sách | Sách bán chạy, mới |
| `sachcu` | Chợ Sách | Sách cũ thanh lý |
| `clb` | Quán Sách | CLB, sự kiện đọc sách |
| `review` | Review | Bài review, thảo luận |
| `audio` | Sách Nói | Sách audio, bản tóm tắt nghe được |

Term `bw_story` lưu trong `pw_terms`; thứ tự lấy từ `pw_tax_bw_story.sort_order`.

URL: `/?story=sachcu` — server render sẵn feed đã lọc; `⚡` chỉ dùng khi người dùng bấm story khác.

### 1.3 PostCard — khối `bookowl/post-card`
Render server-side gồm:
- **Header:** avatar tác giả, tên, badge xác minh, thời gian đăng (tương đối, tính server-side)
- **Nội dung:** văn bản + ảnh (`compact_meta.content` đã qua `BlockParser`)
- **BookCard:** bìa, tên sách, tác giả, giá, đánh giá sao, tình trạng
- **CTA** theo `action_type`:

| `action_type` | CTA | Mức | Hành vi |
|---|---|---|---|
| `buy_direct` | Đặt Ngay | `island` | Mở/điều hướng checkout |
| `buy_marketplace` | Mua Ngay | `island` | Như trên |
| `follow_club` | Follow CLB | `⚡` | `POST /api/bookowl/reactions/toggle` |
| `read_sample` | Đọc Thử | `○` | Điều hướng `/sach/{slug}/doc-thu` |
| `discussion` | Thảo luận | `island` | Mở `bow-comments` |

### 1.4 Tương tác — cấp `⚡`
Mọi nút mang `data-bow-action`, xử lý bởi `enhance.ts` qua **event delegation** trên `document` — không gắn listener cho từng card.

```html
<button data-bow-action="react"
        data-bow-endpoint="/api/bookowl/reactions/toggle"
        data-bow-object-type="post"
        data-bow-object-id="4821"
        data-bow-kind="like"
        aria-pressed="false">
  <span data-bow-count>128</span>
</button>
```

| Hành động | Endpoint | Phản hồi | Cập nhật |
|---|---|---|---|
| Like / Unlike | `POST /api/bookowl/reactions/toggle` | `{active, count}` | `aria-pressed` + `data-bow-count` |
| Save / Unsave | cùng endpoint, `kind=save` | `{active, count}` | Icon + toast |
| Follow CLB / seller | cùng endpoint, `target_type=club` | `{active, count}` | Nút đổi nhãn |
| Share | `POST /api/bookowl/posts/{id}/share` | `{count, url}` | Copy link + tăng counter |
| Phân trang | `GET /fragment/bookowl/feed?page=2&story=` | HTML | Thay `.bow-feed__list` |

Optimistic update: đổi UI ngay, rollback nếu response lỗi.

### 1.5 Tạo bài viết — `island`
Khối `bookowl/post-composer` (island ⬛). Seller đăng bài kèm sách để kéo traffic từ social; người đọc đăng review.
Trường: nội dung · ảnh (upload qua media API) · danh mục `bw_story` · sách đính kèm (tìm qua `bow-search`) · `action_type` + nhãn CTA.
Submit → `POST /api/bookowl/posts` → trả HTML PostCard mới → chèn lên đầu feed.

---

## 2. Bình luận — `⬛` island `bow-comments`

### 2.1 Mô tả
Drawer trượt từ dưới, nạp **fragment HTML** (không phải JSON + render client): `GET /fragment/bookowl/books/{id}/comments?page=1`. Nội dung bình luận luôn là HTML do server sinh ⇒ không hydration mismatch, không cần JS để hiển thị.

### 2.2 Tính năng
- Xem bình luận: avatar, tên, nội dung, thời gian, trả lời (1 cấp)
- Gửi bình luận mới → `POST /api/bookowl/comments` → trả HTML bình luận vừa tạo → chèn lên đầu, `comments_count` ở PostCard tăng
- Bình luận dài ẩn sau "Xem thêm" (CSS clamp, mở rộng bằng JS)
- Kiểm duyệt: seller ẩn/xoá bình luận trên bài của mình

---

## 3. Chi tiết sách — `○` + `⚡`
Route `GET /sach/{slug}`, khối `bookowl/book-detail`.

### 3.1 Nội dung render server-side
- Ảnh bìa, tên sách, tác giả
- Giá bán, giá gốc, % giảm
- Đánh giá sao + số lượt review
- Thể loại (terms `book_genre`), NXB (`book_publisher`), số trang, tình trạng (`book_condition`)
- Thông tin người bán: avatar, tên shop, tỉnh/thành, tỉ lệ phản hồi
- Mô tả chi tiết (parse từ `compact_meta.content`)
- **Nút "Tóm tắt"** — xem §8

### 3.2 Điều kiện khả dụng
| Điều kiện | Hiển thị |
|---|---|
| `stock_total - stock_reserved > 0` | "Còn hàng" + nút Mua |
| `= 0` | "Tạm hết hàng" + nút Theo dõi |
| `condition_slug = rare` | Ẩn nút Mua, hiện "Xem phiên đấu giá" |

### 3.3 Tương tác `⚡`
Like, save, hỏi giá (mở chat `bookowl` với shop), chia sẻ, đánh giá sao (submit inline, optimistic).

---

## 4. Đọc thử — `○`
Route `GET /sach/{slug}/doc-thu`, khối `bookowl/sample-reader`.
- Hiển thị `sample_excerpt` đã tách sẵn thành đoạn
- `meta[name="robots"] = "noindex,follow"` — trang mẫu không cạnh tranh với bản in
- Không island. Thuần hoàn: khi không có `sample_excerpt`, route trả 404 thân thiện thay vì trang rỗng

---

## 5. Mua sách — `⬛` island `bow-checkout`

### 5.1 Luồng
```
Trang sách / PostCard — bấm "Đặt Ngay"
   │  ⚡ chặn hành vi mặc định, đóng gói state vào island
   ▼
<bow-checkout> hydrate
   │  state: {book:{id,title,price}, csrf}  ← <script type="application/json">
   ▼
Người dùng điền: tên người nhận · SĐT · địa chỉ · phương thức thanh toán
   ▼
POST /api/bookowl/orders
   ▼
Server: tạo pw_post_bw_order (status=pending) + bow_order_items
        + bow_conversations (channel=bookowl) + tin nhắn đầu tiên
        + bow_notifications + bow_stream_events
   ▼
Trả OrderCard dạng HTML → island swap → hiện "Đặt hàng thành công" + link tới chat
```

### 5.2 Kiểm tra phía server
- SĐT: `/^(0|\+84)\d{9}$/` sau khi chuẩn hóa
- Địa chỉ: bắt buộc, tối thiểu 10 ký tự
- Tồn kho: `stock_total - stock_reserved >= quantity` — kiểm tra **trong transaction** cùng lúc `stock_reserved += quantity`
- Số lượng: 1–99

### 5.3 Phương thức thanh toán
`cod` (COD) · `momo` · `vnpay` · `atm_card`
MVP chỉ ghi nhận phương thức; không tích hợp cổng thanh toán thật.

### 5.4 Nhiều sách trong một đơn
Island giữ giỏ (`bow_cart` lưu ở `localStorage` + đồng bộ server khi đăng nhập). `POST /api/bookowl/orders` nhận `items[]`, tạo `bow_order_items` nhiều dòng.

---

## 6. Đấu giá sách — `○` + `⬛` + `⚡`

### 6.1 Danh sách phiên — `GET /dau-gia` — `○` + `⚡`
Khối `bookowl/auction-grid`, render server-side: ảnh, tên, tác giả, tình trạng, giá hiện tại, số người đặt, badge trạng thái.
Đồng hồ đếm ngược là island nhẹ `bow-countdown` (mức `island`) — luôn lấy `ends_at` từ server nên không đếm lệch.

### 6.2 Chi tiết phiên — `GET /dau-gia/{slug}` — mức `live`
Island `bow-bid-panel`:
- Gallery nhiều ảnh
- Mô tả, ISBN, NXB, tình trạng
- Thông tin người bán: rating, địa điểm, SĐT
- Bảng giá hiện tại · giá khởi điểm · bước giá tối thiểu · số người tham gia
- Lịch sử đặt giá (tên ẩn một phần: `Người đấu giá 3 (Phan Hoàng)`)
- Bình luận phiên đấu giá
- Ô nhập giá + nút Đặt giá

**Quy tắc đặt giá** (kiểm ở cả client lẫn server):
```
newAmount > current_price + min_bid_step
newAmount <= reserve_estimate            (tuỳ chọn — mặc định không giới hạn)
now < ends_at và status = 'active'
```

**Cập nhật realtime:**
```
POST /api/bookowl/auctions/{id}/bids
   │
   ▼
BidPlacer: BEGIN → SELECT … FOR UPDATE (post_bw_auction)
                 → kiểm tra top bid → INSERT bw_bids → UPDATE current_price
                 → INSERT bow_stream_events('auction.{id}', 'bid.placed')
                COMMIT
   │
   ▼
Mọi client đang mở trang poll /api/bookowl/stream/poll?channels=auction.{id}
   → nhận {amount, bidder, placed_at} → swap bảng giá + prepend lịch sử
```

Hai người đặt đồng thời: transaction + `FOR UPDATE` bảo đảm chỉ một cái thành công; cái còn lại nhận `409 Conflict` kèm giá hiện tại mới.

### 6.3 Kết thúc phiên
`bow:auction:settle` (cron mỗi phút): phiên `active` có `ends_at <= NOW()` → đánh dấu `ended`, đặt `winner_user_id`, `is_winning` cho bid cao nhất, tạo `bw_order` `status=pending` cho người thắng + hội thoại + thông báo.

---

## 7. Câu lạc bộ đọc sách — `○` + `⚡`

### 7.1 Danh sách CLB — `GET /clb`
Khối `bookowl/club-grid`: ảnh bìa, tên, mô tả ngắn, số thành viên, số sự kiện sắp tới, tỉnh/thành.

### 7.2 Trang CLB — `GET /clb/{slug}`
Render server-side: giới thiệu, thành viên nổi bật, danh sách sự kiện, bài viết của CLB.
- Follow / Unfollow: `⚡` → `POST /api/bookowl/reactions/toggle` (`target_type=club`)
- PostCard có `action_type=follow_club` dùng chung endpoint này

### 7.3 Sự kiện — `GET /clb/{slug}/su-kien/{id}` — `island` `bow-rsvp`
Render server-side thông tin sự kiện (thời gian, địa điểm, sách chính, CLB).
Island chỉ lo phần đăng ký: chọn `going` / `maybe` / `declined`, nhập số khách mời → `POST /api/bookowl/events/{id}/rsvp`.
Khi hết suất (`rsvp_count >= capacity`), nút chuyển "Đã kín" và server từ chối.

---

## 8. Trợ lý sách — `⬛` island `bow-assistant`

> Không dùng Gemini hay bất kỳ LLM nào. Toàn bộ sinh câu trả lời do **rule/template engine thuần PHP** trong module `bookowl-ai` (chi tiết ở `architecture.md` §4).

### 8.1 Giao diện
Modal chat do island dựng. State khởi tạo lấy từ `data-bow-state-src="/fragment/bookowl/assistant-state"`: danh sách sách đang xem, lịch sử hội thoại ngắn, sở thích đã lưu.

### 8.2 Chế độ

| Chế độ | Gửi | Endpoint | Kết quả |
|---|---|---|---|
| Chat tư vấn | `{mode:'chat', prompt}` | `POST /api/bookowl/ai/assistant` | Tư vấn sách phù hợp |
| Tóm tắt sách | `{mode:'summary', book_id}` | `POST /api/bookowl/ai/summary` | Ý chính · 3 bài học · Đối tượng đọc |
| Soạn review | `{mode:'review_generator', book_id, rating, tone}` | `POST /api/bookowl/ai/review` | Bài review ~150 từ, sẵn đăng |
| Gợi ý sách | `{mode:'recommendation', query \| moods[]}` | `POST /api/bookowl/ai/recommend` | 3 sách + điểm tương đồng |

Mọi response kèm `meta`:
```json
{
  "text": "…",
  "sections": { "core_idea": "…", "lessons": ["…","…","…"], "audience": "…" },
  "items": [ { "book_id": 128, "title": "…", "score": 0.81, "score_breakdown": {…} } ],
  "confidence": 0.78,
  "meta": { "intent": "ask_recommendation", "matched_rule": "…", "ruleset_version": "1.0.0", "cache_hit": true, "elapsed_ms": 6 }
}
```

### 8.3 Nút "Tóm tắt" trên trang sách
Khối `bookowl/book-detail` có nút `data-bow-action="ai-summary"`, `⚡`:
1. `⚡` gọi `POST /api/bookowl/ai/summary {book_id}`
2. Nút chuyển trạng thái "Đang tóm tắt…"
3. Fragment kết quả được chèn vào `.book-detail__summary`
4. Cache 24h — lần sau mở trang là có sẵn, không gọi lại

### 8.4 Nghe đọc — `AiAudioPlayer`
Sau khi có kết quả, island hiện nút **Nghe**. Dùng Web Speech API (`speechSynthesis`) phía client, giọng `vi-VN`. Đây là tính năng trình duyệt, **không** gọi server:
- Phát / dừng / tua tốc độ (0.5× – 2×)
- Tự dừng khi đóng modal hoặc chuyển tab

### 8.5 Minh bạch
Mỗi câu trả lời hiển thị chân thông tin nhỏ: "Tạo bằng engine quy tắc của Bookowl · độ tin cậy 78%". Không trang trí như AI nhưng thực sự là AI.

---

## 9. Đánh giá sách — `○` + `⚡`
Route `GET /sach/{slug}` phần review, khối `bookowl/review-list`.
- Lọc theo số sao, sắp xếp mới nhất / nhiều like nhất (query string, render server-side)
- Form viết review: chấm sao + tiêu đề + nội dung; `⚡` optimistic, submit qua `POST /api/bookowl/books/{id}/reviews`
- `reviews_count` và `rating_avg` cập nhật bằng transaction; recompute `rating_avg` sau mỗi review

---

## 10. Tìm kiếm — `⬛` island `bow-search`
Route `GET /tim-kiem`, khung tìm kiếm render server-side ở Navbar (mức `ssr` — tìm kiếm hoạt động bằng form GET khi không có JS).

Island chỉ thêm **gợi ý khi gõ**:
```
GET /api/bookowl/search/suggest?q=dac nhan
→ { items: [ {type:'book', id, title, subtitle}, … ] }
```
Gợi ý lấy từ `SearchEngine` (Search module). Bấm "xem tất cả" → điều hướng `/tim-kiem?q=…` để render kết quả đầy đủ server-side.

Phạm vi tìm kiếm: sách (tiêu đề, tác giả, ISBN, NXB) · bài viết (`bw_post`) · CLB · phiên đấu giá.

---

## 11. Thông báo — `○` + `live`
Chuông trên Navbar render server-side (số chưa đọc lấy từ `bow_notifications`). Island `bow-notifications` (`live`) giữ panel mở và cập nhật số badge:

```
GET /api/bookowl/stream/poll?channels=user.{id}&since=<cursor>
→ events: [ {type:'order.updated', title:'Đơn ORD-… đã được xác nhận', …} ]
→ island thêm row mới lên đầu danh sách + badge +1, phát âm báo (tắt mặc định)
```

| `type` | Ví dụ |
|---|---|
| `order` | Đơn được xác nhận, đang giao, đã giao |
| `comment` | Có người bình luận bài của bạn |
| `club` | CLB mở đăng ký sự kiện |
| `auction | Phiên đấu giá bạn đặt giá sắp kết thúc |
| `system` | Bảo trì, thông báo nền tảng |

Đánh dấu đã đọc: `POST /api/bookowl/notifications/read` với `ids[]` hoặc `all=true`.

---

## 12. Hồ sơ cá nhân — `○` + `⚡`
Route `GET /tai-khoan`, khối `bookowl/profile`.

### 12.1 Thông tin
Avatar, tên, thành phố, ngày tham gia. Thống kê: số bài đăng, số bài đã lưu, CLB đang theo — đếm từ `bow_social_counts`.

### 12.2 Đơn hàng của tôi
Danh sách từ `pw_posts` `post_type='bw_order'` có `buyer_id = :user`, gom nhóm theo trạng thái:
`Đang xử lý` (pending) · `Đang giữ` (on_hold) · `Đang giao hàng` (shipping) · `Đã giao hàng` (delivered) · `Đã hủy` (cancelled)

Mỗi đơn: mã đơn, ảnh bìa, tên sách, số lượng, tổng tiền, phương thức thanh toán, mã vận đơn, nút "Nhắn shop" (điều hướng `/tin-nhan`).

### 12.3 Bài đã lưu
Truy vấn `bow_reactions` với `kind='save'` ⇒ tập `object_id`, render lại bằng khối `bookowl/post-card`.

### 12.4 Vào Seller Center
Nút "Quản lý Gian Hàng" hiển thị khi `bow_role_caps` của vai trò hiện tại có `seller.access` → điều hướng `/seller`.

> `/seller` trỏ sang **theme `bookowl-dashboard`** (repo `BookowlDashboard`). Theme mặt đọc không chứa template Seller Center, nên nút này là link thuần (`ssr`), không island. Nếu theme dashboard chưa được cài, server trả `404` kèm hướng dẫn cài — không fallback về template rỗng.

---

## 13. Ma trận render — người dùng

| Màn hình | Route | Mức | Island | Khối |
|---|---|---|---|---|
| Feed | `/` | `enhance` | — | `bookowl/feed`, `bookowl/post-card`, `bookowl/story-bar` |
| Cửa hàng | `/sach` | `enhance` | — | `bookowl/book-grid` |
| Trang sách | `/sach/{slug}` | `enhance` | — | `bookowl/book-detail`, `bookowl/review-list` |
| Đọc thử | `/sach/{slug}/doc-thu` | `ssr` | — | `bookowl/sample-reader` |
| Checkout | `/thanh-toan` | `island` | `bow-checkout` | `bookowl/checkout` |
| Tìm kiếm | `/tim-kiem` | `island` | `bow-search` | `bookowl/search-panel` |
| Bình luận | drawer | `island` | `bow-comments` | — |
| Danh sách đấu giá | `/dau-gia` | `enhance` | `bow-countdown` | `bookowl/auction-grid` |
| Chi tiết đấu giá | `/dau-gia/{slug}` | `live` | `bow-bid-panel` | `bookowl/auction-detail` |
| CLB | `/clb`, `/clb/{slug}` | `enhance` | — | `bookowl/club-grid` |
| Sự kiện CLB | `/clb/{slug}/su-kien/{id}` | `island` | `bow-rsvp` | — |
| Trợ lý sách | modal | `island` | `bow-assistant` | `bookowl/assistant` |
| Thông báo | dropdown | `live` | `bow-notifications` | — |
| Tin nhắn | `/tin-nhan` | `island` | `bow-chat` | — |
| Hồ sơ | `/tai-khoan` | `enhance` | — | `bookowl/profile` |

> Bảng trên là **mặt đọc**, render bằng theme `content/themes/bookowl` trong repo lõi. Toàn bộ màn hình `/seller/*` nằm ở bảng riêng trong `features-seller.md` §1 và render bằng theme của repo `BookowlDashboard`. Hai bảng này không trộn island.