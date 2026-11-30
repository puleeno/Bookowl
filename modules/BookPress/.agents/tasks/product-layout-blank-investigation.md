# Investigation: Trang chi tiết sản phẩm BookPress bị trắng sau header

**URL lỗi:** `https://bookowl.localhost/bookpress/cheephub/product/59164`
**Chế độ investigation read-only — chưa sửa gì.**

---

## Tóm tắt nguyên nhân gốc rễ

Trang chi tiết sản phẩm BookPress **không có template `product`** và **không có logic load dữ liệu sản phẩm** trong BookPress. Chuỗi render cho `pageType = 'product'` đi như sau:

1. `SubsiteController::handle()` nhận `pageType='product'`, `slug='59164'` → gọi `buildPageData()` → chỉ trả về dữ liệu store/subsite (không có data sản phẩm).
2. `renderSubsite('cheephub', 'product', $data)` gọi `resolveTemplatePath('product', $themeDir)` → **không tìm thấy file template nào cho `product`** (candidates: `bookpress_product/render.php`, `bookpress/product.html`, `bookpress_product.html`, `product.html`, `index.html`).
3. Nếu branch 2 fallback sang `index.html` → render template có header/footer nhưng main content trống (index.html cũng là template rỗng — `single.html` có `main` rỗng, chỉ có header và footer).
4. Không có storage layout cho context `bookpress_cheephub_product` (chưa từng save).
5. Theme `timeless` có `book-detail.html` (trang chi tiết sách) nhưng **chẳng có code nào trong BookPress reference đến nó** — chỉ có `single.html`/`catalog.html` được dùng cho pageType khác, và `single.html` có main content trống (chỉ có 2 group rỗng bên trong).

**Kết quả:** theme render được header (sticky top-0) và footer, nhưng phần `<main>` / content region hoàn toàn trống → "trang trắng sau header". Sản phẩm ID 59164 cũng không được query từ DB (không có method nào trong `ProductCatalogProvider` để fetch sản phẩm theo ID cho subsite).

---

## Evidence

### 1. Route dispatch cho URL product

**File:** `/Users/puleeno/Projects/bookowl.org/modules/BookPress/Controllers/Http/BookPressRouteRegistrar.php` (dòng 28-47)

Ba route đều map về `SubsiteController::handle`, với thứ tự tham số:
```php
$registry->addRoute('GET', '/bookpress/{siteId}/{pageType}/{slug}', [SubsiteController::class, 'handle'], ...PRIORITY_MODULE);
```
→ URL `/bookpress/cheephub/product/59164` dispatch thành `siteId='cheephub'`, `pageType='product'`, `slug='59164'`.

### 2. SubsiteController không load data sản phẩm

**File:** `/Users/puleeno/Projects/bookowl.org/modules/BookPress/Controllers/Http/SubsiteController.php`

Dòng 46-51: chỉ fetch catalog data khi `pageType === 'catalog' || 'home'`:
```php
// Storefront product listing: replace the theme's hardcoded demo
// products / categories / sort with the sub-site's real catalog.
if ($pageType === 'catalog' || $pageType === 'home') {
    $pageData = array_merge($pageData, $this->catalogData($subsite, $pageType, $request));
}
```
Không có branch cho `'product'` → không có dữ liệu sản phẩm được đưa vào `$pageData`. Slug `59164` bị bỏ qua hoàn toàn (chỉ được set trong `buildPageData()` thành key `'slug'` nhưng không dùng để query gì).

`buildPageData()` (dòng 169-195) chỉ trả về store/subsite metadata — không có thông tin sản phẩm.

### 3. ProductCatalogProvider không có method fetch chi tiết

**File:** `/Users/puleeno/Projects/bookowl.org/modules/BookPress/Service/ProductCatalogProvider.php` (dòng 36-83)

Chỉ có 2 method public (ngoài constructor):
- `home(string $subsiteId, string $businessId): array`
- `catalog(string $subsiteId, string $businessId, array $query): array`

Không có `productDetail($id)` hay tương tự.

### 4. Theme không có template cho product

**File:** `/Users/puleeno/Projects/bookowl.org/content/themes/timeless/templates/` (liệt kê):
```
404.html          consignment.html  search.html
archive.html      home.html         single.html
book-detail.html  index.html        template-canvas.php
calculator.html   page-no-title.html tracking.html
catalog.html      page.html         warehouses.html
checkout.html     rental-guide.html
```

Các candidates trong `BookPressContextLoader::resolveTemplatePath()` cho `pageType='product'`:
- `bookpress_product/render.php` — không tồn tại
- `bookpress/product.html` — không tồn tại
- `bookpress_product.html` — không tồn tại
- `product.html` — không tồn tại
- `index.html` — tồn tại (fallback cuối cùng)

**File:** `BookPressContextLoader::resolveTemplatePath()` (dòng ~429-455) sẽ trả về `index.html`.

### 5. Template fallback là `index.html` — render generic query không phù hợp

`index.html` (29KB) có `<main>` với một `wp:query` block (generic post listing per-page), không phải product detail. Khi `BlockRenderer` render `wp:query` trong context data của SubsiteController (không có post loop running), block đó trả về nội dung rỗng hoặc sai kiểu → main region trống → trang trắng sau header + footer.

Kích thước middle-content (giữa `</header>` và `<footer>`) thực đo:
- `index.html`: 1518 chars — chứa `wp:query` generic (không phải product)
- `single.html`: 543 chars — container rỗng
- `book-detail.html`: **10073 chars** — có layout chi tiết sản phẩm đầy đủ

### 6. Theme có `book-detail.html` đầy đủ nhưng không được sử dụng

`book-detail.html` (38KB, 10KB content giữa) tồn tại trong `content/themes/timeless/templates/` và có layout đầy đủ cho trang chi tiết sách, nhưng **không có code nào trong `BookPressContextLoader::resolveTemplatePath()` reference đến nó** cho `pageType='product'`. Method này chỉ kiểm tra:
- `bookpress_product/render.php` → không tồn tại
- `bookpress/product.html` → không tồn tại
- `bookpress_product.html` → không tồn tại
- `product.html` → không tồn tại
- `index.html` → tồn tại (fallback sai)

### 7. Storage context trống

`/Users/puleeno/Projects/bookowl.org/storage/` chỉ có `app`, `books`, `database.sqlite`, `logs`, `archive`, `compiled`, `framework`, `uploads`. Không có thư mục `contexts/` — không layout nào đã được lưu cho context `bookpress_cheephub_product` (hoặc bất kỳ context nào).

`BookPressContextLoader::renderSubsite()` dòng ~96: `$layout = $this->baseLoader->loadLayout($contextType);` → `[]` vì storage path và theme path đều không tồn tại:
- Storage: `storage/contexts/bookpress_cheephub_product/layout.html` — không tồn tại
- Theme: `content/themes/timeless/templates/bookpress_cheephub_product/layout.html` — không tồn tại

### 8. Log không có lỗi mới liên quan

`storage/logs/witals.log` — các lỗi gần nhất (2026-11-22) là `BindingResolutionException: RouteResolverInterface is not instantiable` (đến từ CLI test script, không phải request web), và trước đó là test PHP fatal errors. Không có log nào từ request `/bookpress/cheephub/product/59164` — request render "thành công" (HTTP 200) nhưng trả HTML có content rỗng, nên không có exception nào được ghi.

---

## Phân tích chuỗi render (Context Loader flow)

```
URL /bookpress/cheephub/product/59164
    ↓ Router
SubsiteController::handle(siteId='cheephub', pageType='product', slug='59164')
    ↓ buildPageData() → chỉ có store/subsite data, KHÔNG có product data
    ↓ (branch catalogData chỉ chạy nếu pageType ∈ {'catalog','home'})
    ↓ renderPage() → BookPressContextLoader::renderSubsite('cheephub','product',$data)
        ↓ contextType = 'bookpress_cheephub_product'
        ↓ loadLayout() → [] (storage + theme đều không có)
        ↓ resolveTemplatePath('product', themeDir) → 'index.html' (fallback cuối)
        ↓ renderTemplate('index.html') → block markup của index.html
        ↓ wrapWithCanvas() → include template-canvas.php → body có $content = block HTML
    ↓ output: canvas + block HTML, main region trống → trang trắng sau header
```

---

## Kết luận

Trang chi tiết sản phẩm `product/59164` hiện **chưa bao giờ được implement đầy đủ** trong BookPress. Cụ thể:

1. **Không có template cho `pageType='product'`** — `resolveTemplatePath()` fallback về `index.html`, template render generic `wp:query` block không có data → main trống.
2. **Theme có `book-detail.html` (10KB product layout đầy đủ) nhưng không được map** vào resolve chain cho `product` pageType.
3. **`SubsiteController` không có branch xử lý `pageType='product'`** — không query sản phẩm từ `bow_products` theo ID `59164` (slug bị bỏ qua).
4. **`ProductCatalogProvider` không có method fetch chi tiết sản phẩm** theo ID — chỉ có `home()` và `catalog()`.

---

## Đề xuất fix

### Cần làm (nếu muốn trang product hoạt động)

**File:** `/Users/puleeno/Projects/bookowl.org/modules/BookPress/Controllers/Http/SubsiteController.php`
- Thêm branch: `if ($pageType === 'product')` → gọi một method mới (ví dụ `productData($subsite, $slug)`) để fetch sản phẩm ID `$slug` từ `ProductRepositoryInterface` (có sẵn trong `modules/BookPress/Storage/BookPress/ProductRepository.php`), scope theo `business_id` + `subsite_id`. Đưa kết quả vào `$pageData` (title, price, images, description, stock, variants, related products...).

**File:** `/Users/puleeno/Projects/bookowl.org/modules/BookPress/Service/ProductCatalogProvider.php`
- Thêm method `productDetail(string $subsiteId, string $businessId, int $productId): array` — query 1 sản phẩm active theo ID, scope subsite, trả về mảng dữ liệu render (kèm fallback khi không tìm thấy → 404).

**File:** `/Users/puleeno/Projects/bookowl.org/modules/BookPress/ContextLoader/BookPressContextLoader.php`
- Thêm `'bookpress/' . $pageType . '/render.php'` hoặc các candidate phù hợp cho `product` — hoặc tốt hơn: trong `resolveTemplatePath()`, thêm candidate `'bookpress_' . $pageType . '.html'` khi đã tạo `product.html` trong theme, và/hoặc map `product` → `book-detail.html` cho tới khi có template riêng:
  ```php
  $pageTypeMap = ['product' => 'book-detail'];
  $mapped = $pageTypeMap[$pageType] ?? $pageType;
  ```

**File:** `/Users/puleeno/Projects/bookowl.org/modules/BookPress/ContextLoader/BookPressContextLoader.php` → `resolveTemplatePath()`
- Tùy chọn 1 (nhanh, ít rủi ro): thêm `pageTypeMap` ánh xạ `'product' => 'book-detail'` trước vòng lặp candidates:
  ```php
  $pageTypeMap = ['product' => 'book-detail'];
  $mapped = $pageTypeMap[$pageType] ?? $pageType;
  $candidates = [
      'bookpress_' . $mapped . '/render.php',
      'bookpress/' . $mapped . '.html',
      'bookpress_' . $mapped . '.html',
      $mapped . '.html',
      'index.html',
  ];
  ```
  → `book-detail.html` sẽ được tìm thấy và render layout có sẵn.

- Tùy chọn 2 (chuẩn, dài hơn): tạo `templates/product.html` mới trong theme, nối thẳng vào candidates.

**File:** `/Users/puleeno/Projects/bookowl.org/content/themes/timeless/templates/book-detail.html`
- File có sẵn 38KB với 10KB content đã có layout chi tiết — **sẵn sàng dùng**. Cần kiểm tra xem placeholder nào đang có để đảm bảo `substitutePlaceholders()` fill đúng (title, price, images...).

### Kiểm tra song song

- Đọc toàn bộ `book-detail.html` để biết các placeholder `{{ VAR }}` cần thêm vào `$pageData` trong `SubsiteController`.
- Xác nhận `ProductRepositoryInterface` (modules/BookPress/Contracts/ProductRepositoryInterface.php) có method `findById`/`find` scope theo subsite chưa — hiện chỉ thấy `search()`. Nếu chưa có, phải thêm method fetch theo ID hoặc dùng `search()` với filter `id = $slug`.

### Không cần làm

- Không cần sửa `BookPressRouteRegistrar` — route đã match đúng.
- Không cần sửa `template-canvas.php` — canvas hoạt động, chỉ là `$content` rỗng.
- Không cần đụng vào `framework/presto/Context/Loader.php` — base loader ổn, vấn đề nằm ở tầng BookPress chưa cung cấp template + data.
