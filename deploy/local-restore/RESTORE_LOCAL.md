# Restore BookOwl local (test)

## 1. Code
```bash
git clone --recurse-submodules <repo-url> bookowl.org
cd bookowl.org
git submodule update --init --recursive
composer install
cp .env.example .env
```

## 2. .env tối thiểu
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

## 3. Database
Tạo DB/user rồi restore (chọn 1):

```bash
# cách 1 (khuyên dùng)
createdb bookowl
pg_restore --no-owner --no-privileges -d bookowl bookowl-db.dump

# cách 2
createdb bookowl
gunzip -c bookowl-db.sql.gz | psql -d bookowl
```

## 4. Files
```bash
tar -xzf bookowl-files.tar.gz -C .
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chmod -R 775 storage
```

## 5. Chạy
```bash
php witals config:show
php witals serve
# queue (cho Nhanh sync / jobs)
php witals queue:work database --queue=sync --sleep=1 --max-tries=1 --timeout=1800
```

Test:
- http://localhost:8080/
- http://localhost:8080/bookpress/bookowl/
- http://localhost:8080/bookpress/cheephub/
- http://localhost:8080/bookpress/open
- `curl -H "Host: open.bookowl.org" http://127.0.0.1:8080/`

## Ghi chú
- Không gồm `.env` (có secrets). Tự tạo từ `.env.example`.
- Nhanh sync chỉ chạy qua queue (`bookowl-queue`), không import trực tiếp.
- Dữ liệu Nhanh hiện ở `subsite_id=cheephub, store_id=1`.
- DB dump chứa dữ liệu thật; cẩn thận khi test webhook/mail/sync ra ngoài.
