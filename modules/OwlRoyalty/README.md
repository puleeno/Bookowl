# OwlRoyalty Module

Hệ thống tích điểm & đổi quà cho nhóm BookPress.

## Tính năng chính

### 1. Quản trị Royalty (Admin)
- Tạo và quản lý nhiều hệ thống Royalty
- Mỗi Royalty thuộc về 1 user (owner) - full quyền quản lý
- Cấu hình đơn vị tiền tệ (label, symbol, tỷ lệ đổi điểm)
- Thiết lập điểm tối thiểu để đổi quà

### 2. Liên kết BookPress (Linked Sites)
- Mời các BookPress khác tham gia vào hệ thống Royalty
- Quy trình mời → chờ duyệt → active
- Vai trò: owner, partner, affiliate
- Tự động tích điểm chung khi khách mua hàng tại bất kỳ BookPress nào trong hệ thống

### 3. Cấu hình tích điểm sản phẩm (Product Credits)
- **Giá trần (Ceiling Price)**: Dùng giá gốc của chủ shop để tính điểm - đảm bảo công bằng khi có dropship
- 3 chế độ tính:
  - **Theo tỷ lệ (%)**: `điểm = giá_trần * tỷ_lệ * số_lượng`
  - **Điểm cố định**: `điểm = điểm_cố_định * số_lượng`
  - **Kết hợp**: `điểm = (giá_trần * tỷ_lệ + điểm_cố_định) * số_lượng`

### 4. Quà tặng & Đổi quà (Gifts & Redemptions)
- Quà vật lý, số, voucher, trải nghiệm
- Quản lý tồn kho, giới hạn đổi/khách
- Thời gian có sẵn (available_from/to)
- Trạng thái đơn: pending → confirmed → shipped → delivered / cancelled / rejected
- Hoàn trả điểm khi hủy/từ chối đơn

### 5. Khách hàng & Điểm (Customers & Points)
- Theo dõi điểm hiện tại, tổng tích lũy, tổng đã đổi
- Hệ thống cấp độ: Bronze → Silver → Gold → Platinum → Diamond
- Leaderboard top khách hàng
- Điều chỉnh điểm thủ công (admin)

### 6. Lịch sử giao dịch (Transactions)
- Mọi giao dịch: earn, purchase, redeem, expire, adjust
- Thống kê theo khoảng thời gian
- Tìm kiếm, lọc nâng cao

### 7. Giao diện khách hàng (Public Pages)
- `/owlroyalty/{slug}/` - Trang chủ Royalty
- `/owlroyalty/{slug}/dashboard` - Bảng điểm cá nhân
- `/owlroyalty/{slug}/gifts` - Cửa hàng quà tặng
- `/owlroyalty/{slug}/redemptions` - Lịch sử đổi quà
- `/owlroyalty/{slug}/history` - Lịch sử giao dịch điểm

## API Endpoints

### Royalty Management
```
GET    /owlroyalty/api/royalties                    # List royalty
POST   /owlroyalty/api/royalties                    # Create royalty
GET    /owlroyalty/api/royalties/{id}               # Get royalty
PUT    /owlroyalty/api/royalties/{id}               # Update royalty
DELETE /owlroyalty/api/royalties/{id}               # Delete royalty
```

### Linked Sites
```
GET    /owlroyalty/api/linked-sites?royalty_external_id=xxx
POST   /owlroyalty/api/linked-sites
PUT    /owlroyalty/api/linked-sites/{id}
DELETE /owlroyalty/api/linked-sites/{id}
```

### Product Credits
```
GET    /owlroyalty/api/product-credits?royalty_external_id=xxx
POST   /owlroyalty/api/product-credits
PUT    /owlroyalty/api/product-credits/bulk
PUT    /owlroyalty/api/product-credits/{productExternalId}
DELETE /owlroyalty/api/product-credits/{productExternalId}
```

### Gifts
```
GET    /owlroyalty/api/gifts?royalty_external_id=xxx
POST   /owlroyalty/api/gifts
GET    /owlroyalty/api/gifts/{externalId}
PUT    /owlroyalty/api/gifts/{externalId}
DELETE /owlroyalty/api/gifts/{externalId}
```

### Redemptions
```
GET    /owlroyalty/api/redemptions?royalty_external_id=xxx
GET    /owlroyalty/api/redemptions/{id}
POST   /owlroyalty/api/redemptions/{id}/process
```

### Customer-facing
```
GET    /owlroyalty/api/customer/gifts?royalty_external_id=xxx&customer_external_id=xxx
GET    /owlroyalty/api/customer/redemptions?royalty_external_id=xxx&customer_external_id=xxx
POST   /owlroyalty/api/customer/redeem
```

### Points Calculation (Order Integration)
```
POST   /owlroyalty/api/points/calculate
POST   /owlroyalty/api/points/award
```

### Dashboard
```
GET    /owlroyalty/api/dashboard
GET    /owlroyalty/api/dashboard/stats?royalty_external_id=xxx
GET    /owlroyalty/api/dashboard/royalties?royalty_external_id=xxx
GET    /owlroyalty/api/dashboard/available-subsites?royalty_external_id=xxx
GET    /owlroyalty/api/dashboard/available-products?royalty_external_id=xxx&subsite_id=xxx
```

## Database Tables

| Table | Mô tả |
|-------|-------|
| `royalty_sites` | Hệ thống Royalty (đổi tên từ `owlroyalty_royalties`) |
| `owlroyalty_linked_sites` | BookPress liên kết |
| `owlroyalty_gifts` | Quà tặng |
| `owlroyalty_product_credits` | Cấu hình tích điểm sản phẩm |
| `owlroyalty_customer_points` | Điểm khách hàng |
| `owlroyalty_transactions` | Lịch sử giao dịch điểm |
| `owlroyalty_redemptions` | Đơn đổi quà |

## RBAC Permissions

Module đăng ký quyền qua `ModulePermissionManager`:

| Permission | Mô tả |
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

Roles mặc định:
- `owlroyalty.admin` - Full quyền
- `owlroyalty.editor` - View, create, edit, delete
- `owlroyalty.viewer` - Chỉ xem
- `owlroyalty.owner` - Chủ Royalty (tự động gán khi tạo)
- `owlroyalty.partner` - Đối tác (chỉ xem)

## Cài đặt

```bash
cd modules/OwlRoyalty
npm install
npm run build
```

Chạy migration:
```bash
./witals migrate
```

## Cấu hình

Thêm vào `.env` (tùy chọn, fallback về `PW_TABLE_PREFIX`):
```env
# OWLROYALTY_TABLE_PREFIX=pw_  # fallback về PW_TABLE_PREFIX
# OWLROYALTY_ROUTE_PREFIX=/owlroyalty
# OWLROYALTY_DEFAULT_CURRENCY_LABEL=xu
# OWLROYALTY_DEFAULT_CURRENCY_SYMBOL=🪙
# OWLROYALTY_DEFAULT_POINTS_PER_CURRENCY=1000
# OWLROYALTY_MIN_REDEMPTION_POINTS=1000
```

## Tích hợp với Order System

Khi có đơn hàng mới tại BookPress liên kết, gọi API award points:

```php
// Trong OrderController sau khi tạo đơn thành công
$pointsCalculator = app(PointsCalculator::class);
$result = $pointsCalculator->awardPurchasePoints(
    $royalty,
    $order,
    $orderItems,
    $customerExternalId,
    $customerName,
    $customerMobile,
    $customerEmail
);
```

Hoặc gọi HTTP API:
```bash
POST /owlroyalty/api/points/award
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

## Frontend Development

```bash
cd modules/OwlRoyalty
npm run dev    # Development server at http://localhost:3006
npm run build  # Build production assets to public/assets/modules/OwlRoyalty
npm run lint   # ESLint
npm run typecheck  # TypeScript check
```