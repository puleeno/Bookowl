# OwlPress Development Plan

## Mục tiêu
Biến OwlPress thành module độc lập hoàn chỉnh (single-instance, root-owned nhưng public access), lấy dữ liệu từ BookCatalog master + slave/attributes qua WarehousePricing, khác biệt rõ ràng với BookPress.

## Trạng thái hiện tại
- [x] Module structure based on BookPress
- [x] Routes: `/owlpress/...` (không có siteId)
- [x] Root quản trị, mọi người đều truy cập được
- [x] Lấy sản phẩm từ BookCatalog ProductMasterRepository
- [x] Theme/shared với BookPress qua `timeless` theme (có hardcoded CheepHub content)

## Vấn đề cần giải quyết
1. **Theme/branding**: Theme `timeless` dùng chung và có nhiều hardcoded "CheepHub". Cần làm cho theme hỗ trợ branding theo module/context hoặc tạo theme riêng cho OwlPress
2. **Context rendering**: OwlPressContextLoader hoạt động nhưng cần đảm bảo load đúng layout/templates
3. **Data integration**: Cần tích hợp đầy đủ với WarehousePricing cho attributes/pricing/variants
4. **Admin UI**: Cần đảm bảo dashboard/admin hoạt động đúng cho single-instance

## Kế hoạch phát triển từng bước

### Phase 1: Theme & Branding
- [ ] Tạo theme riêng cho OwlPress hoặc làm theme động theo config
- [ ] Thêm cấu hình branding (name, logo, description) trong `config/owlpress.php`
- [ ] Cập nhật templates/parts để dùng biến động thay vì hardcoded
- [ ] Hỗ trợ override templates trong module `OwlPress/Views/Templates/`

### Phase 2: Context & Layout System
- [ ] Đảm bảo OwlPressContextLoader load layout đúng cho single-instance
- [ ] Tích hợp Gutenberg site editor cho OwlPress
- [ ] Hỗ trợ lưu layout per-page cho owlpress
- [ ] Kiểm tra renderSubsite vs renderPage flow

### Phase 3: Data Source Integration
- [ ] Kết nối đầy đủ với BookCatalog master products
- [ ] Tích hợp WarehousePricing để xử lý attributes/slaves
- [ ] Cập nhật catalog display để dùng đúng data structure
- [ ] Hỗ trợ product detail page với variants/options

### Phase 4: Admin & Management
- [ ] Hoàn thiện dashboard screens cho root
- [ ] API endpoints cho owlpress admin
- [ ] Theme management, layout editor
- [ ] Nhanh.vn integration (nếu cần)

### Phase 5: Testing & Polish
- [ ] Test public access (guest)
- [ ] Test admin access (root only)
- [ ] Test data loading from BookCatalog
- [ ] Test rendering giống BookPress structure

## Lưu ý
- Giữ tương thích với cách BookPress hoạt động nhưng đơn giản hóa (không có siteId)
- Root sở hữu/quản trị, nhưng storefront public cho mọi người
- Dùng lại code BookPress tối đa, chỉ thay đổi logic data source
- Tránh hardcode, ưu tiên config
