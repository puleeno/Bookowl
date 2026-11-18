# Facebook Profile Crawler (Book Selling Import)

Tính năng cào bài đăng từ profile Facebook, dùng Gemini AI để chuẩn hoá thông tin
sách, kiểm tra bình luận "đã đặt hàng/chốt" để bỏ qua sách đã bán, rồi lưu vào
`bow_product_masters` để import vào website con bán sách.

## Luồng xử lý

1. **Rust CDP browser** (`agents/core/src/sites/facebook.rs`) điều khiển Chrome qua
   Chrome DevTools Protocol → tải profile Facebook, cuộn trang, trích xuất raw posts
   (text, ảnh, bình luận, timestamp).
2. **Python crawler** (`agents/python/crawlers/facebook_profile.py`) gọi Rust PyO3
   `scrape_facebook_profile()` để lấy raw data.
3. **Kiểm tra đơn hàng**: quét bình luận của mỗi post. Nếu có từ khóa "đặt hàng",
   "chốt", "mua", "đã bán", "bán rồi", "hết hàng", "sold", "reserved", "đặt trước"
   → bỏ qua post này (sách đã có người đặt/bán).
4. **Gemini normalization**: gửi text post + ảnh lên Gemini API để trích xuất
   `title`, `author`, `publisher`, `price`, `isbn`, `description`.
5. **Persistence**: gọi `bookowl_db.save_book()` (PyO3) để ghi vào
   `bow_product_masters` + `bow_book_identifiers` + `bow_crawl_state`. Các trường
   thêm (`price`, `currency`, `cover_url`, `post_url`, `description`) được lưu vào
   cột `payload` (JSON).

## Bước 1: Cài đặt Chrome/Chromium

CDP scraping yêu cầu một trình duyệt Chrome/Chromium thực tế.

```bash
# macOS (Homebrew)
brew install --cask google-chrome

# Ubuntu/Debian
sudo apt-get install -y google-chrome-stable

# Xác minh đường dẫn
which google-chrome-stable   # ví dụ: /usr/bin/google-chrome-stable
```

## Bước 2: Cấu hình biến môi trường

### Root `.env` (dùng cho Python crawler)

Sao chép từ mẫu và điền:

```bash
cp .env.example .env
```

Các biến mới liên quan đến Facebook:

| Biến | Mô tả | Ví dụ |
|------|-------|-------|
| `FB_PROFILE_URL` | URL profile Facebook cần crawl | `https://www.facebook.com/sachcu-ha-noi` |
| `FB_EMAIL` | Email đăng nhập Facebook (tùy chọn) | `user@example.com` |
| `FB_PASSWORD` | Mật khẩu Facebook (tùy chọn) | `********` |
| `CHROME_EXECUTABLE` | Đường dẫn Chrome/Chromium (bắt buộc) | `/usr/bin/google-chrome-stable` |
| `CHROME_USER_DATA_DIR` | Thư mục profile Chrome (tùy chọn) | `/tmp/bookowl-chrome-profile` |
| `FB_MAX_POSTS` | Số bài đăng tối đa mỗi lần crawl | `20` |
| `FB_SCROLL_COUNT` | Số lần cuộn để tải thêm bài đăng | `3` |
| `FB_REQUEST_DELAY_SEC` | Thời gian chờ giữa các post (giây) | `2.0` |
| `FB_HEADLESS` | Chế độ headless Chrome | `true` |
| `GEMINI_API_KEY` | API key Gemini (bắt buộc để trích xuất sách) | `AIza...` |
| `GEMINI_MODEL` | Mô hình Gemini | `gemini-1.5-flash-latest` |

Lấy API key Gemini tại: https://aistudio.google.com/app/apikey

### Rust daemon `.env` (agents/service/.env)

Nếu chạy qua daemon `bookowl-agents-service`, thêm cùng các biến trên vào
`agents/service/.env`:

```bash
cp agents/service/.env.example agents/service/.env
```

## Bước 3: Build lại dịch vụ

```bash
cd /Users/puleeno/Projects/bookowl.org/agents
cargo build --release
```

Binary mới được sinh ra tại `agents/target/release/bookowl-agents-service` và
Python extension tại `agents/python/bookowl_agents.so` (đã có hàm
`scrape_facebook_profile`).

## Bước 4: Chạy crawler

### Chạy trực tiếp (Python)

```bash
cd /Users/puleeno/Projects/bookowl.org
agents/.venv/bin/python agents/python/crawlers/facebook_profile.py
```

Biến môi trường được đọc từ `.env` tại project root. Đảm bảo `FB_PROFILE_URL`
đã được thiết lập.

### Chạy qua Rust daemon (systemd)

Cập nhật unit systemd để trỏ đến crawler mới:

```ini
[Service]
ExecStart=.../bookowl-agents-service run \
  --env-file agents/service/.env \
  --python .../agents/.venv/bin/python \
  --crawler .../agents/python/crawlers/facebook_profile.py \
  --workdir /Users/puleeno/Projects/bookowl.org
```

Sau đó:

```bash
sudo systemctl daemon-reload
sudo systemctl restart bookowl-agents.service
```

## Bước 5: Xem kết quả trên Panel

Panel API đã được thêm crawler "facebook" vào `/api/crawlers`. Mở trình duyệt
tại `http://localhost:8888` (hoặc port mà panel đang chạy) → xem danh sách
crawlers.

Truy vấn DB để xem sách đã lưu:

```bash
php -r "
\$db = new PDO('mysql:host=localhost;port=3306;dbname=bookowl', 'root', 'root');
echo 'Masters: ' . \$db->query('SELECT COUNT(*) FROM bow_product_masters')->fetchColumn() . PHP_EOL;
echo 'Facebook books:' . PHP_EOL;
foreach (\$db->query(\"SELECT id, title, publisher, publication_year FROM bow_product_masters WHERE payload LIKE '%facebook%' LIMIT 20\") as \$row) {
  print_r(\$row);
}
"
```

Hoặc qua API panel:

```bash
curl http://localhost:8888/api/crawler/items
```

## Bước 6: Giám sát logs

Crawler ghi log ra stdout (được redirect vào `crawler.out` khi chạy qua daemon):

```bash
tail -f agents/service/run/crawler.out
```

Xem log structured qua panel:

```bash
curl "http://localhost:8888/api/crawler/logs?source=facebook&limit=100"
```

## Từ khóa bỏ qua (đã bán / đã có người đặt)

Danh sách trong `facebook_profile.py` (`SOLD_KEYWORDS`):

```
đặt hàng, chốt, mua, đã bán, bán rồi, hết hàng, sold, reserved, đặt trước
```

Nếu bình luận của post chứa bất kỳ từ khóa nào trên → post đó bị bỏ qua, không
lưu vào DB.

## Cấu trúc dữ liệu lưu vào DB

Mỗi sách từ Facebook được lưu vào `bow_product_masters` với:

- `external_id` = `fb_<post_url_hash>` (tự sinh từ URL post)
- `title` = tên sách từ Gemini
- `publisher` = NXB từ Gemini
- `publication_year` = năm xuất bản (trích từ ngày đăng)
- `payload` (JSON) chứa: `source`, `tac_gia`, `bien_tap_vien`, `doi_tac_lien_ket`,
  `noi_in`, `ngay_nop_lc`, `crawl_date`, `authors`, `price`, `currency`,
  `cover_url`, `post_url`, `description`

ISBN từ Gemini (nếu có) được lưu vào `bow_book_identifiers` (`isbn_13` / `isbn_10`).

## Troubleshooting

### Lỗi "CHROME_EXECUTABLE not set or binary not found"

Kiểm tra `CHROME_EXECUTABLE` trong `.env` và đảm bảo file tồn tại:

```bash
ls -la "$CHROME_EXECUTABLE"
```

### Lỗi Gemini API

Nếu `GEMINI_API_KEY` trống, crawler vẫn chạy nhưng không trích xuất được thông
tin sách (bỏ qua các post không có title). Kiểm tra key hợp lệ tại
https://aistudio.google.com/app/apikey.

### Không thấy post nào

- Đảm bảo profile Facebook là công khai (hoặc đã đăng nhập qua `FB_EMAIL`/`FB_PASSWORD`).
- Tăng `FB_SCROLL_COUNT` để cuộn nhiều lần hơn, tải thêm bài đăng.
- Kiểm tra `FB_MAX_POSTS` đủ lớn.

### Crawler chạy chậm

Mỗi post cần khoảng 2-5 giây (cuộn + trích xuất + Gemini API). Giảm `FB_MAX_POSTS`
hoặc tăng `FB_REQUEST_DELAY_SEC` nếu bị rate-limited bởi Facebook/Gemini.

## File liên quan

- `agents/core/src/sites/facebook.rs` — Rust CDP scraper
- `agents/core/src/sites/mod.rs` — đăng ký module + pyfunction
- `agents/python/src/lib.rs` — PyO3 module entry (`scrape_facebook_profile`)
- `agents/python/crawlers/facebook_profile.py` — Python crawler chính
- `agents/core/src/db_module.rs` — `save_book()` (lưu thêm `price`, `currency`,
  `cover_url`, `post_url`, `description` vào `payload`)
- `agents/panel/src/main.rs` — API panel (`/api/crawlers` includes facebook)
- `.env.example` / `agents/service/.env.example` — mẫu cấu hình
