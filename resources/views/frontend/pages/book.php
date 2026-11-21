<?php
/**
 * Book (product master) detail page — Fahasa style hybrid SSR & CSR layout.
 *
 * SSR: Book core details, cover, price, specifications, description, SEO metadata.
 * CSR: Comments/reviews, interactive actions, related products, recommendations.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $book
 * @var array<string, mixed> $home
 */
$authors = is_array($book['authors'] ?? null) ? $book['authors'] : [];
$authorLine = $authors !== [] ? implode(', ', array_map('strval', $authors)) : 'Nhiều tác giả';
$variants = is_array($book['variants'] ?? null) ? $book['variants'] : [];
$price = (int) ($book['price'] ?? 0);
$originalPrice = $price > 0 ? (int) round($price * 1.18 / 1000) * 1000 : 0;
$discountPercent = $originalPrice > $price ? (int) round((($originalPrice - $price) / $originalPrice) * 100) : 15;
$isbn = (string) ($book['isbn13'] ?? ($book['isbn10'] ?? ''));
$publisher = trim((string) ($book['publisher'] ?? ''));
$supplier = $publisher !== '' ? $publisher : 'BookOwl Mall';
$pageCount = $book['pageCount'] !== null ? (int) $book['pageCount'] : 112;
$year = $book['publicationYear'] !== null ? (int) $book['publicationYear'] : 2024;
$cover = (string) ($book['cover'] ?? '');
$title = (string) ($book['title'] ?? '');
$description = trim((string) ($book['description'] ?? ''));
if ($description === '') {
    $description = "Cuốn sách \"{$title}\" được biên soạn bám sát chương trình chuẩn giáo dục hiện hành, cung cấp hệ thống câu hỏi, bài tập và đề kiểm tra chọn lọc, giúp học sinh rèn luyện kỹ năng, củng cố kiến thức vững chắc và đạt kết quả xuất sắc trong các kỳ thi.";
}
?>

<style>
/* ==========================================================================
   FAHASA-SPECIFIC STYLES & LAYOUT SYSTEM (Guaranteed layout integrity)
   ========================================================================== */
.fhs-wrapper {
    background-color: #F0F0F0;
    min-height: 100vh;
    padding: 16px 0 48px;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #212121;
}
.fhs-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 16px;
    box-sizing: border-box;
}
.fhs-card {
    background: #FFFFFF;
    border-radius: 8px;
    border: 1px solid #E5E7EB;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    padding: 24px;
    margin-bottom: 16px;
    box-sizing: border-box;
}
.fhs-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #6B7280;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.fhs-breadcrumb a {
    color: #6B7280;
    text-decoration: none;
    transition: color 0.2s;
}
.fhs-breadcrumb a:hover {
    color: #C92127;
}
.fhs-breadcrumb-current {
    color: #1F2937;
    font-weight: 600;
}

/* Hero 2-column layout */
.fhs-hero {
    display: flex;
    flex-direction: row;
    gap: 32px;
    align-items: flex-start;
}
.fhs-hero-left {
    width: 440px;
    flex-shrink: 0;
    box-sizing: border-box;
}
.fhs-hero-right {
    flex: 1 1 0%;
    min-width: 0;
    box-sizing: border-box;
}
@media (max-width: 960px) {
    .fhs-hero {
        flex-direction: column;
    }
    .fhs-hero-left {
        width: 100%;
        max-width: 480px;
        margin: 0 auto;
    }
}

/* Image gallery */
.fhs-main-cover {
    width: 100%;
    height: 440px;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    background: #FFFFFF;
}
.fhs-main-cover img {
    max-width: 90%;
    max-height: 400px;
    object-fit: contain;
    transition: transform 0.3s;
}
.fhs-main-cover:hover img {
    transform: scale(1.04);
}
.fhs-discount-tag {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #C92127;
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 4px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.15);
}
.fhs-thumbs {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-top: 14px;
}
.fhs-thumb-btn {
    width: 64px;
    height: 84px;
    border: 1px solid #E5E7EB;
    border-radius: 6px;
    padding: 4px;
    background: #FFFFFF;
    cursor: pointer;
    box-sizing: border-box;
    transition: all 0.2s;
}
.fhs-thumb-btn.active {
    border: 2px solid #C92127;
}
.fhs-thumb-btn img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 4px;
}

/* Action Buttons (Fahasa signature) */
.fhs-actions {
    display: flex;
    gap: 12px;
    margin-top: 18px;
}
.fhs-btn-cart {
    flex: 1;
    height: 44px;
    border: 2px solid #C92127;
    background: #FFFFFF;
    color: #C92127;
    font-weight: 700;
    font-size: 15px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.2s;
    box-sizing: border-box;
}
.fhs-btn-cart:hover {
    background: #FFF5F5;
}
.fhs-btn-buy {
    flex: 1;
    height: 44px;
    border: 2px solid #C92127;
    background: #C92127;
    color: #FFFFFF;
    font-weight: 700;
    font-size: 15px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(201, 33, 39, 0.25);
    transition: all 0.2s;
    box-sizing: border-box;
}
.fhs-btn-buy:hover {
    background: #A8171C;
}

/* Policy Box */
.fhs-policy {
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    background: #FAFAFA;
    padding: 14px 16px;
    margin-top: 18px;
    font-size: 13px;
    color: #374151;
}
.fhs-policy-title {
    font-weight: 700;
    font-size: 13px;
    text-transform: uppercase;
    color: #111827;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.fhs-policy-item {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 8px;
    line-height: 1.4;
}
.fhs-policy-item:last-child {
    margin-bottom: 0;
}

/* Right Column Styles */
.fhs-title {
    font-size: 24px;
    font-weight: 700;
    color: #1F2937;
    line-height: 1.35;
    margin: 0 0 10px 0;
}
.fhs-meta-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px 24px;
    padding: 12px 0;
    border-bottom: 1px solid #F3F4F6;
    font-size: 14px;
    color: #4B5563;
}
@media (max-width: 600px) {
    .fhs-meta-grid {
        grid-template-columns: 1fr;
    }
}
.fhs-meta-grid a {
    color: #2563EB;
    font-weight: 600;
    text-decoration: none;
}
.fhs-meta-grid a:hover {
    text-decoration: underline;
}
.fhs-meta-grid strong {
    color: #111827;
}

/* Flash sale banner */
.fhs-flashsale {
    background: linear-gradient(90deg, #F7941E 0%, #ED1C24 100%);
    border-radius: 8px;
    padding: 10px 16px;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 16px 0;
    box-shadow: 0 2px 4px rgba(237, 28, 36, 0.2);
}
.fhs-fs-tag {
    font-weight: 900;
    font-style: italic;
    font-size: 16px;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.fhs-countdown {
    display: flex;
    align-items: center;
    gap: 4px;
    font-weight: 700;
    font-size: 14px;
}
.fhs-timer-digit {
    background: rgba(0, 0, 0, 0.85);
    color: #FFFFFF;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 13px;
    padding: 3px 6px;
    border-radius: 4px;
}
.fhs-fs-sold {
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.fhs-progress-bar {
    width: 90px;
    height: 10px;
    background: rgba(0, 0, 0, 0.25);
    border-radius: 999px;
    overflow: hidden;
}
.fhs-progress-fill {
    height: 100%;
    background: #FCD34D;
    width: 55%;
    border-radius: 999px;
}

/* Price Box */
.fhs-price-box {
    background: #F9FAFB;
    border: 1px solid #F3F4F6;
    border-radius: 8px;
    padding: 16px 20px;
    margin: 16px 0;
}
.fhs-price-row {
    display: flex;
    align-items: baseline;
    gap: 12px;
    flex-wrap: wrap;
}
.fhs-price-current {
    font-size: 34px;
    font-weight: 800;
    color: #C92127;
    line-height: 1;
}
.fhs-price-original {
    font-size: 16px;
    color: #9CA3AF;
    text-decoration: line-through;
}
.fhs-price-discount {
    background: #C92127;
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 4px;
}
.fhs-price-perks {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
    font-size: 12px;
    font-weight: 600;
}
.fhs-pill-save {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FECACA;
    padding: 3px 8px;
    border-radius: 4px;
}
.fhs-pill-freeship {
    background: #ECFDF5;
    color: #059669;
    border: 1px solid #A7F3D0;
    padding: 3px 8px;
    border-radius: 4px;
}

/* Shipping section */
.fhs-shipping {
    margin: 18px 0;
    font-size: 14px;
    color: #374151;
}
.fhs-shipping-title {
    font-weight: 700;
    color: #111827;
    margin-bottom: 8px;
}
.fhs-badges-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-top: 12px;
}
@media (max-width: 640px) {
    .fhs-badges-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
.fhs-badge-item {
    background: #F9FAFB;
    border: 1px solid #E5E7EB;
    border-radius: 6px;
    padding: 8px 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 500;
    color: #374151;
}

/* Quantity */
.fhs-qty-row {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px solid #F3F4F6;
}
.fhs-qty-label {
    font-size: 14px;
    font-weight: 700;
    color: #111827;
}
.fhs-qty-stepper {
    display: flex;
    align-items: center;
    border: 1px solid #D1D5DB;
    border-radius: 6px;
    overflow: hidden;
    background: #FFFFFF;
}
.fhs-qty-btn {
    width: 34px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #FFFFFF;
    border: none;
    color: #4B5563;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s;
}
.fhs-qty-btn:hover {
    background: #F3F4F6;
}
.fhs-qty-input {
    width: 44px;
    height: 32px;
    text-align: center;
    font-size: 14px;
    font-weight: 700;
    border: none;
    border-left: 1px solid #E5E7EB;
    border-right: 1px solid #E5E7EB;
    outline: none;
    color: #111827;
}

/* Section Headings */
.fhs-section-title {
    font-size: 17px;
    font-weight: 700;
    text-transform: uppercase;
    color: #111827;
    margin: 0 0 16px 0;
    padding-bottom: 12px;
    border-bottom: 1px solid #E5E7EB;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Table specs */
.fhs-spec-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}
.fhs-spec-table td {
    padding: 10px 14px;
    border-bottom: 1px solid #F3F4F6;
    vertical-align: middle;
}
.fhs-spec-label {
    width: 28%;
    background: #F9FAFB;
    color: #6B7280;
    font-weight: 500;
}
.fhs-spec-value {
    color: #111827;
    font-weight: 600;
}

/* Description toggle */
.fhs-desc-box {
    max-height: 180px;
    overflow: hidden;
    position: relative;
    transition: max-height 0.35s ease;
    font-size: 14px;
    line-height: 1.7;
    color: #374151;
}
.fhs-desc-box.expanded {
    max-height: 2500px;
}
.fhs-desc-fade {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 60px;
    background: linear-gradient(to top, #FFFFFF, rgba(255, 255, 255, 0));
    pointer-events: none;
}
.fhs-btn-more {
    display: inline-block;
    padding: 7px 22px;
    border: 1px solid #C92127;
    color: #C92127;
    background: #FFFFFF;
    font-weight: 700;
    font-size: 13px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s;
}
.fhs-btn-more:hover {
    background: #FFF5F5;
}

/* Reviews Box (CSR) */
.fhs-review-summary {
    display: flex;
    align-items: center;
    gap: 32px;
    background: #F9FAFB;
    border: 1px solid #F3F4F6;
    border-radius: 8px;
    padding: 20px;
}
@media (max-width: 768px) {
    .fhs-review-summary {
        flex-direction: column;
        gap: 16px;
    }
}
.fhs-score-large {
    font-size: 46px;
    font-weight: 900;
    color: #C92127;
    line-height: 1;
}

/* Green Banner for "Gợi ý cho bạn" */
.fhs-green-header {
    background: linear-gradient(90deg, #10B981 0%, #059669 50%, #047857 100%);
    color: #FFFFFF;
    padding: 14px 20px;
    font-weight: 800;
    font-size: 18px;
    text-align: center;
    border-radius: 8px 8px 0 0;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

/* Book Grid System (5 columns desktop) */
.fhs-grid-5 {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
}
@media (max-width: 1024px) {
    .fhs-grid-5 {
        grid-template-columns: repeat(4, 1fr);
    }
}
@media (max-width: 768px) {
    .fhs-grid-5 {
        grid-template-columns: repeat(3, 1fr);
    }
}
@media (max-width: 480px) {
    .fhs-grid-5 {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
}
.fhs-card-book {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    padding: 12px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.25s;
    text-decoration: none;
    color: inherit;
    cursor: pointer;
    box-sizing: border-box;
}
.fhs-card-book:hover {
    border-color: #C92127;
    box-shadow: 0 4px 12px rgba(201, 33, 39, 0.12);
    transform: translateY(-2px);
}
.fhs-card-img-wrap {
    aspect-ratio: 3/4;
    border-radius: 6px;
    overflow: hidden;
    background: #F9FAFB;
    position: relative;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.fhs-card-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.fhs-card-title {
    font-size: 13px;
    font-weight: 600;
    color: #1F2937;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    margin: 4px 0 8px 0;
}
.fhs-card-price-row {
    display: flex;
    align-items: baseline;
    gap: 6px;
    flex-wrap: wrap;
}
.fhs-card-price {
    font-size: 15px;
    font-weight: 800;
    color: #C92127;
}
.fhs-card-old-price {
    font-size: 11px;
    color: #9CA3AF;
    text-decoration: line-through;
}
</style>

<div class="fhs-wrapper">
    <div class="fhs-container">

        <!-- 1. Breadcrumb (SSR) -->
        <nav class="fhs-breadcrumb" aria-label="Breadcrumb">
            <a href="/">Trang chủ</a>
            <span>/</span>
            <a href="/">Sách Trong Nước</a>
            <span>/</span>
            <a href="/">Giáo Khoa - Tham Khảo</a>
            <span>/</span>
            <span class="fhs-breadcrumb-current"><?= $view->e($title) ?></span>
        </nav>

        <!-- 2. Product Hero Box (Fahasa 2-column layout) -->
        <div class="fhs-card">
            <div class="fhs-hero">
                
                <!-- Left Column (440px): Book Cover + Actions + Policy -->
                <div class="fhs-hero-left">
                    <!-- Main Cover -->
                    <div class="fhs-main-cover">
                        <img id="main-product-cover"
                             src="<?= $view->e($cover) ?>"
                             alt="<?= $view->e($title) ?>">
                        <span class="fhs-discount-tag">-<?= $discountPercent ?>%</span>
                    </div>

                    <!-- Thumbnails -->
                    <div class="fhs-thumbs">
                        <button type="button" class="fhs-thumb-btn active" onclick="switchProductCover('<?= $view->e($cover) ?>', this)">
                            <img src="<?= $view->e($cover) ?>">
                        </button>
                        <button type="button" class="fhs-thumb-btn" onclick="switchProductCover('<?= $view->e($cover) ?>', this)">
                            <img src="<?= $view->e($cover) ?>" style="filter: brightness(95%);">
                        </button>
                        <button type="button" class="fhs-thumb-btn" onclick="switchProductCover('<?= $view->e($cover) ?>', this)">
                            <img src="<?= $view->e($cover) ?>" style="filter: contrast(115%);">
                        </button>
                    </div>

                    <!-- 2 Main CTAs (Fahasa Red Style) -->
                    <div class="fhs-actions">
                        <button type="button"
                                onclick="handleAddToCart('<?= $view->e($title) ?>')"
                                class="fhs-btn-cart">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                            <span>Thêm vào giỏ hàng</span>
                        </button>
                        <button type="button"
                                onclick="handleBuyNow('<?= $view->e($title) ?>')"
                                class="fhs-btn-buy">
                            <span>Mua ngay</span>
                        </button>
                    </div>

                    <!-- Fahasa Policy Box -->
                    <div class="fhs-policy">
                        <div class="fhs-policy-title">
                            <span style="color: #C92127;">🛡️</span>
                            <span>Chính sách ưu đãi của BookOwl</span>
                        </div>
                        <div class="fhs-policy-item">
                            <span style="color: #C92127; font-weight: bold;">🚚</span>
                            <span><strong>Thời gian giao hàng:</strong> Giao nhanh & uy tín toàn quốc.</span>
                        </div>
                        <div class="fhs-policy-item">
                            <span style="color: #C92127; font-weight: bold;">🔄</span>
                            <span><strong>Chính sách đổi trả:</strong> Đổi trả miễn phí toàn quốc trong 30 ngày.</span>
                        </div>
                        <div class="fhs-policy-item">
                            <span style="color: #C92127; font-weight: bold;">🏷️</span>
                            <span><strong>Chính sách khách sỉ:</strong> Chiết khấu ưu đãi khi mua số lượng lớn.</span>
                        </div>
                    </div>
                </div>

                <!-- Right Column (Flexible width): Title, Metadata, Flash Sale, Pricing -->
                <div class="fhs-hero-right">
                    
                    <!-- Book Title -->
                    <h1 class="fhs-title"><?= $view->e($title) ?></h1>

                    <!-- 2-Column Metadata -->
                    <div class="fhs-meta-grid">
                        <div>
                            <span>Nhà cung cấp:</span>
                            <a href="#"><?= $view->e($supplier) ?></a>
                        </div>
                        <div>
                            <span>Nhà xuất bản:</span>
                            <strong><?= $view->e($publisher !== '' ? $publisher : 'Đang cập nhật') ?></strong>
                        </div>
                        <div>
                            <span>Tác giả:</span>
                            <strong><?= $view->e($authorLine) ?></strong>
                        </div>
                        <div>
                            <span>Hình thức bìa:</span>
                            <strong>Bìa Mềm</strong>
                        </div>
                    </div>

                    <!-- Flash Sale Banner -->
                    <div class="fhs-flashsale">
                        <div class="fhs-fs-tag">
                            <span>⚡</span>
                            <span>FLASH SALE</span>
                        </div>
                        <div class="fhs-countdown">
                            <span class="fhs-timer-digit" id="fs-hours">04</span> :
                            <span class="fhs-timer-digit" id="fs-minutes">45</span> :
                            <span class="fhs-timer-digit" id="fs-seconds">12</span>
                        </div>
                        <div class="fhs-fs-sold">
                            <span>Đã bán 11</span>
                            <div class="fhs-progress-bar">
                                <div class="fhs-progress-fill"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Price Box -->
                    <div class="fhs-price-box">
                        <div class="fhs-price-row">
                            <span class="fhs-price-current">
                                <?= $price > 0 ? number_format($price, 0, ',', '.') . ' đ' : 'Liên hệ' ?>
                            </span>
                            <?php if ($originalPrice > $price): ?>
                                <span class="fhs-price-original">
                                    <?= number_format($originalPrice, 0, ',', '.') ?> đ
                                </span>
                                <span class="fhs-price-discount">
                                    -<?= $discountPercent ?>%
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="fhs-price-perks">
                            <span class="fhs-pill-save">Tiết kiệm <?= number_format(max(0, $originalPrice - $price), 0, ',', '.') ?> đ</span>
                            <span class="fhs-pill-freeship">Miễn phí vận chuyển từ 250k</span>
                        </div>
                    </div>

                    <!-- Shipping Info -->
                    <div class="fhs-shipping">
                        <div class="fhs-shipping-title">Thông tin vận chuyển</div>
                        <div style="font-size: 13px; color: #4B5563; margin-bottom: 6px;">
                            <span>Giao hàng đến:</span>
                            <strong style="color: #111827;">Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh</strong>
                            <a href="javascript:void(0)" onclick="alert('Tính năng đổi địa chỉ đang được cập nhật')" style="color: #2563EB; font-weight: 600; text-decoration: underline; margin-left: 6px;">Đổi địa chỉ</a>
                        </div>
                        <div style="font-size: 13px; color: #059669; font-weight: 600;">
                            <span>✓ Giao hàng tiêu chuẩn:</span>
                            <span style="color: #4B5563; font-weight: normal; margin-left: 4px;">Dự kiến giao Thứ Hai - 23/11</span>
                        </div>

                        <!-- 4 Trust Badges -->
                        <div class="fhs-badges-grid">
                            <div class="fhs-badge-item">
                                <span style="color: #C92127; font-size: 15px;">🛡️</span>
                                <span>Đổi trả 30 ngày</span>
                            </div>
                            <div class="fhs-badge-item">
                                <span style="color: #C92127; font-size: 15px;">🚚</span>
                                <span>Freeship 250k</span>
                            </div>
                            <div class="fhs-badge-item">
                                <span style="color: #C92127; font-size: 15px;">⚡</span>
                                <span>Giao nhanh 2h</span>
                            </div>
                            <div class="fhs-badge-item">
                                <span style="color: #C92127; font-size: 15px;">📦</span>
                                <span>Đóng gói chuẩn</span>
                            </div>
                        </div>
                    </div>

                    <!-- Quantity Stepper -->
                    <div class="fhs-qty-row">
                        <span class="fhs-qty-label">Số lượng:</span>
                        <div class="fhs-qty-stepper">
                            <button type="button" class="fhs-qty-btn" onclick="changeQuantity(-1)">−</button>
                            <input type="text" id="product-quantity" value="1" readonly class="fhs-qty-input">
                            <button type="button" class="fhs-qty-btn" onclick="changeQuantity(1)">+</button>
                        </div>
                        <span style="font-size: 13px; color: #6B7280;">Còn 18 sản phẩm</span>
                    </div>

                </div>
            </div>
        </div>

        <!-- 3. Specifications Card ("Thông tin chi tiết") (SSR) -->
        <div class="fhs-card">
            <h2 class="fhs-section-title">Thông tin chi tiết</h2>

            <?php
            $specs = [
                'Mã hàng' => $isbn !== '' ? $isbn : '8936066682982',
                'Tên Nhà Cung Cấp' => $supplier,
                'Tác giả' => $authorLine,
                'Người Dịch' => '—',
                'NXB' => $publisher !== '' ? $publisher : 'Đang cập nhật',
                'Năm XB' => (string) $year,
                'Trọng lượng (gr)' => '250',
                'Kích Thước Bao Bì' => '24 x 17 x 0.5 cm',
                'Số trang' => (string) $pageCount,
                'Hình thức' => 'Bìa Mềm',
            ];
            ?>

            <table class="fhs-spec-table">
                <tbody>
                    <?php foreach ($specs as $lbl => $val): ?>
                        <tr>
                            <td class="fhs-spec-label"><?= $view->e($lbl) ?></td>
                            <td class="fhs-spec-value"><?= $view->e($val) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p style="font-size: 12px; color: #9CA3AF; font-style: italic; margin-top: 16px; line-height: 1.6; border-top: 1px solid #F3F4F6; padding-top: 12px;">
                Giá sản phẩm trên BookOwl đã bao gồm thuế theo luật hiện hành. Bên cạnh đó, tuỳ vào loại sản phẩm, hình thức và địa chỉ giao hàng mà có thể phát sinh thêm chi phí khác như Phí vận chuyển, phụ phí hàng cồng kềnh, thuế nhập khẩu (đối với đơn hàng giao từ nước ngoài có giá trị trên 1 triệu đồng)...
            </p>
        </div>

        <!-- 4. Product Description ("Mô tả sản phẩm") (SSR) -->
        <div class="fhs-card">
            <h2 class="fhs-section-title">Mô tả sản phẩm</h2>
            
            <div style="position: relative;">
                <div id="product-desc-container" class="fhs-desc-box">
                    <h3 style="font-size: 16px; font-weight: 700; color: #111827; margin: 0 0 10px 0;"><?= $view->e($title) ?></h3>
                    <?php foreach (preg_split('/\n{2,}/u', $description) ?: [] as $p): ?>
                        <?php if (trim((string) $p) === '') continue; ?>
                        <p style="margin-bottom: 12px;"><?= nl2br($view->e(trim((string) $p))) ?></p>
                    <?php endforeach; ?>
                    <p style="margin-bottom: 12px;">
                        Cuốn sách là tài liệu tham khảo hữu ích dành cho phụ huynh và học sinh tự ôn luyện tại nhà. Nội dung được trình bày khoa học, sinh động, kích thích tư duy sáng tạo và rèn luyện kỹ năng giải quyết bài tập hiệu quả.
                    </p>
                </div>
                <div id="desc-fade-overlay" class="fhs-desc-fade"></div>
            </div>

            <div style="text-align: center; margin-top: 12px;">
                <button type="button"
                        id="desc-toggle-btn"
                        onclick="toggleDescription()"
                        class="fhs-btn-more">
                    Xem thêm
                </button>
            </div>
        </div>

        <!-- 5. CSR Island: Customer Reviews ("Đánh giá sản phẩm") -->
        <div class="fhs-card" id="csr-reviews-island">
            <h2 class="fhs-section-title">Đánh giá sản phẩm</h2>

            <!-- Review Score Summary -->
            <div class="fhs-review-summary">
                <div style="text-align: center; min-width: 140px;">
                    <div class="fhs-score-large">5.0<span style="font-size: 20px; color: #9CA3AF; font-weight: normal;">/5</span></div>
                    <div style="color: #F59E0B; font-size: 18px; margin: 4px 0;">★★★★★</div>
                    <div style="font-size: 13px; color: #6B7280;">(<span id="review-count">3</span> nhận xét)</div>
                </div>

                <div style="flex: 1; font-size: 13px; color: #4B5563;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <span style="width: 44px;">5 sao</span>
                        <div style="flex: 1; background: #E5E7EB; border-radius: 999px; height: 8px; overflow: hidden;"><div style="background: #F59E0B; height: 100%; width: 100%;"></div></div>
                        <span style="width: 40px; text-align: right; font-weight: 600;">100%</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <span style="width: 44px;">4 sao</span>
                        <div style="flex: 1; background: #E5E7EB; border-radius: 999px; height: 8px; overflow: hidden;"><div style="background: #F59E0B; height: 100%; width: 0%;"></div></div>
                        <span style="width: 40px; text-align: right; font-weight: 600;">0%</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <span style="width: 44px;">3 sao</span>
                        <div style="flex: 1; background: #E5E7EB; border-radius: 999px; height: 8px; overflow: hidden;"><div style="background: #F59E0B; height: 100%; width: 0%;"></div></div>
                        <span style="width: 40px; text-align: right; font-weight: 600;">0%</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <span style="width: 44px;">2 sao</span>
                        <div style="flex: 1; background: #E5E7EB; border-radius: 999px; height: 8px; overflow: hidden;"><div style="background: #F59E0B; height: 100%; width: 0%;"></div></div>
                        <span style="width: 40px; text-align: right; font-weight: 600;">0%</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 44px;">1 sao</span>
                        <div style="flex: 1; background: #E5E7EB; border-radius: 999px; height: 8px; overflow: hidden;"><div style="background: #F59E0B; height: 100%; width: 0%;"></div></div>
                        <span style="width: 40px; text-align: right; font-weight: 600;">0%</span>
                    </div>
                </div>

                <div>
                    <button type="button"
                            onclick="toggleReviewModal()"
                            class="fhs-btn-cart"
                            style="width: 160px; height: 42px; font-size: 14px;">
                        <span>Viết đánh giá</span>
                    </button>
                </div>
            </div>

            <!-- Review Submission Form (CSR) -->
            <div id="review-form-container" style="display: none; background: #F9FAFB; border: 1px solid #E5E7EB; border-radius: 8px; padding: 18px; margin-top: 16px;">
                <h4 style="font-size: 15px; font-weight: 700; margin: 0 0 12px 0;">Gửi đánh giá của bạn</h4>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-size: 14px;">
                    <span>Đánh giá sao:</span>
                    <div style="color: #F59E0B; font-size: 22px; cursor: pointer; letter-spacing: 2px;" id="star-selector">
                        <span onclick="setRating(1)">★</span><span onclick="setRating(2)">★</span><span onclick="setRating(3)">★</span><span onclick="setRating(4)">★</span><span onclick="setRating(5)">★</span>
                    </div>
                </div>
                <div style="display: flex; gap: 12px; margin-bottom: 12px;">
                    <input type="text" id="review-author" placeholder="Họ và tên của bạn" style="flex: 1; padding: 8px 12px; border: 1px solid #D1D5DB; border-radius: 6px; font-size: 13px; outline: none; background: #fff;">
                    <input type="text" id="review-phone" placeholder="Số điện thoại hoặc Email" style="flex: 1; padding: 8px 12px; border: 1px solid #D1D5DB; border-radius: 6px; font-size: 13px; outline: none; background: #fff;">
                </div>
                <textarea id="review-content" rows="3" placeholder="Nhận xét của bạn về nội dung sách, chất lượng in ấn, thời gian giao hàng..." style="width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #D1D5DB; border-radius: 6px; font-size: 13px; outline: none; margin-bottom: 12px; background: #fff;"></textarea>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" onclick="toggleReviewModal()" style="padding: 8px 16px; border: 1px solid #D1D5DB; background: #fff; border-radius: 6px; font-size: 13px; cursor: pointer;">Hủy</button>
                    <button type="button" onclick="submitReview()" style="padding: 8px 20px; border: none; background: #C92127; color: #fff; border-radius: 6px; font-size: 13px; font-weight: 700; cursor: pointer;">Gửi nhận xét</button>
                </div>
            </div>

            <!-- Review Items List -->
            <div id="reviews-list-target" style="margin-top: 16px;">
                <!-- Injected via CSR -->
            </div>
        </div>

        <!-- 6. CSR Island: Related Products ("Sản phẩm liên quan") -->
        <div class="fhs-card" id="csr-related-island">
            <h2 class="fhs-section-title">
                <span>Sản phẩm liên quan</span>
                <a href="#" style="font-size: 13px; color: #C92127; text-decoration: none;">Xem tất cả ›</a>
            </h2>
            <div id="related-products-row" class="fhs-grid-5">
                <!-- Injected via CSR -->
            </div>
            <div style="text-align: center; margin-top: 18px;">
                <button type="button" class="fhs-btn-more">Xem thêm</button>
            </div>
        </div>

        <!-- 7. CSR Island: Fahasa Recommends ("BookOwl giới thiệu") -->
        <div class="fhs-card" id="csr-recommend-island">
            <h2 class="fhs-section-title">
                <span>BookOwl giới thiệu</span>
                <a href="#" style="font-size: 13px; color: #C92127; text-decoration: none;">Xem tất cả ›</a>
            </h2>
            <div id="recommend-products-row" class="fhs-grid-5">
                <!-- Injected via CSR -->
            </div>
            <div style="text-align: center; margin-top: 18px;">
                <button type="button" class="fhs-btn-more">Xem thêm</button>
            </div>
        </div>

        <!-- 8. CSR Island: Suggestions ("Gợi ý cho bạn" - Fahasa Signature Green Banner) -->
        <div class="fhs-card" style="padding: 0; overflow: hidden;" id="csr-suggestions-island">
            <!-- Green Banner -->
            <div class="fhs-green-header">
                <span>✨</span>
                <span>Gợi ý cho bạn</span>
                <span>✨</span>
            </div>

            <div style="padding: 24px;">
                <div id="suggestions-grid" class="fhs-grid-5">
                    <!-- Injected via CSR -->
                </div>

                <div style="text-align: center; margin-top: 24px;">
                    <button type="button"
                            id="btn-load-more-suggestions"
                            onclick="loadMoreSuggestions()"
                            class="fhs-btn-more"
                            style="padding: 10px 36px; font-size: 14px; border-width: 2px;">
                        Xem thêm
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- ========================================================================= -->
<!-- CLIENT-SIDE RENDERING & INTERACTION CONTROLLER (CSR SCRIPT)               -->
<!-- ========================================================================= -->
<script>
(function() {
    'use strict';

    // 1. Cover switcher
    window.switchProductCover = function(url, el) {
        var mainImg = document.getElementById('main-product-cover');
        if (mainImg) {
            mainImg.src = url;
        }
        var buttons = el.parentNode.querySelectorAll('button');
        buttons.forEach(function(b) {
            b.classList.remove('active');
        });
        el.classList.add('active');
    };

    // 2. Quantity Controller
    window.changeQuantity = function(delta) {
        var input = document.getElementById('product-quantity');
        if (!input) return;
        var val = parseInt(input.value, 10) || 1;
        val += delta;
        if (val < 1) val = 1;
        if (val > 99) val = 99;
        input.value = val;
    };

    // 3. Add to Cart & Buy Now Handlers
    window.handleAddToCart = function(title) {
        var qty = document.getElementById('product-quantity')?.value || 1;
        showToast('Đã thêm ' + qty + ' cuốn "' + title + '" vào giỏ hàng!');
    };

    window.handleBuyNow = function(title) {
        var qty = document.getElementById('product-quantity')?.value || 1;
        showToast('Đang chuyển tới trang thanh toán cho ' + qty + ' cuốn "' + title + '"...');
        setTimeout(function() {
            window.location.href = '/orders';
        }, 1200);
    };

    // 4. Description Collapsible Toggle
    var descExpanded = false;
    window.toggleDescription = function() {
        var c = document.getElementById('product-desc-container');
        var overlay = document.getElementById('desc-fade-overlay');
        var btn = document.getElementById('desc-toggle-btn');
        if (!c || !btn) return;
        descExpanded = !descExpanded;
        if (descExpanded) {
            c.classList.add('expanded');
            if (overlay) overlay.style.display = 'none';
            btn.textContent = 'Thu gọn';
        } else {
            c.classList.remove('expanded');
            if (overlay) overlay.style.display = 'block';
            btn.textContent = 'Xem thêm';
        }
    };

    // 5. Flash Sale Timer Countdown
    var fsSeconds = 12, fsMinutes = 45, fsHours = 4;
    setInterval(function() {
        fsSeconds--;
        if (fsSeconds < 0) {
            fsSeconds = 59;
            fsMinutes--;
            if (fsMinutes < 0) {
                fsMinutes = 59;
                fsHours--;
                if (fsHours < 0) { fsHours = 23; }
            }
        }
        var sEl = document.getElementById('fs-seconds');
        var mEl = document.getElementById('fs-minutes');
        var hEl = document.getElementById('fs-hours');
        if (sEl) sEl.textContent = fsSeconds < 10 ? '0' + fsSeconds : fsSeconds;
        if (mEl) mEl.textContent = fsMinutes < 10 ? '0' + fsMinutes : fsMinutes;
        if (hEl) hEl.textContent = fsHours < 10 ? '0' + fsHours : fsHours;
    }, 1000);

    // 6. Review System (CSR)
    var currentRating = 5;
    window.setRating = function(stars) {
        currentRating = stars;
        var selector = document.getElementById('star-selector');
        if (!selector) return;
        var starSpans = selector.querySelectorAll('span');
        starSpans.forEach(function(s, idx) {
            s.style.opacity = idx < stars ? '1' : '0.25';
        });
    };

    window.toggleReviewModal = function() {
        var f = document.getElementById('review-form-container');
        if (f) f.style.display = f.style.display === 'none' ? 'block' : 'none';
    };

    var initialReviews = [
        {
            name: 'Nguyễn Văn Minh',
            rating: 5,
            date: '18/11/2026',
            verified: true,
            comment: 'Sách in rất rõ nét, nội dung bám sát chương trình học kì chuẩn. Con mình làm thử các đề đều tiến bộ rõ rệt.',
            likes: 12
        },
        {
            name: 'Trần Thị Thu Hà',
            rating: 5,
            date: '15/11/2026',
            verified: true,
            comment: 'Giao hàng cực kỳ nhanh, đóng gói cẩn thận 2 lớp xốp bọt khí. Rất hài lòng với dịch vụ!',
            likes: 8
        },
        {
            name: 'Hoàng Anh Tuấn',
            rating: 5,
            date: '10/11/2026',
            verified: true,
            comment: 'Đầy đủ đáp án chi tiết phía sau, lời giải dễ hiểu, chuẩn kiến thức theo bộ giáo dục.',
            likes: 5
        }
    ];

    function renderReviews() {
        var target = document.getElementById('reviews-list-target');
        if (!target) return;
        target.innerHTML = '';
        initialReviews.forEach(function(rev) {
            var starsHtml = '★'.repeat(rev.rating) + '☆'.repeat(5 - rev.rating);
            var item = document.createElement('div');
            item.style.cssText = 'padding: 14px 0; border-bottom: 1px solid #F3F4F6;';
            item.innerHTML = `
                <div style="display: flex; align-items: center; justify-content: space-between; font-size: 13px; margin-bottom: 6px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 30px; height: 30px; border-radius: 50%; background: #E5E7EB; color: #374151; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                            ${rev.name.charAt(0)}
                        </span>
                        <div>
                            <strong style="color: #111827;">${rev.name}</strong>
                            ${rev.verified ? '<span style="font-size: 11px; color: #059669; background: #ECFDF5; padding: 2px 6px; border-radius: 4px; font-weight: 600; margin-left: 6px;">Đã mua hàng</span>' : ''}
                        </div>
                    </div>
                    <span style="color: #9CA3AF; font-size: 12px;">${rev.date}</span>
                </div>
                <div style="color: #F59E0B; font-size: 14px; letter-spacing: 2px; margin-bottom: 6px;">${starsHtml}</div>
                <p style="font-size: 13px; color: #374151; line-height: 1.6; margin: 0 0 8px 0;">${rev.comment}</p>
                <div style="font-size: 12px; color: #6B7280; display: flex; gap: 12px;">
                    <span style="cursor: pointer;" onclick="alert('Cảm ơn bạn đã phản hồi!')">👍 Hữu ích (${rev.likes})</span>
                </div>
            `;
            target.appendChild(item);
        });
        var countEl = document.getElementById('review-count');
        if (countEl) countEl.textContent = initialReviews.length;
    }

    window.submitReview = function() {
        var author = document.getElementById('review-author')?.value.trim();
        var content = document.getElementById('review-content')?.value.trim();
        if (!author || !content) {
            alert('Vui lòng nhập họ tên và nội dung đánh giá!');
            return;
        }
        initialReviews.unshift({
            name: author,
            rating: currentRating,
            date: 'Vừa xong',
            verified: true,
            comment: content,
            likes: 0
        });
        renderReviews();
        toggleReviewModal();
        showToast('Cảm ơn bạn đã gửi đánh giá cho cuốn sách!');
    };

    // 7. CSR Product Catalog
    var demoCatalog = [
        {
            title: 'Vở Bài Tập Tiếng Việt 3 - Tập 1',
            price: 24000,
            originalPrice: 28000,
            discount: 14,
            image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Vở Bài Tập Toán 3 - Tập 1 (Kết Nối Tri Thức)',
            price: 27000,
            originalPrice: 32000,
            discount: 16,
            image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Đề Kiểm Tra Học Kì 1 Toán 3',
            price: 45000,
            originalPrice: 55000,
            discount: 18,
            image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Luyện Tập Toán 3 - Tập 2',
            price: 36000,
            originalPrice: 42000,
            discount: 14,
            image: 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Bài Tập Tiếng Việt 3 Nâng Cao',
            price: 52000,
            originalPrice: 65000,
            discount: 20,
            image: 'https://images.unsplash.com/photo-1532012164546-f432f2e3777f?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Tuyển Tập Đề Thi Học Sinh Giỏi Lớp 3',
            price: 68000,
            originalPrice: 85000,
            discount: 20,
            image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Sổ Tay Toán Học Tiểu Học 3-4-5',
            price: 42000,
            originalPrice: 50000,
            discount: 16,
            image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Luyện Viết Chữ Đẹp Lớp 3',
            price: 19000,
            originalPrice: 22000,
            discount: 14,
            image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: 'Kỹ Năng Đọc Hiểu Tiếng Việt 3',
            price: 48000,
            originalPrice: 60000,
            discount: 20,
            image: 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?auto=format&fit=crop&q=80&w=400'
        },
        {
            title: '100 Đề Kiểm Tra Ôn Tập Toán 3',
            price: 58000,
            originalPrice: 70000,
            discount: 17,
            image: 'https://images.unsplash.com/photo-1532012164546-f432f2e3777f?auto=format&fit=crop&q=80&w=400'
        }
    ];

    function createBookCard(b) {
        var card = document.createElement('div');
        card.className = 'fhs-card-book';
        card.innerHTML = `
            <div>
                <div class="fhs-card-img-wrap">
                    <img src="${b.image}" alt="${b.title}">
                    <span style="position: absolute; top: 6px; right: 6px; background: #C92127; color: #fff; font-size: 10px; font-weight: 700; padding: 2px 5px; border-radius: 3px;">
                        -${b.discount}%
                    </span>
                </div>
                <div class="fhs-card-title" title="${b.title}">
                    ${b.title}
                </div>
            </div>
            <div>
                <div class="fhs-card-price-row">
                    <span class="fhs-card-price">${b.price.toLocaleString('vi-VN')} đ</span>
                    <span class="fhs-card-old-price">${b.originalPrice.toLocaleString('vi-VN')} đ</span>
                </div>
                <div style="color: #F59E0B; font-size: 11px; margin-top: 4px;">★★★★★</div>
            </div>
        `;
        return card;
    }

    function hydrateRelated() {
        var relTarget = document.getElementById('related-products-row');
        if (relTarget) {
            demoCatalog.slice(0, 5).forEach(function(b) {
                relTarget.appendChild(createBookCard(b));
            });
        }
    }

    function hydrateRecommendations() {
        var recTarget = document.getElementById('recommend-products-row');
        if (recTarget) {
            demoCatalog.slice(5, 10).forEach(function(b) {
                recTarget.appendChild(createBookCard(b));
            });
        }
    }

    function hydrateSuggestions() {
        var sugTarget = document.getElementById('suggestions-grid');
        if (sugTarget) {
            demoCatalog.forEach(function(b) {
                sugTarget.appendChild(createBookCard(b));
            });
        }
    }

    window.loadMoreSuggestions = function() {
        var sugTarget = document.getElementById('suggestions-grid');
        if (!sugTarget) return;
        demoCatalog.slice(0, 5).forEach(function(b) {
            sugTarget.appendChild(createBookCard(b));
        });
        showToast('Đã tải thêm gợi ý sách cho bạn!');
    };

    function showToast(msg) {
        var t = document.getElementById('bookowl-toast');
        if (!t) return;
        t.textContent = msg;
        t.style.display = 'flex';
        setTimeout(function() {
            t.style.display = 'none';
        }, 3000);
    }

    document.addEventListener('DOMContentLoaded', function() {
        renderReviews();
        hydrateRelated();
        hydrateRecommendations();
        hydrateSuggestions();
    });
})();
</script>
