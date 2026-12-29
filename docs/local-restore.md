# Restore BookOwl về local để test

Tài liệu này hướng dẫn dựng lại hệ thống BookOwl trên máy local từ code + gói backup có sẵn trong repo.

> Gói backup nằm ở `deploy/local-restore/` (đã commit theo yêu cầu). Gói này chứa **dump DB dữ liệu thật** từ production, nhưng **không chứa `.env`/secret**.

## 1. Yêu cầu

- PHP 8.3+ (extensions: `pgsql`, `pdo_pgsql`, `mbstring`, `xml`, `curl`, `gd`, `zip`, `bcmath`, `intl`)
- Composer
- PostgreSQL 15+ (production đang dùng PostgreSQL 19)
- Node.js + npm (chỉ cần khi build frontend/dashboard)
- Git (có quyền truy cập các submodule private)

## 2. Lấy code đúng trạng thái

```bash
git clone --recurse-submodules <repo-url> bookowl.org
cd bookowl.org
git checkout master
git submodule update --init --recursive
```

Kiểm tra submodule:

```bash
git submodule status --recursive
```

> Repo có nhiều submodule private (`BookowlNest/*`, `PrestoWorld/*`, ...). Máy local phải có quyền SSH/HTTPS tương ứng.
> Một số module được pin ở commit/nhánh cụ thể (vd `modules/Ecommerce`, `modules/NhanhDataConnector`) — dùng đúng commit mà main repo đang trỏ tới.

## 3. Cài dependency

```bash
composer install
cp .env.example .env
```

Frontend (tùy chọn, chỉ khi cần test UI build):

```bash
npm install
npm run build:dashboard
```

## 4. Cấu hình `.env` local

Chỉnh tối thiểu:

```env
APP_ENV=local
APP_URL=http://localhost:8080
PW_FORCE_HTTPS=false

DB_CONNECTION=pgsql
DB_PGSQL_HOST=127.0.0.1
DB_PGSQL_PORT=5432
DB_PGSQL_DATABASE=bookowl
DB_PGSQL_USERNAME=prestoworld
DB_PGSQL_PASSWORD=prestoworld

PW_TABLE_PREFIX=bow_
```

Kiểm tra config:

```bash
php witals config:show
```

## 5. Restore database

Gói trong `deploy/local-restore/`:

- `bookowl-db.dump` — PostgreSQL custom format (`pg_dump -Fc`, khuyên dùng)
- `bookowl-db.sql.gz` — SQL plain
- `SHA256SUMS.txt` — checksum

Kiểm tra checksum (khuyến nghị):

```bash
cd deploy/local-restore
sha256sum -c SHA256SUMS.txt
cd ../..
```

Tạo DB/user (ví dụ):

```bash
createuser -P prestoworld   # nếu chưa có
createdb -O prestoworld bookowl
```

Restore (chọn 1 cách):

```bash
# Cách 1 (khuyên dùng)
pg_restore --no-owner --no-privileges -d bookowl deploy/local-restore/bookowl-db.dump

# Cách 2
gunzip -c deploy/local-restore/bookowl-db.sql.gz | psql -d bookowl
```

Kiểm tra nhanh:

```bash
psql -d bookowl -c "select count(*) from bow_users;"
php witals db:verify
```

## 6. Restore file cần thiết

```bash
tar -xzf deploy/local-restore/bookowl-files.tar.gz -C .
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app
chmod -R 775 storage
```

Gói file hiện gồm:
- `config/domains.json`
- `storage/app/`
- `content/uploads/`
- `public/content/`

Không gồm `.env`, logs, cache, sessions, views.

## 7. Chạy hệ thống local

Chạy app server:

```bash
php witals serve
# hoặc
rr serve -c .rr.yaml
```

Mặc định RoadRunner lắng nghe `0.0.0.0:8080` (`.rr.yaml`).

Chạy queue worker (bắt buộc nếu test đồng bộ Nhanh.vn / job nền):

```bash
php witals queue:work database --queue=sync --sleep=1 --max-tries=1 --timeout=1800
```

Worker token sách (nếu cần):

```bash
php witals book-tokens:work
```

## 8. URL kiểm tra

Truy cập trực tiếp bằng path:

- `http://localhost:8080/`
- `http://localhost:8080/bookpress/bookowl/`
- `http://localhost:8080/bookpress/cheephub/`
- `http://localhost:8080/bookpress/bookowl/dashboard`
- `http://localhost:8080/bookpress/open`

Test theo host (giống routing prod, không cần DNS/nginx local):

```bash
curl -H "Host: open.bookowl.org" http://127.0.0.1:8080/
curl -H "Host: ocu.bookowl.org" http://127.0.0.1:8080/
curl -H "Host: cheephub.bookowl.org" http://127.0.0.1:8080/
```

Nếu muốn dùng domain local trên browser, thêm `/etc/hosts`:

```text
127.0.0.1 bookowl.local open.bookowl.local bookowl.bookowl.local cheephub.bookowl.local
```

> Lưu ý: routing tenant theo host ở prod do nginx map; local dùng `curl -H Host ...` hoặc tự cấu hình nginx/Caddy local nếu cần test y hệt domain.

## 9. Lưu ý quan trọng

- **Không dùng** script deploy legacy `deploy/scripts/deploy.sh` (dành cho mô hình cũ PHP-FPM/`artisan`/`/var/www/bookowl.org`).
- **Nhanh.vn chỉ sync qua queue**: `startSync()/enqueue` -> job `RunSyncJob` -> `bookowl-queue` (`queue=sync`). Không chạy import trực tiếp.
- Dữ liệu Nhanh hiện tại trên dump nằm ở `subsite_id='cheephub', store_id='1'`.
- DB dump chứa dữ liệu thật. Khi test local, cẩn thận với webhook/mail/gửi dữ liệu ra ngoài; cân nhắc tắt/đổi credential bên thứ ba trong DB/env local.
- Nếu copy thêm file từ prod, không commit `.env` hay secret.
- Sau khi sửa code PHP trên môi trường chạy RoadRunner, cần restart worker/server để nhận code mới.

## 10. Tạo lại gói backup (trên server/prod)

```bash
mkdir -p /tmp/bookowl-restore/bookowl-local-$(date +%Y%m%d-%H%M%S)
# chạy pg_dump (custom + sql.gz), đóng gói file cần thiết, tạo SHA256SUMS.txt
# xem mẫu trong lịch sử thao tác vận hành hoặc lặp theo mục 5/6 ở trên.
```

Nên lưu gói ở nơi an toàn; chỉ đưa lên Git khi bạn chấp nhận rủi ro dữ liệu thật nằm trong lịch sử repo.
