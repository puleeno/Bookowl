# Schema Registry & Witals Migration - Tài liệu tổng hợp

## 1. Tổng quan

Dự án Bookowl sử dụng **hai hệ thống riêng biệt** để quản lý cấu trúc database:

| Hệ thống | Bảng lưu trữ | Mục đích | Công cụ quản lý |
|----------|-------------|----------|-----------------|
| **Migration tracking** | `bow_migrations` | Ghi lại migration SQL đã chạy | `witals migrate` |
| **Schema registry** | `schema_registry` | Ghi lại phiên bản schema của từng module ORM | Cycle ORM / `witals schema:sync` |

Hai hệ thống này **không liên quan trực tiếp** đến nhau. Việc có bảng trong `schema_registry` không ảnh hưởng đến việc `witals migrate` skip hay không, và ngược lại.

---

## 2. Bảng `bow_migrations` (Witals Migration)

Đây là bảng lưu lịch sử migration SQL đã chạy. Mỗi migration file sẽ có một bản ghi tương ứng khi đã được thực thi thành công.

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| `id` | BIGINT | Khóa chính, auto-increment |
| `migration` | VARCHAR | Tên file migration (ví dụ: `005_product_authors`) |
| `batch` | INTEGER | Số batch migration (migration chạy cùng lúc sẽ có cùng batch) |
| `executed_at` | DATETIME | Thời gian migration được thực thi |

### Cách hoạt động

Khi chạy `php witals migrate`:
1. Witals quét tất cả file migration trong các thư mục `migrations/`
2. So sánh tên file migration với các bản ghi trong `bow_migrations`
3. Nếu migration đã có trong bảng → bỏ qua (`SKIP`)
4. Nếu migration chưa có → thực thi migration SQL rồi ghi lại vào bảng

### Ví dụ dữ liệu

```sql
SELECT * FROM bow_migrations WHERE migration LIKE '%bookowl%';
```

| id | migration | batch | executed_at |
|----|-----------|-------|-------------|
| 35 | 005_product_authors | 5 | 2026-11-06 15:30:00 |
| 36 | 006_product_publishers_print_places | 5 | 2026-11-06 15:30:00 |
| 37 | 007_product_partners | 5 | 2026-11-06 15:30:00 |

---

## 3. Bảng `schema_registry` (Cycle ORM)

Đây là bảng lưu thông tin phiên bản schema của từng module ORM. Chỉ có module nào đã **chạy lệnh sync schema** mới xuất hiện ở đây.

| Cột | Kiểu | Mô tả |
|-----|------|-------|
| `id` | BIGINT | Khóa chính |
| `module` | VARCHAR | Tên module (ví dụ: `access-control`, `book-catalog`) |
| `schema_version` | VARCHAR | Phiên bản schema (ví dụ: `1.1.0`) |
| `schema_hash` | VARCHAR | Hash của cấu trúc schema (dùng để detect thay đổi) |
| `synced_at` | DATETIME | Thời gian sync lần cuối |

### Ví dụ dữ liệu

```sql
SELECT * FROM schema_registry;
```

| id | module | schema_version | schema_hash | synced_at |
|----|--------|----------------|-------------|-----------|
| 1 | access-control | 1.1.0 | 82c8ae5b... | 2026-10-29 22:34:15 |

### Tại sao chỉ có `access-control`?

Vì chỉ module **access-control** đã chạy lệnh sync schema. Các module khác (BookCatalog, Ecommerce, v.v.) chưa chạy lệnh sync schema, do đó không xuất hiện trong bảng này. Hệ thống vẫn hoạt động bình thường mà không cần tất cả module đều có trong `schema_registry`.

---

## 4. Cách tương thích giữa hai hệ thống

| Hành động | Bảng ảnh hưởng | Lệnh |
|-----------|---------------|------|
| Chạy migration SQL | `bow_migrations` | `php witals migrate` |
| Sync schema ORM | `schema_registry` | `php witals schema:sync` (hoặc tương ứng) |
| Kiểm tra trạng thái | `bow_migrations` | `php witals migrate` (xem SKIP) |
| Kiểm tra schema version | `schema_registry` | `SELECT * FROM schema_registry` |

### Quy tắc vàng

1. **Luôn đánh dấu migration vào `bow_migrations`** sau khi tạo bảng qua SQL trực tiếp, để tránh `witals migrate` chạy lại gây lỗi.
2. **Không bắt buộc mọi module phải có trong `schema_registry`**. Chỉ cần những module sử dụng tính năng auto-sync schema của Cycle ORM.
3. **Nếu muốn thêm module mới vào `schema_registry`**, chạy lệnh sync schema cho module đó.

---

## 5. Troubleshooting

### Lỗi: `witals migrate` báo lỗi `1171 All parts of a PRIMARY KEY must be NOT NULL`

**Nguyên nhân:** Migration file sử dụng Cycle schema API (`$schema->primary('id')`) mà không định nghĩa cột `id` với `nullable(false)` trước đó, hoặc cột `id` không có giá trị mặc định.

**Cách khắc phục:**
- Sử dụng raw SQL (`$db->query("CREATE TABLE ...")`) thay vì Cycle schema API để tránh vấn đề này.
- Hoặc định nghĩa cột `id` rõ ràng: `$schema->column('id')->bigInteger()->nullable(false)->defaultValue(0);` trước khi gọi `$schema->primary('id')`.

### Lỗi: Migration không được skip dù đã chạy

**Nguyên nhân:** Tên migration trong file không trùng với tên trong `bow_migrations`, hoặc migration chưa được ghi vào bảng.

**Cách khắc phục:** Kiểm tra tên migration file có khớp với giá trị trong cột `migration` của `bow_migrations`. Nếu chưa có, chèn bản ghi thủ công:

```sql
INSERT INTO bow_migrations (migration, batch, executed_at)
VALUES ('ten_migration_file', 5, NOW());
```

---

## 6. Danh sách migration đã thực thi (hiện tại)

Tất cả 56 migration đã được đánh dấu trong `bow_migrations`, bao gồm:

- `001_accounting_tables` → `007_product_partners` (các migration Bookowl)
- `2026_10_09_000001_add_users_and_post_meta` → `2026_10_22_000003_content_taxonomy_tables` (các migration hệ thống)
- Các migration module khác (Ecommerce, Inventory, OwlPress, SocialFeed, v.v.)

Danh sách đầy đủ có thể xem bằng lệnh:

```sql
SELECT migration FROM bow_migrations ORDER BY id;
```

---

## 7. Khi nào cần thêm module vào `schema_registry`?

Chỉ cần thêm khi:
- Sử dụng tính năng auto-sync schema của Cycle ORM cho module đó
- Muốn theo dõi phiên bản schema của module đó trong bảng `schema_registry`
- Cần detect thay đổi cấu trúc schema tự động

Nếu không sử dụng tính năng này, **không cần** thêm module vào `schema_registry`. Hệ thống vẫn hoạt động bình thường với các bảng đã tạo qua migration SQL.

---

## 8. Tóm tắt

| Câu hỏi | Câu trả lời |
|---------|-------------|
| `schema_registry` và `bow_migrations` có liên quan? | **Không**, hai hệ thống riêng biệt |
| Tất cả module phải có trong `schema_registry`? | **Không**, chỉ module chạy sync schema |
| `witals migrate` kiểm tra bảng nào? | `bow_migrations` |
| Có thể tạo bảng qua SQL thay vì migration? | **Có**, nhưng phải đánh dấu vào `bow_migrations` sau đó |
| Lỗi `1171 PRIMARY KEY must be NOT NULL` do gì? | Cycle schema API tạo PRIMARY KEY trên cột nullable, dùng raw SQL để tránh |

---

**Tác giả:** Bookowl Development Team  
**Cập nhật lần cuối:** 2026-11-07
