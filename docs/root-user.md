# Tạo tài khoản root cho BookPress

BookOwl xác thực tài khoản native từ bảng `pw_users` (hoặc bảng
`<PW_TABLE_PREFIX>users` nếu cấu hình prefix khác). Hiện tại dự án chưa có lệnh
CLI riêng để tạo user; không cần cài WordPress hay dùng WP-CLI.

User có `role = 'root'` được phép truy cập dashboard và API của mọi BookPress
site, không phụ thuộc vào chủ sở hữu site.

## Tạo tài khoản

1. Tạo password hash bằng PHP CLI trên máy tin cậy. Lệnh đọc mật khẩu từ stdin,
   không đưa mật khẩu vào command arguments:

   ```bash
   php -r '$password = rtrim(stream_get_contents(STDIN), "\r\n"); echo password_hash($password, PASSWORD_DEFAULT), PHP_EOL;'
   ```

   Nhập mật khẩu mạnh rồi nhấn `Ctrl-D` (macOS/Linux). Sao chép hash được in ra;
   không lưu mật khẩu rõ trong database.

2. Dùng công cụ quản trị database của BookOwl để chạy SQL dưới đây. Thay
   `<PASSWORD_HASH>` bằng hash vừa tạo. Nếu `PW_TABLE_PREFIX` không phải `pw_`,
   đổi tên bảng cho khớp prefix:

   ```sql
   INSERT INTO pw_users
       (username, email, display_name, role, status, password_hash, created_at, updated_at)
   VALUES
       ('bookowl-root', 'root@example.com', 'BookOwl Root', 'root', 'active',
        '<PASSWORD_HASH>', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);
   ```

   `username` và `email` phải chưa được dùng. Bảng này có unique constraint cho
   email và username.

## Cấp role root cho user hiện có

Nếu user đã tồn tại trong `pw_users`, không tạo bản ghi trùng; chỉ cập nhật role:

```sql
UPDATE pw_users
SET role = 'root', updated_at = CURRENT_TIMESTAMP
WHERE email = 'root@example.com';
```

Nếu prefix bảng đã được tùy chỉnh, thay `pw_users` bằng tên bảng tương ứng.

## Xác minh

Kiểm tra role trong database:

```sql
SELECT username, email, role, status
FROM pw_users
WHERE email = 'root@example.com';
```

Kết quả cần có `role = root` và `status = active`. Sau đó đăng nhập tại `/login`
bằng email và mật khẩu vừa đặt, rồi mở dashboard của một BookPress site mà user
không sở hữu.

## Lưu ý bảo mật

- Chỉ cấp role `root` cho tài khoản vận hành đáng tin cậy; role này bỏ qua kiểm
  tra ownership trên các dashboard/API BookPress site.
- Không đặt mật khẩu dạng plaintext vào SQL hoặc commit mật khẩu/hash vào source
  control.
- Tạo backup database trước khi sửa trực tiếp dữ liệu production.
