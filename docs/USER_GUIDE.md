# BookOwl Platform - Hướng Dẫn Người Dùng

Chào mừng bạn đến với **BookOwl** - nền tảng quản lý sách, bán hàng đa kênh và hệ thống trung thành khách hàng toàn diện.

---

## 1. Tổng Quan Hệ Thống

BookOwl bao gồm các module chính:

| Module | Mô Tả |
|--------|-------|
| **BookPress** | Quản lý cửa hàng sách, sản phẩm, đơn hàng, khách hàng |
| **OwlRoyalty** | Hệ thống tích điểm & đổi quà (Loyalty) cho nhóm BookPress |
| **OwlPress** | Website bán hàng đa kênh, phân phối sách |
| **Ecommerce** | Giỏ hàng, thanh toán, đơn hàng, kho |
| **Accounting** | Kế toán, thu chi, báo cáo tài chính |
| **MarketingCampaign** | Chiến dịch marketing, email, SMS, Zalo |
| **SocialFeed** | Bài viết xã hội, tương tác người dùng |
| **Inventory** | Quản lý kho, tồn kho, nhập xuất |
| **NhanhDataConnector** | Đồng bộ dữ liệu từ Nhanh.vn |
| **Dashboard** | Trang quản trị trung tâm (Seller Center) |

---

## 2. Hệ Thống OwlRoyalty - Tích Điểm & Đổi Quà

### 2.1 Khái Niệm Cốt Lõi

- **Royalty**: Một hệ thống trung thành do 1 user tạo ra (Owner). Chỉ 1 user tạo 1 Royalty.
- **Linked Sites**: Các BookPress khác được mời tham gia Royalty để chia sẻ điểm chung.
- **Product Credits**: Cấu hình điểm tích cho từng sản phẩm (dùng **giá trần** - giá gốc chủ shop).
- **Currency**: Đơn vị tiền tệ ảo (mặc định: **xu** 🪙, 1 xu = 1000 điểm).

### 2.2 Ba Bối Cảnh Dashboard

| URL | Người Dùng | Chức Năng |
|-----|------------|-----------|
| `/dashboard/owlroyalty-dashboard` | **Root/Admin** | Thống kê hệ thống, tạo Royalty cho khách hàng |
| `/bookpress/{siteId}/dashboard/bookpress-owlroyalty` | **Chủ BookPress** | Tạo Royalty site, liên kết BookPress khác |
| `/owlroyalty/{siteId}` | **Royalty Site** | Dashboard riêng cho từng Royalty site |

### 2.3 Quy Trình Tạo & Quản Lý Royalty

#### Bước 1: Tạo Royalty (Tại BookPress Dashboard)
1. Vào `/bookpress/{siteId}/dashboard/bookpress-owlroyalty`
2. Click **"Tạo Royalty Mới"**
3. Điền: Tên Royalty, Đơn vị tiền tệ, Tỷ lệ đổi, Điểm tối thiểu đổi quà
4. Submit → Royalty được tạo với bạn là **Owner**

#### Bước 2: Cấu Hình Sản Phẩm (Product Credits)
1. Vào tab **"Sản Phẩm & Điểm"**
2. Chọn sản phẩm từ BookPress
3. Chọn chế độ tính điểm:
   - **Theo %**: `Điểm = Giá trần × Tỷ lệ × Số lượng`
   - **Điểm cố định**: `Điểm = Điểm cố định × Số lượng`
   - **Kết hợp**: `Điểm = (Giá trần × Tỷ lệ + Điểm cố định) × Số lượng`
4. Lưu cấu hình

#### Bước 3: Mời BookPress Khác (Linked Sites)
1. Vào tab **"BookPress Liên Kết"**
2. Click **"Mời BookPress"**
3. Chọn BookPress từ danh sách có sẵn
4. Gán vai trò: **Partner** (đối tác) hoặc **Affiliate** (liên kết)
5. BookPress được mời nhận yêu cầu → **Duyệt** → Trở thành **Active**

#### Bước 4: Tạo Quà Tặng (Gifts)
1. Vào tab **"Quà Tặng"**
2. Click **"Thêm Quà"**
3. Loại: Vật lý / Số / Voucher / Trải nghiệm
4. Cấu hình: Điểm cần, Tồn kho, Giới hạn/khách, Thời gian có sẵn
5. Xuất bản

#### Bước 5: Xử Lý Đơn Đổi Quà (Redemptions)
1. Vào tab **"Đơn Đổi Quà"**
2. Xem đơn: **Pending** → **Confirmed** → **Shipped** → **Delivered**
3. Hủy/Từ chối: Điểm tự động hoàn trả khách

### 2.4 Giao Diện Khách Hàng (Public Pages)

| URL | Chức Năng |
|-----|-----------|
| `/owlroyalty/{slug}/` | Trang chủ Royalty - giới thiệu chương trình |
| `/owlroyalty/{slug}/dashboard` | Bảng điểm cá nhân, cấp độ, lịch sử |
| `/owlroyalty/{slug}/gifts` | Cửa hàng quà tặng, đổi điểm lấy quà |
| `/owlroyalty/{slug}/redemptions` | Lịch sử đơn đổi quà của khách |
| `/owlroyalty/{slug}/history` | Lịch sử giao dịch điểm chi tiết |

### 2.5 Hệ Thống Cấp Độ Khách Hàng

| Cấp Độ | Điều Kiện | Lợi Ích |
|--------|-----------|---------|
| Bronze | Mặc định | Tích điểm tiêu chuẩn |
| Silver | 10,000 điểm | Tỷ lệ đổi tốt hơn 5% |
| Gold | 50,000 điểm | Tỷ lệ đổi tốt hơn 10%, ưu tiên hỗ trợ |
| Platinum | 200,000 điểm | Tỷ lệ đổi tốt hơn 15%, quà độc quyền |
| Diamond | 500,000 điểm | Tỷ lệ đổi tốt hơn 20%, VIP support |

### 2.6 Cấu Hình Môi Trường (.env)

```env
# Prefix bảng (fallback: PW_TABLE_PREFIX → pw_)
OWLROYALTY_TABLE_PREFIX=bow_

# Route prefix
OWLROYALTY_ROUTE_PREFIX=/owlroyalty

# Tiền tệ mặc định
OWLROYALTY_DEFAULT_CURRENCY_LABEL=xu
OWLROYALTY_DEFAULT_CURRENCY_SYMBOL=🪙
OWLROYALTY_DEFAULT_POINTS_PER_CURRENCY=1000

# Điểm tối thiểu để đổi quà
OWLROYALTY_MIN_REDEMPTION_POINTS=1000
```

---

## 3. BookPress - Quản Lý Cửa Hàng Sách

### 3.1 Tính Năng Chính
- Quản lý sản phẩm sách (tác giả, thể loại, NXB, ISBN)
- Quản lý đơn hàng, khách hàng
- Đa kho, đa cửa hàng (Subsites)
- Import từ Nhanh.vn
- SEO, Schema.org tự động

### 3.2 Dashboard BookPress
Truy cập: `/bookpress/{siteId}/dashboard`

Các nhóm menu:
- **Tổng Quan**: Thống kê bán hàng, khách hàng
- **Sản Phẩm**: Danh sách, danh mục, thẻ, import Nhanh
- **Đơn Hàng**: Quản lý đơn, trạng thái, in đơn
- **Khách Hàng**: Danh sách, phân nhóm, lịch sử mua
- **Marketing**: Chương trình trung thành (OwlRoyalty), chiến dịch
- **Cài Đặt**: Thông tin shop, domain, thanh toán, giao hàng

---

## 4. OwlPress - Website Bán Hàng Đa Kênh

### 4.1 Tính Năng
- Theme tùy chỉnh (Timeless, TwentyTwentyFive)
- Block-based page builder (Gutenberg-like)
- Context system: Home, Catalog, Vouchers, About
- Đa ngôn ngữ, đa tiền tệ
- Headless CMS support

### 4.2 Cấu Trúc Theme
```
content/themes/
├── timeless/           # Theme mặc định
│   ├── resources/blocks/  # Custom blocks
│   ├── context/           # Context definitions
│   └── templates/         # Page templates
└── twentytwentyfive/  # Theme thay thế
```

---

## 5. Dashboard (Seller Center) - Trang Quản Trị Trung Tâm

### 5.1 Truy Cập
- URL: `/dashboard`
- Yêu cầu: Đăng nhập với tài khoản root hoặc admin

### 5.2 Cấu Trúc Menu
Menu được đăng ký từ các module qua **JS Menu Registry**:
- Mỗi module tự đăng ký menu trong `__moduleMenus`
- Dashboard tự động merge vào navigation

### 5.3 Module Screens
Các màn hình module được đăng ký qua `__moduleScreens`:
- Tự động load khi truy cập route tương ứng
- Hỗ trợ preload bundle cho OwlRoyalty

---

## 6. API & Tích Hợp

### 6.1 Authentication
- JWT Bearer token trong header: `Authorization: Bearer <token>`
- Token chứa: `user_id`, `business_id`, `roles`, `permissions`

### 6.2 OwlRoyalty API - Tích Hợp Đơn Hàng

Khi BookPress tạo đơn hàng thành công, gọi API award points:

```bash
POST /owlroyalty/api/points/award
Content-Type: application/json
Authorization: Bearer <token>

{
  "royalty_external_id": "or_royalty_abc123",
  "order": { "external_id": "order_123", "code": "DH001" },
  "order_items": [
    { "product_external_id": "PROD001", "product_name": "Sách ABC", "quantity": 2, "unit_price": 150000 }
  ],
  "customer_external_id": "CUST001",
  "customer_name": "Nguyễn Văn A",
  "customer_mobile": "0901234567",
  "customer_email": "a@example.com"
}
```

Response:
```json
{
  "success": true,
  "points_earned": 3000,
  "new_balance": 15000,
  "tier": "Silver"
}
```

### 6.3 Tính Điểm Trước Khi Đặt (Calculate)

```bash
POST /owlroyalty/api/points/calculate
{
  "royalty_external_id": "or_royalty_abc123",
  "order_items": [
    { "product_external_id": "PROD001", "quantity": 2 }
  ]
}
```

---

## 7. Phân Quyền (RBAC)

### 7.1 Quyền OwlRoyalty

| Permission | Mô Tả |
|------------|-------|
| `owlroyalty:view` | Xem dashboard, báo cáo |
| `owlroyalty:create` | Tạo royalty mới |
| `owlroyalty:edit` | Sửa royalty |
| `owlroyalty:delete` | Xóa royalty |
| `owlroyalty:manage` | Full quyền (owner) |
| `owlroyalty:manage_gifts` | Quản lý quà tặng |
| `owlroyalty:manage_redemptions` | Xử lý đơn đổi quà |
| `owlroyalty:manage_linked_sites` | Quản lý BookPress liên kết |
| `owlroyalty:manage_product_credits` | Cấu hình tích điểm sản phẩm |
| `owlroyalty:adjust_points` | Điều chỉnh điểm thủ công |
| `owlroyalty:export` | Xuất báo cáo |

### 7.2 Vai Trò Mặc Định

| Role | Permissions |
|------|-------------|
| `owlroyalty.admin` | Tất cả quyền |
| `owlroyalty.editor` | View, create, edit, delete |
| `owlroyalty.viewer` | Chỉ xem |
| `owlroyalty.owner` | Chủ Royalty (tự động khi tạo) |
| `owlroyalty.partner` | Đối tác (chỉ xem) |

---

## 8. Lệnh Thường Dùng (CLI)

```bash
# Khởi động server
php witals serve                  # PHP built-in
php witals serve --roadrunner     # RoadRunner (production-like)

# Cache
php witals cache:clear            # Xóa tất cả cache

# Module
php witals make:module <name>     # Tạo module mới
php witals module:publish         # Publish config/migrations

# Database
php witals migrate                # Chạy migration
php witals migrate:rollback       # Rollback migration cuối
php witals migrate:status         # Xem trạng thái migration

# Test
./vendor/bin/phpunit              # Chạy tất cả test
./vendor/bin/phpunit --filter=OwlRoyalty  # Test module cụ thể

# Frontend (trong thư mục module)
cd modules/OwlRoyalty
npm run dev      # Dev server (port 3006)
npm run build    # Build production
npm run lint     # ESLint
npm run typecheck # TypeScript check
```

---

## 9. Xử Lý Sự Cố Thường Gặp

### 9.1 Menu Không Hiện Trong Dashboard
- Clear cache: `php witals cache:clear`
- Kiểm tra module có đăng ký `__moduleMenus` trong `src/index.tsx`
- Kiểm tra bundle đã build: `ls public/assets/modules/<ModuleName>/`

### 9.2 Màn Hình Module Không Load
- Kiểm tra `__moduleScreens` có đăng ký screen ID đúng
- Kiểm tra manifest.json có entry point
- Clear browser cache / hard refresh

### 9.3 Lỗi 403 API OwlRoyalty
- Đảm bảo JWT token có `user_id` trong payload
- Kiểm tra user có permission `owlroyalty:create` hoặc role `owlroyalty.owner`

### 9.4 Migration Lỗi
- Kiểm tra prefix bảng trong `.env`: `OWLROYALTY_TABLE_PREFIX`
- Xóa cache migration: `php witals cache:clear`
- Chạy lại: `php witals migrate`

---

## 10. Liên Hệ & Hỗ Trợ

- **Documentation**: `/docs` folder
- **Module Guide**: `docs/module-guide.md`
- **Architecture**: `ARCHITECTURE.md`
- **API Specs**: `specs/11-api-specs.md`