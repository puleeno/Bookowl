# Snapshot cấu hình nginx production

Thư mục này là **bản copy** của cấu hình nginx đang chạy trên server, dùng để
lưu lịch sử thay đổi trong git. Nguồn thật (source of truth) vẫn là `/etc/nginx`.

```
live/
├── nginx.conf                  # /etc/nginx/nginx.conf
├── conf.d/*.conf               # /etc/nginx/conf.d/*.conf
└── snippets/bookowl-*.conf     # /etc/nginx/snippets/bookowl-*.conf
```

Không copy thư mục `/etc/nginx/ssl/` (chứa private key) vào repo.

## Đồng bộ từ server vào repo

```bash
sudo ./deploy/scripts/sync-nginx-config.sh
git add deploy/nginx/live
git commit -m "chore(nginx): sync live config"
```

## Khôi phục / so sánh

```bash
# Xem khác biệt giữa bản trong repo và bản đang chạy
diff -ru deploy/nginx/live/conf.d /etc/nginx/conf.d
diff -ru deploy/nginx/live/snippets /etc/nginx/snippets

# Khôi phục (cẩn thận: ghi đè cấu hình đang chạy)
sudo cp deploy/nginx/live/nginx.conf /etc/nginx/nginx.conf
sudo cp deploy/nginx/live/conf.d/*.conf /etc/nginx/conf.d/
sudo cp deploy/nginx/live/snippets/bookowl-*.conf /etc/nginx/snippets/
sudo nginx -t && sudo systemctl reload nginx
```

Các file `*.template` ở thư mục cha là mẫu dùng bởi `deploy/scripts/deploy.sh`
cho host mới; snapshot `live/` phản ánh đúng cấu hình của máy chủ hiện tại.

## Vhost do agents tự sinh

`POST /api/tls/issue` của panel agents có thể tạo thêm
`conf.d/20-bookowl-tls-<domain>.conf` sau khi cấp chứng chỉ Let's Encrypt.
Các file này cũng sẽ được `sync-nginx-config.sh` copy vào snapshot khi tồn tại;
có thể xoá an toàn nếu domain tương ứng không còn dùng.
