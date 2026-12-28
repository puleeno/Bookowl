# BookOwl — Tài liệu hệ thống (Production)

Tài liệu này mô tả **hệ thống đang chạy thực tế** trên server production: kiến trúc
request, dịch vụ systemd, định tuyến tên miền, TLS, cơ sở dữ liệu, control plane
`agents` và quy trình vận hành. Các tài liệu cũ (`bookowl-root` / `bookowl-user`,
`/var/www/bookowl.org`, PHP-FPM) chỉ còn giá trị lịch sử — xem mục
[Legacy](#legacy).

> Cập nhật lần cuối: 2026-12-09. Nếu thay đổi hạ tầng, cập nhật file này cùng commit.

---

## 1. Tổng quan

| Thành phần | Giá trị |
|---|---|
| OS | Debian GNU/Linux 12 (bookworm), kernel 6.1 |
| IP công khai | `161.248.4.44` |
| Thư mục ứng dụng | `/home/bookowl/bookowl.org` |
| Web entry point | nginx `1.31.10` |
| App server | RoadRunner `3.3.0` → `127.0.0.1:8080` |
| PHP | `8.4.28` (CLI, chạy trong worker RoadRunner) |
| Database | PostgreSQL `19.0`, cluster `19/main`, `127.0.0.1:5432` |
| DB / role / prefix | database `bookowl`, role `prestoworld`, prefix `bow_` |
| CDN / TLS ngoài | Cloudflare (SSL mode **Full**, không strict) |

### Sơ đồ request

```
Internet
   │  HTTPS (Cloudflare edge)
   ▼
Cloudflare  ──(Full: HTTPS tới origin, chấp nhận self-signed)──►  nginx :443
                                                                   │
                        ┌──────────────────────────────────────────┤
                        │                                          │
              admin.bookowl.org                          mọi host khác
                        │                                          │
                 RBAC login + proxy                     map $host $tenant_prefix
                        ▼                                          ▼
             agents panel :8888                        RoadRunner :8080
             (Rust axum, SPA)                                   │
                                                        PHP workers (public/index.php)
```

nginx chịu trách nhiệm:

- Kết thúc TLS (cert Let's Encrypt cho `bookowl.org`, `sachcugiare.vn`; self-signed fallback cho host khác).
- Không basic auth; panel tự xác thực bằng Bookowl RBAC (`admin.bookowl.org`).
- Map `Host` → tiền tố tenant (`$tenant_prefix`) trước khi proxy sang RoadRunner.
- Pass-through các path tĩnh/API (`/assets/`, `/content/`, `/bookpress/`, …).

RoadRunner chạy các PHP worker; toàn bộ nghiệp vụ (module, routing nội bộ, render
theme) nằm trong ứng dụng PHP.

---

## 2. Định tuyến tên miền

Routing được khai báo tập trung trong `/etc/nginx/conf.d/00-bookowl-upstreams.conf`
qua `map $host $tenant_prefix`.

| Host | Đích | Ghi chú |
|---|---|---|
| `bookowl.org`, `www.bookowl.org` | `""` (app chính) | Cộng đồng/social BookOwl |
| `ocu.bookowl.vn`, `www.ocu.bookowl.vn` | `/bookpress/bookowl` | BookPress subsite `bookowl` |
| `market.bookowl.org` | `/owlpress` | OwlPress |
| `chosachcu.com`, `www.chosachcu.com` | `/bookpress/cheephub` | BookPress subsite `cheephub` |
| `sachcugiare.vn`, `www.sachcugiare.vn` | `/bookpress/cheephub` | BookPress subsite `cheephub` |
| `cheephub.com`, `www.cheephub.com` | `/owlroyalty/cheephub` | OwlRoyalty storefront |
| `admin.bookowl.org` | `agents panel :8888` | RBAC login (role `root`), server block riêng |
| `<label>.bookowl.org` | `/bookpress/<label>` | **Tự động** — chỉ cần thêm DNS |

### Thêm một BookPress subsite mới

1. Seed/đăng ký subsite trong DB với `subsite_id = <label>`.
2. Thêm DNS `A` (hoặc CNAME) cho `<label>.bookowl.org` trỏ về Cloudflare/server.
3. Không cần sửa nginx: host `<label>.bookowl.org` tự map thành
   `/bookpress/<label>`.

Nếu subsite chưa tồn tại, ứng dụng trả **trang 404 thương hiệu BookPress** (không
phải JSON) kèm CTA đăng nhập để tạo website bán sách —
`modules/BookPress/Controllers/Http/SubsiteController.php`.

### Thêm một domain riêng (không phải `*.bookowl.org`)

Thêm một dòng vào `map $host $tenant_prefix` trong
`/etc/nginx/conf.d/00-bookowl-upstreams.conf`, sau đó `nginx -t && systemctl reload nginx`.

> **Lưu ý DNS:** `chosachcu.com` hiện đang trỏ về `3.33.251.168` /
> `15.197.225.128` (AWS parking), **không phải** server này. Origin đã cấu hình
> đúng nhưng phải đổi DNS tại registrar/Cloudflare thì mới live.

---

## 3. Các dịch vụ systemd

| Unit | User | Port | Vai trò | Trạng thái |
|---|---|---|---|---|
| `bookowl-roadrunner.service` | `bookowl` | `127.0.0.1:8080` | App server (PHP workers) | enabled, active |
| `bookowl-queue.service` | `bookowl` | — | Queue worker (`witals queue:work database --queue=sync`) | enabled, active |
| `bookowl-book-tokens.service` | `bookowl` | — | Mint/transfer book tokens cho đơn đã trả tiền | enabled, active |
| `bookowl-agents-panel.service` | `root` | `127.0.0.1:8888` | Control panel (SPA + API) | enabled, active |
| `bookowl-agents-service.service` | `root` | `127.0.0.1:8081` | Rust write API (DB writes) | enabled, active |
| `bookowl-agents-daemon.service` | `root` | — | CLI agent daemon (đã gom về generator) | **disabled** |
| `bookowl-nginx-sync.timer` + `bookowl-nginx-sync.service` | `root` | — | Sinh lại nginx config từ DB mỗi phút (`bookowl-agents nginx-sync`) | enabled, active |
| `bookowl-nhanh-orders.service` | `bookowl` | — | (đã loại bỏ) poll đơn Nhanh.vn trực tiếp | **disabled/không dùng** (đồng bộ Nhanh đi qua `bookowl-queue`) |

### Lệnh vận hành

```bash
# Trạng thái tổng quan
systemctl status bookowl-roadrunner bookowl-queue bookowl-book-tokens \
                 bookowl-agents-panel bookowl-agents-service

# Restart sau khi đổi code / clear cache
systemctl restart bookowl-roadrunner
systemctl restart bookowl-queue bookowl-book-tokens

# Log
journalctl -u bookowl-roadrunner -f
journalctl -u bookowl-agents-panel -f
journalctl -u bookowl-agents-service -f

# Bật/tắt dịch vụ
systemctl enable --now <unit>
systemctl disable --now <unit>
```

### Vì sao `bookowl-agents-daemon` bị tắt?

`bookowl-agents daemon` không còn tự ghi vhost riêng lẻ; nó uỷ quyền cho
`bookowl-nginx-conf` (xem mục 7). Dùng `bookowl-nginx-sync.timer` + panel API
thay vì bật daemon cũ.

### Đồng bộ Nhanh.vn (bắt buộc)

Mọi import/sync Nhanh.vn (products, categories, orders, customers, depots/kho, inventory, ...) **chỉ chạy qua queue**:
- API/UI tạo job bằng `NhanhConnectionService::startSync()` / `POST /bookpress/api/{siteId}/catalog/import` (enqueue).
- `SyncEngine` dispatch `RunSyncJob` lên queue `sync` (database).
- Worker `bookowl-queue.service` (`php witals queue:work database --queue=sync`) thực thi.
- Không dùng lệnh/daemon import trực tiếp (`nhanh:sync`, `nhanh:import`, `nhanh-orders:work`, `sync:run-job`).

---

## 4. Cơ sở dữ liệu

- PostgreSQL 19, cluster `19/main`, listen `127.0.0.1:5432`.
- Ứng dụng dùng `DB_CONNECTION=pgsql`; prefix bảng `bow_`.
- Migration + seed đã chạy; `bow_options.presto_installed = 1`.
- Seed sẵn hai subsite: `bookowl` (BookPress) và `cheephub` (BookPress + OwlRoyalty).

### Truy vấn nhanh

```bash
su -s /bin/bash bookowl -c \
  "PGPASSWORD='<db-password>' psql -h 127.0.0.1 -U prestoworld -d bookowl -c '\\dt bow_*'"
```

Thông tin kết nối lấy từ `.env` (`DB_PGSQL_*`). Không ghi mật khẩu vào tài liệu.

### Kiểm tra migration / seed

```bash
cd /home/bookowl/bookowl.org
php witals migrate:status   # nếu command khả dụng
php witals db:seed
```

> Seed lại có thể ghi đè dữ liệu demo — chỉ chạy khi hiểu rõ.

---

## 5. Control plane `agents`

`agents/` là git submodule gồm CLI Rust, write API và panel điều khiển server.

### 5.1 Panel — `admin.bookowl.org`

- Chạy tại `127.0.0.1:8888` (Rust axum + SPA React đã build trong `agents/panel/dist`).
- nginx proxy `admin.bookowl.org` → `bookowl_agents`; **không còn HTTP Basic Auth**.
  Việc xác thực do panel tự làm bằng tài khoản Bookowl/RBAC.
- Đăng nhập tại `https://admin.bookowl.org/` với username/email và mật khẩu.

**Quy tắc đăng nhập (RBAC):**

| Kiểm tra | Nguồn |
|---|---|
| Mật khẩu | `bow_users.password_hash` (bcrypt `$2y$`, panel tự chuẩn hoá sang `$2b$`) |
| Trạng thái | `bow_users.status = 'active'` |
| Quyền vào panel | role `root` — `bow_acl_subject_roles.subject = '<user_id>'` (hoặc `user-<user_id>`) **hoặc** `bow_users.role = 'root'` |

- Chỉ tài khoản có role `root` mới đăng nhập được; user thường bị từ chối `403`.
- Phiên là cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` khi qua HTTPS), lưu
  trong bộ nhớ panel, TTL 12 giờ. Restart panel sẽ buộc đăng nhập lại.
- Mọi `/api/*` (trừ `/api/auth/login`, `/api/auth/logout`) đều yêu cầu phiên hợp lệ;
  SPA và asset tĩnh vẫn công khai nhưng không chứa dữ liệu.

Cấp/thu quyền root cho một tài khoản:

```bash
sudo -u bookowl psql -d bookowl -c \
  "INSERT INTO bow_acl_subject_roles (subject, role) VALUES ('<user_id>', 'root') \
   ON CONFLICT (subject, role) DO NOTHING;"
```

Gỡ quyền:

```bash
sudo -u bookowl psql -d bookowl -c \
  "DELETE FROM bow_acl_subject_roles WHERE subject = '<user_id>' AND role = 'root';"
```

- Panel chạy bằng `root` vì cần gọi `systemctl`, `nginx`, `certbot`; unit đã bỏ
  `ProtectHome` và mở `ReadWritePaths` cần thiết.

Các nhóm API chính:

| Nhóm | Endpoint |
|---|---|
| Xác thực | `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me` |
| Tổng quan | `GET /api/overview` |
| Tài nguyên | `GET /api/resources` (CPU/RAM/disk/network) |
| Dịch vụ | `GET /api/services`, `POST /api/daemon/control` |
| Tiến trình | `GET /api/processes` |
| Log | `GET /api/logs` |
| nginx | `GET /api/nginx/status`, `POST /api/nginx/reload` |
| TLS | `GET /api/tls`, `POST /api/tls/renew` (`{\"dry_run\":true}` mặc định), `POST /api/tls/issue` |
| Crawler | `/api/crawler/*`, `/api/facebook/*` |
| Hosting/backup | `/api/hosting`, `/api/backups` |

### 5.2 Write API — `bookowl-agents-service`

- Chạy tại `127.0.0.1:8081` (Rust axum + sqlx/PostgreSQL).
- **Chỉ loopback**, không có auth — tuyệt đối không mở port ra ngoài.
- Bind mặc định `127.0.0.1`; có thể override bằng `AGENT_API_BIND`.
- Env: `agents/service/.env` (`AGENT_DB_*`, crawler, notification, Facebook, Gemini).
- Health check: `curl http://127.0.0.1:8081/v1/health`.

Endpoint tiêu biểu: `/v1/books`, `/v1/crawl-state`, `/v1/facebook/profiles`,
`/v1/facebook/posts`, `/v1/facebook/inventory`, `/v1/facebook/crawl/jobs`,
`/v1/facebook/warehouses`.

### 5.3 Build lại

```bash
cd /home/bookowl/bookowl.org/agents
PATH=/root/.cargo/bin:$PATH CARGO_HOME=/root/.cargo \
  cargo build --release -p bookowl-agents-service -p bookowl-agents-panel

# Panel SPA (nếu đổi frontend)
cd panel
npm install --no-save @tailwindcss/oxide-linux-x64-gnu@4.3.5   # workaround npm optional deps
npm run build
```

Sau khi build: `systemctl restart bookowl-agents-panel bookowl-agents-service`.

---

## 6. TLS & chứng chỉ

Cloudflare kết thúc TLS công khai và kết nối origin bằng HTTPS ở chế độ **Full**
(không strict). Vì vậy:

- `bookowl.org` / `www.bookowl.org`: cert Let's Encrypt tại
  `/etc/letsencrypt/live/bookowl.org/`.
- `sachcugiare.vn` / `www.sachcugiare.vn` (BookPress `cheephub`): cert Let's Encrypt
  tại `/etc/letsencrypt/live/sachcugiare.vn/`, server block riêng trong
  `10-bookowl-domains.conf`.
- Mọi host còn lại (`store`, `market`, `admin`, `*.bookowl.org`, domain ngoài):
  dùng **self-signed fallback** `/etc/nginx/ssl/bookowl-fallback.crt|key`
  (CN `bookowl.org`, hạn 10 năm). Cloudflare chấp nhận cert này.
- `/.well-known/acme-challenge/` được phục vụ từ `/var/www/certbot/webroot`
  (snippet `bookowl-acme.conf`) để gia hạn HTTP-01.

### Kiểm tra & gia hạn

```bash
certbot certificates
certbot renew --dry-run --no-random-sleep-on-renew
systemctl list-timers | grep certbot   # certbot.timer tự gia hạn
```

`deploy/scripts/health-check.sh` kiểm tra cả cert `bookowl.org` và
`sachcugiare.vn` (còn hạn > 30 ngày) rồi chạy `certbot renew --dry-run`
kèm `--no-random-sleep-on-renew` để tránh chờ tới 8 phút.

Gia hạn thủ công/kiểm tra cũng có thể chạy từ panel `admin.bookowl.org` →
**TLS & Chứng chỉ**:

- **Kiểm tra gia hạn (dry-run)** → `POST /api/tls/renew` với `{"dry_run": true}`.
- **Gia hạn ngay** → `POST /api/tls/renew` với `{"dry_run": false}`.
- **Cấp chứng chỉ cho domain** → `POST /api/tls/issue` với
  `{"domain": "sachcugiare.vn", "include_www": true, "email": "..."}`.

`POST /api/tls/issue` là luồng "agents tự setup SSL":

1. Chạy `certbot certonly --webroot -w /var/www/certbot/webroot -d <domain>
   [-d www.<domain>] --cert-name <domain> --key-type ecdsa --expand`.
2. Nếu nginx chưa có `server_name <domain>`, agents tạo
   `/etc/nginx/conf.d/20-bookowl-tls-<domain>.conf` (HTTP→HTTPS + HTTPS server
   block dùng cert mới). Tenant BookPress lấy từ `site_id` trong
   `config/domains.json` (`cheephub` → `/bookpress/cheephub`).
3. `nginx -t`, rollback file vhost nếu lỗi, rồi reload nginx.
4. certbot tự tạo renewal config; `certbot.timer` + deploy hook lo gia hạn.

Panel gọi `certbot renew --non-interactive --no-random-sleep-on-renew`
(kèm `--dry-run` khi kiểm tra) nên chạy ngay thay vì chờ random delay tới 8 phút
của certbot. `certbot.timer` vẫn tự gia hạn định kỳ.

Deploy hook `/etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh` reload nginx
sau khi certbot cài chứng chỉ mới (webroot authenticator không tự reload).

Thêm domain mới vào cùng cert (thủ công):

```bash
certbot certonly --webroot -w /var/www/certbot/webroot \
  -d bookowl.org -d www.bookowl.org -d <domain-mới>
nginx -t && systemctl reload nginx
```

Hoặc thêm domain vào `config/domains.json` (kèm `site_id` BookPress) rồi dùng
panel → **TLS & Chứng chỉ** → **Cấp / gia hạn SSL**.

> Let's Encrypt đã ngừng OCSP (2025) nên `ssl_stapling` đã được bỏ để tránh warning.

---

## 7. Cấu hình nginx

| File | Vai trò |
|---|---|
| `/etc/nginx/conf.d/00-bookowl-upstreams.conf` | Upstream + `map $http_upgrade` + `map $bookpress_site` (không chứa domain) |
| `/etc/nginx/conf.d/05-bookowl-generated.conf` | **Generated**: `map $host $tenant_prefix` duy nhất + vhost TLS cho domain có cert LE |
| `/etc/nginx/conf.d/10-bookowl-domains.conf` | Các `server` block tĩnh: catch-all, apex, `sachcugiare.vn`, admin |
| `snippets/bookowl-tenant-locations.conf` | `location = /` và `location /` → `$tenant_prefix` |
| `snippets/bookowl-app-passthrough.conf` | Pass-through `/assets/`, `/content/`, `/bookpress/`, `/owlpress/`, `/owlroyalty/`, `/api/`, `/admin`, `/dashboard`, … |
| `snippets/bookowl-proxy-headers.conf` | Header proxy + WebSocket upgrade + timeout |
| `snippets/bookowl-acme.conf` | ACME HTTP-01 |
| `snippets/bookowl-ssl.conf` | TLS session/protocol/HSTS dùng chung |

Catch-all server (default_server) nhận mọi host chưa có server block và vẫn áp
dụng `$tenant_prefix`, nên subdomain lạ tự rơi vào BookPress.

### Sinh cấu hình từ DB (nguồn duy nhất)

`05-bookowl-generated.conf` do `bookowl-nginx-conf` sinh ra, gom tất cả host
từ `config/domains.json`, `bow_bookpress_subsites.custom_domain`,
`bow_bookpress_store_domains`, `bow_royalty_sites`, `bow_owlpress_*` (và các
host tĩnh). Trước khi ghi file, generator kiểm tra xung đột prefix / trùng
`server_name`, ghi file tạm + rename nguyên tử, chạy `nginx -t` rồi reload;
nếu lỗi sẽ tự khôi phục bản sao lưu.

- Tự động: `bookowl-nginx-sync.timer` chạy mỗi phút.
- Thủ công (CLI): `bookowl-agents nginx-sync [--dry-run]`
- Thủ công (panel, cần đăng nhập root): `GET /api/nginx/generated` (xem trước),
  `POST /api/nginx/sync` (áp dụng).

Khi thêm domain trong dashboard BookPress, `DomainProvisioningAgent` chỉ cập
nhật `config/domains.json` + cấp cert; nginx được generator đồng bộ ở chu kỳ
tiếp theo (không còn ghi file `20-bookowl-tls-*.conf` riêng lẻ).

Bản copy cấu hình đang chạy được lưu trong repo tại `deploy/nginx/live/`
(`nginx.conf`, `conf.d/`, `snippets/bookowl-*.conf`). Sau mỗi lần sửa nginx trên
server, đồng bộ lại để lưu lịch sử:

```bash
sudo ./deploy/scripts/sync-nginx-config.sh
git add deploy/nginx/live && git commit -m "chore(nginx): sync live config"
```

Xem chi tiết trong `deploy/nginx/live/README.md`.

```bash
nginx -t && systemctl reload nginx
```

---

## 8. Biến môi trường

### Ứng dụng — `/home/bookowl/bookowl.org/.env`

Nhóm chính (không ghi giá trị thật vào repo):

- `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_LOCALE`
- `DB_CONNECTION=pgsql`, `DB_PGSQL_{HOST,PORT,DATABASE,USERNAME,PASSWORD}`
- `PW_TABLE_PREFIX=bow_`, `PW_FORCE_HTTPS=false`, `PW_DEBUG`
- `QUEUE_CONNECTION=database`
- `ADMIN_USERNAME`, `ADMIN_PASSWORD`, `ADMIN_EMAIL`
- `BOOKPRESS_HEADLESS_BUSINESS_ID`, `OWLROYALTY_HEADLESS_BUSINESS_ID`
- Facebook crawler: `FB_*`, `CHROME_*`
- AI: `GEMINI_API_KEY`, `GEMINI_MODEL`, `GROQ_API_KEY`, `GROQ_MODEL`
- Notification: `SLACK_*`, `TELEGRAM_*`
- Legacy MySQL: `DB_MYSQL_*` (không dùng khi `DB_CONNECTION=pgsql`)

### Agents — `agents/service/.env`

`AGENT_DB_*`, `AGENT_CRAWLER_*`, `AGENT_SLACK_*`, `AGENT_TELEGRAM_*`, `FB_*`,
`GEMINI_*`.

---

## 9. Runbook vận hành

### Deploy code mới

```bash
cd /home/bookowl/bookowl.org
git pull --recurse-submodules
composer install --no-dev --optimize-autoloader   # nếu đổi dependency PHP

# Xoá cache page/theme để tránh HTML cũ (JS hash cũ)
rm -rf storage/framework/cache/pw/page/*

systemctl restart bookowl-roadrunner bookowl-queue bookowl-book-tokens
journalctl -u bookowl-roadrunner -n 50 --no-pager
```

> `template-canvas.php` đọc hash bundle từ
> `public/assets/modules/BookPress/.vite/manifest.json`, nên sau khi build lại
> frontend không cần sửa template — chỉ cần clear cache và restart RoadRunner.

### Kiểm tra sức khoẻ

```bash
# App nội bộ
curl -sI http://127.0.0.1:8080/ | head -1
curl -s  http://127.0.0.1:8081/v1/health

# Qua nginx (Host header)
curl -sI -H 'Host: bookowl.org' http://127.0.0.1/
curl -sI -H 'Host: ocu.bookowl.vn' http://127.0.0.1/
curl -sI -H 'Host: test.bookowl.org' http://127.0.0.1/   # 404 trang BookPress

# Panel: trang login 200, API 401 khi chưa đăng nhập
curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: admin.bookowl.org' http://127.0.0.1/
curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: admin.bookowl.org' http://127.0.0.1/api/overview

# Script có sẵn
./deploy/scripts/health-check.sh
```

### Backup nhanh DB

```bash
su -s /bin/bash bookowl -c \
  "PGPASSWORD='<db-password>' pg_dump -h 127.0.0.1 -U prestoworld -Fc bookowl" \
  > /var/backups/bookowl-$(date +%F).dump
```

---

## 10. Troubleshooting

| Triệu chứng | Nguyên nhân thường gặp | Cách xử lý |
|---|---|---|
| `502 Bad Gateway` | RoadRunner chết / chưa restart | `systemctl status bookowl-roadrunner`, xem `journalctl`, restart |
| `admin.bookowl.org` trả 500 | panel chết, hoặc sai proxy headers | `systemctl status bookowl-agents-panel`; `ss -ltnp \| grep 8888` |
| Không đăng nhập được panel | sai mật khẩu, user không `active`, hoặc thiếu role `root` | Kiểm tra `bow_users.status`, `bow_acl_subject_roles`; `journalctl -u bookowl-agents-panel -n 50` |
| CSS/JS trả `text/html` | Request rơi vào route app thay vì file tĩnh | Kiểm tra `bookowl-app-passthrough.conf`, `curl -I` đúng `Content-Type`, clear cache |
| Trang vẫn load JS hash cũ | Page cache giữ HTML cũ | `rm -rf storage/framework/cache/pw/page/*` + restart RoadRunner |
| Panel API 500 khi gọi certbot | Panel bị sandbox không ghi được `/etc/letsencrypt` | Kiểm tra `ReadWritePaths` trong unit panel |
| Write API 500 | SQL lỗi kiểu/placeholder (PostgreSQL) | `journalctl -u bookowl-agents-service` (log `db error at line …`) |
| Subdomain trả JSON lỗi | Chưa deploy bản 404 mới | Kiểm tra `SubsiteController`, clear cache, restart |
| Domain không vào được | DNS chưa trỏ về server | `host <domain> 1.1.1.1`; cập nhật DNS/Cloudflare |
| Cert lỗi trên trình duyệt | Cloudflare không ở mode Full / DNS chưa proxy | Kiểm tra SSL/TLS mode = Full, bật proxy (orange cloud) |

### Kiểm tra port / tiến trình

```bash
ss -ltnp | grep -E ':80|:443|:8080|:8081|:8888'
pgrep -af 'rr serve|bookowl-agents|php .*index.php'
```

---

## 11. Bảo mật

- `bookowl-agents-service` (8081) và panel (8888) **chỉ loopback**; không mở
  firewall/port ra ngoài.
- Panel công khai duy nhất qua `admin.bookowl.org`, xác thực bằng Bookowl RBAC;
  chỉ role `root` được vào. Không commit mật khẩu vào repo.
- Không dùng chung mật khẩu admin Bookowl cho người khác; cấp role `root` qua
  `bow_acl_subject_roles` khi thật sự cần.
- Giữ `.env` quyền `640`, owner `bookowl`.
- Cloudflare nên bật proxy cho mọi bản ghi; origin chỉ nên nhận traffic từ
  Cloudflare (nếu cần, giới hạn firewall theo dải IP Cloudflare).
- RoadRunner chạy user `bookowl`; panel/service chạy `root` vì cần quyền hệ
  thống — hạn chế tối đa endpoint nguy hiểm (`/api/shell`) và luôn sau RBAC login.

---

## 12. Legacy

Các thành phần sau **không còn là kiến trúc hiện tại**, chỉ giữ để tham khảo:

- `bookowl-root.service`, `bookowl-user.service` — daemon cũ quản lý nginx/SSL
  và queue ảnh. Hiện không cài đặt; thay bằng nginx config tĩnh + systemd units
  mới.
- `/var/www/bookowl.org` — đường dẫn cũ trong `config/domains.json`,
  `deploy/scripts/deploy.sh`, `deploy/scripts/update.sh`. Ứng dụng thực tế nằm ở
  `/home/bookowl/bookowl.org`.
- PHP-FPM (`php8.3-fpm`, port 9000) — không dùng; PHP chạy trong RoadRunner.
- `Caddyfile` — không dùng; nginx là web server.

Khi viết lại script deploy, ưu tiên các đường dẫn và dịch vụ trong tài liệu này.
