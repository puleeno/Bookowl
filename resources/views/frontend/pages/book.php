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
$templates = is_array($book['contentTemplates'] ?? null) ? $book['contentTemplates'] : [];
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
    $description = "Cuốn sách \"{$title}\" được biên soạn bám sát chương trình chuẩn giáo dục hiện hành, cung cấp hệ thống câu hỏi, bài tập và đề kiểm tra chọn lọc, giúp học sinh rèn luyện kỹ năng, củng cố kiến thức vững chắc và đạt kết quả xuất sắc trong các kỳ thi học kì.";
}
?>

<div class="w-full bg-[#F0F0F0] min-h-screen py-4 text-slate-800">
    <div class="max-w-6xl mx-auto px-2 sm:px-4 md:px-6 space-y-4">

        <!-- 1. Breadcrumbs (SSR) -->
        <nav class="flex items-center gap-1.5 text-xs text-slate-500 font-normal flex-wrap py-1" aria-label="Breadcrumb">
            <a href="/" class="hover:text-[#C92127] transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <a href="/" class="hover:text-[#C92127] transition-colors">Sách Trong Nước</a>
            <span class="text-slate-400">/</span>
            <a href="/" class="hover:text-[#C92127] transition-colors">Giáo Khoa - Tham Khảo</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-semibold truncate max-w-xs sm:max-w-md"><?= $view->e($title) ?></span>
        </nav>

        <!-- 2. Product Hero Box (SSR core with CSR interactions) -->
        <div class="bg-white rounded-xl shadow-xs border border-slate-200/80 p-4 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
            
            <!-- Left Column: Gallery & Purchase CTAs (md:col-span-5) -->
            <div class="md:col-span-5 space-y-4">
                <!-- Main Cover Box -->
                <div class="border border-slate-200/90 rounded-xl p-4 bg-white flex items-center justify-center min-h-[360px] sm:min-h-[420px] max-h-[460px] relative overflow-hidden shadow-2xs group">
                    <img id="main-product-cover"
                         src="<?= $view->e($cover) ?>"
                         alt="<?= $view->e($title) ?>"
                         class="max-h-[380px] w-auto max-w-full object-contain transition-transform duration-300 group-hover:scale-105">
                    <span class="absolute top-3 left-3 bg-[#C92127] text-white text-[11px] font-bold px-2 py-0.5 rounded shadow-xs">
                        -<?= $discountPercent ?>%
                    </span>
                </div>

                <!-- Thumbnail Gallery Strip -->
                <div class="flex items-center justify-center gap-2.5 pt-1">
                    <button type="button" class="w-14 h-18 sm:w-16 sm:h-20 rounded-lg border-2 border-[#C92127] overflow-hidden p-1 bg-white cursor-pointer shadow-xs transition hover:opacity-90" onclick="switchProductCover('<?= $view->e($cover) ?>', this)">
                        <img src="<?= $view->e($cover) ?>" class="w-full h-full object-cover rounded">
                    </button>
                    <button type="button" class="w-14 h-18 sm:w-16 sm:h-20 rounded-lg border border-slate-200 overflow-hidden p-1 bg-white cursor-pointer opacity-70 hover:opacity-100 transition" onclick="switchProductCover('<?= $view->e($cover) ?>', this)">
                        <img src="<?= $view->e($cover) ?>" class="w-full h-full object-cover rounded filter brightness-95">
                    </button>
                    <button type="button" class="w-14 h-18 sm:w-16 sm:h-20 rounded-lg border border-slate-200 overflow-hidden p-1 bg-white cursor-pointer opacity-70 hover:opacity-100 transition" onclick="switchProductCover('<?= $view->e($cover) ?>', this)">
                        <img src="<?= $view->e($cover) ?>" class="w-full h-full object-cover rounded filter contrast-125">
                    </button>
                </div>

                <!-- Action Buttons: Thêm vào giỏ hàng & Mua ngay -->
                <div class="flex flex-col sm:flex-row items-center gap-3 pt-2">
                    <button type="button"
                            onclick="handleAddToCart('<?= $view->e($title) ?>')"
                            class="w-full sm:w-1/2 py-2.5 px-3 border-2 border-[#C92127] text-[#C92127] bg-white hover:bg-red-50/80 font-bold rounded-lg text-sm sm:text-base flex items-center justify-center gap-2 shadow-2xs transition active:scale-95 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 sm:w-5 sm:h-5 text-[#C92127]"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                        <span>Thêm vào giỏ</span>
                    </button>
                    <button type="button"
                            onclick="handleBuyNow('<?= $view->e($title) ?>')"
                            class="w-full sm:w-1/2 py-2.5 px-3 bg-[#C92127] hover:bg-[#a8171c] text-white font-bold rounded-lg text-sm sm:text-base flex items-center justify-center gap-2 shadow-sm transition active:scale-95 cursor-pointer">
                        <span>Mua ngay</span>
                    </button>
                </div>

                <!-- Fahasa Policy Box -->
                <div class="border border-slate-200/90 rounded-xl p-3.5 bg-slate-50/70 text-xs space-y-2.5 text-slate-700">
                    <div class="font-bold text-slate-900 text-xs uppercase tracking-wide flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#C92127]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Chính sách ưu đãi của BookOwl</span>
                    </div>
                    <div class="space-y-1.5 text-slate-600">
                        <div class="flex items-start gap-2">
                            <span class="text-[#C92127] font-bold">🚚</span>
                            <span><strong>Thời gian giao hàng:</strong> Giao nhanh & uy tín toàn quốc.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <span class="text-[#C92127] font-bold">🔄</span>
                            <span><strong>Chính sách đổi trả:</strong> Đổi trả miễn phí toàn quốc trong 30 ngày.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <span class="text-[#C92127] font-bold">🏷️</span>
                            <span><strong>Chính sách khách sỉ:</strong> Chiết khấu hấp dẫn khi mua số lượng lớn.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Details & Pricing (md:col-span-7) -->
            <div class="md:col-span-7 space-y-4">
                
                <!-- Title -->
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 leading-snug tracking-tight">
                        <?= $view->e($title) ?>
                    </h1>
                    <?php if ($book['subtitle'] !== ''): ?>
                        <p class="text-sm text-slate-500 mt-1 italic"><?= $view->e($book['subtitle']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- 2-Column Metadata Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-xs sm:text-sm py-2 border-b border-slate-100">
                    <div>
                        <span class="text-slate-500">Nhà cung cấp:</span>
                        <a href="#" class="text-blue-600 font-bold hover:underline ml-1"><?= $view->e($supplier) ?></a>
                    </div>
                    <div>
                        <span class="text-slate-500">Nhà xuất bản:</span>
                        <span class="font-bold text-slate-800 ml-1"><?= $view->e($publisher !== '' ? $publisher : 'Đang cập nhật') ?></span>
                    </div>
                    <div>
                        <span class="text-slate-500">Tác giả:</span>
                        <span class="font-bold text-slate-800 ml-1"><?= $view->e($authorLine) ?></span>
                    </div>
                    <div>
                        <span class="text-slate-500">Hình thức bìa:</span>
                        <span class="font-bold text-slate-800 ml-1">Bìa Mềm</span>
                    </div>
                </div>

                <!-- Fahasa Flash Sale Banner -->
                <div class="bg-gradient-to-r from-red-600 via-rose-600 to-amber-500 rounded-lg p-2.5 sm:p-3 text-white flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2">
                        <span class="font-black italic tracking-wider text-sm sm:text-base flex items-center gap-1">
                            <svg class="w-4 h-4 text-amber-300 animate-pulse fill-current" viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                            FLASH SALE
                        </span>
                        <div class="flex items-center gap-1 text-xs font-mono font-bold">
                            <span class="bg-black/80 px-1.5 py-0.5 rounded text-white" id="fs-hours">04</span>:
                            <span class="bg-black/80 px-1.5 py-0.5 rounded text-white" id="fs-minutes">45</span>:
                            <span class="bg-black/80 px-1.5 py-0.5 rounded text-white" id="fs-seconds">12</span>
                        </div>
                    </div>
                    <div class="hidden sm:flex items-center gap-2 text-xs">
                        <span>Đã bán 11</span>
                        <div class="w-20 bg-black/25 rounded-full h-2.5 overflow-hidden">
                            <div class="bg-amber-300 h-full rounded-full" style="width: 45%;"></div>
                        </div>
                    </div>
                </div>

                <!-- Price Box -->
                <div class="bg-slate-50/80 rounded-xl p-3 sm:p-4 border border-slate-100 space-y-2">
                    <div class="flex items-baseline gap-3 flex-wrap">
                        <span class="text-3xl sm:text-4xl font-extrabold text-[#C92127] tabular-nums">
                            <?= $price > 0 ? number_format($price, 0, ',', '.') . ' đ' : 'Liên hệ' ?>
                        </span>
                        <?php if ($originalPrice > $price): ?>
                            <span class="text-sm text-slate-400 line-through tabular-nums">
                                <?= number_format($originalPrice, 0, ',', '.') ?> đ
                            </span>
                            <span class="bg-[#C92127] text-white text-xs font-bold px-2 py-0.5 rounded-md">
                                -<?= $discountPercent ?>%
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-[#C92127] font-semibold">
                        <span class="bg-red-50 border border-red-200 px-2 py-0.5 rounded">Tiết kiệm <?= number_format(max(0, $originalPrice - $price), 0, ',', '.') ?> đ</span>
                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded">Miễn phí vận chuyển từ 250k</span>
                    </div>
                </div>

                <!-- Shipping Details -->
                <div class="space-y-2.5 text-xs sm:text-sm text-slate-700 pt-1">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900 text-xs sm:text-sm">Thông tin vận chuyển</span>
                    </div>
                    <div class="flex items-center text-xs text-slate-600 gap-1 flex-wrap">
                        <span>Giao hàng đến:</span>
                        <strong class="text-slate-900">Phường Bến Nghé, Quận 1, Hồ Chí Minh</strong>
                        <button type="button" class="text-blue-600 font-semibold underline ml-1 cursor-pointer hover:text-blue-700" onclick="alert('Tính năng đổi địa chỉ đang được cập nhật')">Đổi địa chỉ</button>
                    </div>
                    <div class="text-xs text-slate-600 flex items-center gap-1.5">
                        <span class="text-emerald-600 font-bold">✓ Giao hàng tiêu chuẩn:</span>
                        <span>Dự kiến giao Thứ Hai - 23/11</span>
                    </div>

                    <!-- 4 Trust Badges -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2">
                        <div class="flex items-center gap-1.5 p-2 bg-slate-50 rounded-lg border border-slate-100 text-[11px] font-medium text-slate-700">
                            <span class="text-[#C92127] text-base">🛡️</span>
                            <span>Đổi trả 30 ngày</span>
                        </div>
                        <div class="flex items-center gap-1.5 p-2 bg-slate-50 rounded-lg border border-slate-100 text-[11px] font-medium text-slate-700">
                            <span class="text-[#C92127] text-base">🚚</span>
                            <span>Freeship 250k</span>
                        </div>
                        <div class="flex items-center gap-1.5 p-2 bg-slate-50 rounded-lg border border-slate-100 text-[11px] font-medium text-slate-700">
                            <span class="text-[#C92127] text-base">⚡</span>
                            <span>Giao nhanh 2h</span>
                        </div>
                        <div class="flex items-center gap-1.5 p-2 bg-slate-50 rounded-lg border border-slate-100 text-[11px] font-medium text-slate-700">
                            <span class="text-[#C92127] text-base">📦</span>
                            <span>Đóng gói chuẩn</span>
                        </div>
                    </div>
                </div>

                <!-- Quantity Selector -->
                <div class="flex items-center gap-4 pt-3 border-t border-slate-100">
                    <span class="text-xs sm:text-sm font-bold text-slate-800">Số lượng:</span>
                    <div class="flex items-center border border-slate-300 rounded-lg overflow-hidden bg-white">
                        <button type="button" class="w-8 h-8 flex items-center justify-center text-slate-600 hover:bg-slate-100 transition active:scale-95 cursor-pointer font-bold" onclick="changeQuantity(-1)">−</button>
                        <input type="text" id="product-quantity" value="1" readonly class="w-12 h-8 text-center text-sm font-bold text-slate-800 border-x border-slate-200 outline-none">
                        <button type="button" class="w-8 h-8 flex items-center justify-center text-slate-600 hover:bg-slate-100 transition active:scale-95 cursor-pointer font-bold" onclick="changeQuantity(1)">+</button>
                    </div>
                    <span class="text-xs text-slate-500 font-medium">Còn 18 sản phẩm</span>
                </div>

            </div>
        </div>

        <!-- 3. Specifications Card ("Thông tin chi tiết") (SSR) -->
        <section class="bg-white rounded-xl shadow-xs border border-slate-200/80 p-5 sm:p-6 space-y-4">
            <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-tight border-b border-slate-100 pb-3 flex items-center justify-between">
                <span>Thông tin chi tiết</span>
            </h2>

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

            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm">
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($specs as $label => $val): ?>
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-2.5 px-3 font-medium text-slate-500 w-1/3 sm:w-1/4 bg-slate-50/40"><?= $view->e($label) ?></td>
                                <td class="py-2.5 px-3 font-semibold text-slate-800"><?= $view->e($val) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="text-[11px] text-slate-400 italic pt-2 leading-relaxed border-t border-slate-100">
                Giá sản phẩm trên BookOwl đã bao gồm thuế theo luật hiện hành. Bên cạnh đó, tuỳ vào loại sản phẩm, hình thức và địa chỉ giao hàng mà có thể phát sinh thêm chi phí khác như Phí vận chuyển, phụ phí hàng cồng kềnh, thuế nhập khẩu (đối với đơn hàng giao từ nước ngoài có giá trị trên 1 triệu đồng)...
            </p>
        </section>

        <!-- 4. Product Description ("Mô tả sản phẩm") (SSR) -->
        <section class="bg-white rounded-xl shadow-xs border border-slate-200/80 p-5 sm:p-6 space-y-4">
            <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-tight border-b border-slate-100 pb-3">
                Mô tả sản phẩm
            </h2>
            
            <div class="relative">
                <div id="product-desc-container" class="text-xs sm:text-sm text-slate-700 leading-relaxed space-y-3 max-h-48 overflow-hidden transition-all duration-300">
                    <h3 class="text-sm sm:text-base font-bold text-slate-900"><?= $view->e($title) ?></h3>
                    <?php foreach (preg_split('/\n{2,}/u', $description) ?: [] as $p): ?>
                        <?php if (trim((string) $p) === '') continue; ?>
                        <p><?= nl2br($view->e(trim((string) $p))) ?></p>
                    <?php endforeach; ?>
                    <p class="text-slate-600">
                        Cuốn sách là tài liệu tham khảo hữu ích dành cho phụ huynh và học sinh tự ôn luyện tại nhà. Nội dung được trình bày khoa học, sinh động, kích thích tư duy sáng tạo và rèn luyện kỹ năng giải quyết bài tập hiệu quả.
                    </p>
                </div>
                <!-- Gradient overlay when collapsed -->
                <div id="desc-fade-overlay" class="absolute bottom-0 left-0 right-0 h-16 bg-gradient-to-t from-white to-transparent pointer-events-none"></div>
            </div>

            <div class="text-center pt-1">
                <button type="button"
                        id="desc-toggle-btn"
                        onclick="toggleDescription()"
                        class="px-5 py-1.5 border border-[#C92127] text-[#C92127] hover:bg-red-50 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                    Xem thêm
                </button>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- CSR SECTIONS (Comments, Related Products, Recommendations, Suggested Grid)-->
        <!-- ========================================================================= -->

        <!-- 5. CSR Island: Customer Reviews ("Đánh giá sản phẩm") -->
        <section id="csr-reviews-island" class="bg-white rounded-xl shadow-xs border border-slate-200/80 p-5 sm:p-6 space-y-5">
            <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-tight border-b border-slate-100 pb-3 flex items-center justify-between">
                <span>Đánh giá sản phẩm</span>
            </h2>

            <!-- Review Score Summary & Breakdown -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 items-center bg-slate-50/70 p-4 sm:p-5 rounded-xl border border-slate-100">
                <div class="sm:col-span-4 text-center sm:border-r border-slate-200/80 sm:pr-4">
                    <div class="text-4xl sm:text-5xl font-black text-[#C92127]" id="average-score">5.0<span class="text-xl text-slate-400 font-normal">/5</span></div>
                    <div class="flex items-center justify-center gap-1 text-amber-400 text-lg my-1">
                        ★★★★★
                    </div>
                    <div class="text-xs text-slate-500 font-medium">(<span id="review-count">3</span> nhận xét & đánh giá)</div>
                </div>

                <div class="sm:col-span-5 space-y-1.5 text-xs text-slate-600">
                    <div class="flex items-center gap-2">
                        <span class="w-10">5 sao</span>
                        <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden"><div class="bg-amber-400 h-full rounded-full w-full"></div></div>
                        <span class="w-8 text-right font-semibold">100%</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-10">4 sao</span>
                        <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden"><div class="bg-amber-400 h-full rounded-full w-0"></div></div>
                        <span class="w-8 text-right font-semibold">0%</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-10">3 sao</span>
                        <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden"><div class="bg-amber-400 h-full rounded-full w-0"></div></div>
                        <span class="w-8 text-right font-semibold">0%</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-10">2 sao</span>
                        <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden"><div class="bg-amber-400 h-full rounded-full w-0"></div></div>
                        <span class="w-8 text-right font-semibold">0%</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-10">1 sao</span>
                        <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden"><div class="bg-amber-400 h-full rounded-full w-0"></div></div>
                        <span class="w-8 text-right font-semibold">0%</span>
                    </div>
                </div>

                <div class="sm:col-span-3 text-center sm:text-right">
                    <button type="button"
                            onclick="toggleReviewModal()"
                            class="w-full py-2.5 px-4 bg-white border-2 border-[#C92127] text-[#C92127] hover:bg-red-50 text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer shadow-2xs active:scale-95 flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4 text-[#C92127]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        <span>Viết đánh giá</span>
                    </button>
                </div>
            </div>

            <!-- Review Submission Modal / Inline Form -->
            <div id="review-form-container" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-4 sm:p-5 space-y-3 animate-in fade-in duration-200">
                <h4 class="font-bold text-sm text-slate-800">Gửi đánh giá của bạn</h4>
                <div class="flex items-center gap-2 text-sm text-slate-600">
                    <span>Đánh giá sao:</span>
                    <div class="flex gap-1 text-2xl text-amber-400 cursor-pointer" id="star-selector">
                        <span onclick="setRating(1)">★</span>
                        <span onclick="setRating(2)">★</span>
                        <span onclick="setRating(3)">★</span>
                        <span onclick="setRating(4)">★</span>
                        <span onclick="setRating(5)">★</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" id="review-author" placeholder="Họ và tên của bạn" class="w-full px-3 py-2 text-xs sm:text-sm rounded-lg border border-slate-200 outline-none focus:border-[#C92127] bg-white">
                    <input type="text" id="review-phone" placeholder="Số điện thoại hoặc Email (bảo mật)" class="w-full px-3 py-2 text-xs sm:text-sm rounded-lg border border-slate-200 outline-none focus:border-[#C92127] bg-white">
                </div>
                <textarea id="review-content" rows="3" placeholder="Nhận xét của bạn về chất lượng sách, nội dung, giao hàng..." class="w-full px-3 py-2 text-xs sm:text-sm rounded-lg border border-slate-200 outline-none focus:border-[#C92127] bg-white"></textarea>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" onclick="toggleReviewModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200 rounded-lg transition cursor-pointer">Hủy</button>
                    <button type="button" onclick="submitReview()" class="px-5 py-2 text-xs font-bold text-white bg-[#C92127] hover:bg-[#a8171c] rounded-lg transition shadow-xs cursor-pointer">Gửi nhận xét</button>
                </div>
            </div>

            <!-- Review Items List (Rendered dynamically via CSR) -->
            <div id="reviews-list-target" class="divide-y divide-slate-100 space-y-4 pt-2">
                <!-- Dynamically injected reviews -->
            </div>
        </section>

        <!-- 6. CSR Island: Related Products ("Sản phẩm liên quan") -->
        <section id="csr-related-island" class="bg-white rounded-xl shadow-xs border border-slate-200/80 p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-tight">Sản phẩm liên quan</h2>
                <a href="#" class="text-xs font-bold text-[#C92127] hover:underline">Xem tất cả ›</a>
            </div>
            
            <div id="related-products-row" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 sm:gap-4">
                <!-- Injected via CSR -->
            </div>

            <div class="text-center pt-2">
                <button type="button" class="px-6 py-2 border border-[#C92127] text-[#C92127] hover:bg-red-50 text-xs font-bold rounded-lg transition cursor-pointer">
                    Xem thêm
                </button>
            </div>
        </section>

        <!-- 7. CSR Island: Recommended by BookOwl ("BookOwl giới thiệu") -->
        <section id="csr-recommend-island" class="bg-white rounded-xl shadow-xs border border-slate-200/80 p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base sm:text-lg font-bold text-slate-900 uppercase tracking-tight">BookOwl giới thiệu</h2>
                <a href="#" class="text-xs font-bold text-[#C92127] hover:underline">Xem tất cả ›</a>
            </div>

            <div id="recommend-products-row" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 sm:gap-4">
                <!-- Injected via CSR -->
            </div>

            <div class="text-center pt-2">
                <button type="button" class="px-6 py-2 border border-[#C92127] text-[#C92127] hover:bg-red-50 text-xs font-bold rounded-lg transition cursor-pointer">
                    Xem thêm
                </button>
            </div>
        </section>

        <!-- 8. CSR Island: Suggestions for You ("Gợi ý cho bạn" - Fahasa Signature Green Banner) -->
        <section id="csr-suggestions-island" class="bg-white rounded-xl shadow-xs border border-slate-200/80 overflow-hidden space-y-4 pb-6">
            <!-- Fahasa Iconic Green Banner -->
            <div class="bg-gradient-to-r from-emerald-500 via-green-600 to-teal-600 py-3 px-4 text-white text-center font-bold text-base sm:text-lg flex items-center justify-center gap-2 shadow-xs">
                <span>✨</span>
                <span>Gợi ý cho bạn</span>
                <span>✨</span>
            </div>

            <div class="p-4 sm:p-6 pt-2">
                <div id="suggestions-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 sm:gap-4">
                    <!-- Injected via CSR -->
                </div>

                <div class="text-center pt-6">
                    <button type="button"
                            id="btn-load-more-suggestions"
                            onclick="loadMoreSuggestions()"
                            class="px-8 py-2.5 border-2 border-[#C92127] text-[#C92127] hover:bg-red-50 text-xs sm:text-sm font-bold rounded-xl transition cursor-pointer active:scale-95 shadow-2xs">
                        Xem thêm
                    </button>
                </div>
            </div>
        </section>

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
            b.className = b.className.replace('border-2 border-[#C92127]', 'border border-slate-200 opacity-70');
        });
        el.className = el.className.replace('border border-slate-200 opacity-70', 'border-2 border-[#C92127]');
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
            c.classList.remove('max-h-48');
            c.classList.add('max-h-[3000px]');
            if (overlay) overlay.classList.add('hidden');
            btn.textContent = 'Thu gọn';
        } else {
            c.classList.add('max-h-48');
            c.classList.remove('max-h-[3000px]');
            if (overlay) overlay.classList.remove('hidden');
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
            s.style.opacity = idx < stars ? '1' : '0.3';
        });
    };

    window.toggleReviewModal = function() {
        var f = document.getElementById('review-form-container');
        if (f) f.classList.toggle('hidden');
    };

    var initialReviews = [
        {
            name: 'Nguyễn Văn Minh',
            rating: 5,
            date: '18/11/2026',
            verified: true,
            comment: 'Sách in rất rõ nét, nội dung bám sát chương trình học kì 1 lớp 3. Con mình làm thử các đề đều tiến bộ rõ rệt.',
            likes: 12
        },
        {
            name: 'Trần Thị Thu Hà',
            rating: 5,
            date: '15/11/2026',
            verified: true,
            comment: 'Giao hàng cực kỳ nhanh, đóng gói cẩn thận 2 lớp xốp bọt khí. Rất hài lòng với dịch vụ của BookOwl!',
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
        initialReviews.forEach(function(rev, idx) {
            var starsHtml = '★'.repeat(rev.rating) + '☆'.repeat(5 - rev.rating);
            var item = document.createElement('div');
            item.className = 'py-3.5 space-y-2';
            item.innerHTML = `
                <div class="flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center text-xs">
                            ${rev.name.charAt(0)}
                        </span>
                        <div>
                            <span class="font-bold text-slate-800">${rev.name}</span>
                            ${rev.verified ? '<span class="text-[10px] text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded font-medium ml-1">Đã mua hàng</span>' : ''}
                        </div>
                    </div>
                    <span class="text-slate-400">${rev.date}</span>
                </div>
                <div class="text-amber-400 text-sm tracking-widest">${starsHtml}</div>
                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">${rev.comment}</p>
                <div class="flex items-center gap-3 text-xs text-slate-500 pt-1">
                    <button type="button" class="flex items-center gap-1 hover:text-[#C92127] cursor-pointer" onclick="this.classList.toggle('text-[#C92127]')">
                        👍 Hữu ích (${rev.likes})
                    </button>
                    <button type="button" class="hover:text-slate-700 cursor-pointer">Báo cáo</button>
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

    // 7. CSR Product Card Generator
    var demoCatalog = [
        {
            title: 'Vở Bài Tập Tiếng Việt 3 - Tập 1',
            price: 24000,
            originalPrice: 28000,
            discount: 14,
            image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
            rating: 5
        },
        {
            title: 'Vở Bài Tập Toán 3 - Tập 1 (Kết Nối Tri Thức)',
            price: 27000,
            originalPrice: 32000,
            discount: 16,
            image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
            rating: 5
        },
        {
            title: 'Đề Kiểm Tra Học Kì 1 Toán 3',
            price: 45000,
            originalPrice: 55000,
            discount: 18,
            image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=400',
            rating: 4
        },
        {
            title: 'Luyện Tập Toán 3 - Tập 2',
            price: 36000,
            originalPrice: 42000,
            discount: 14,
            image: 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?auto=format&fit=crop&q=80&w=400',
            rating: 5
        },
        {
            title: 'Bài Tập Tiếng Việt 3 Nâng Cao',
            price: 52000,
            originalPrice: 65000,
            discount: 20,
            image: 'https://images.unsplash.com/photo-1532012164546-f432f2e3777f?auto=format&fit=crop&q=80&w=400',
            rating: 5
        },
        {
            title: 'Tuyển Tập Đề Thi Học Sinh Giỏi Lớp 3',
            price: 68000,
            originalPrice: 85000,
            discount: 20,
            image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
            rating: 5
        },
        {
            title: 'Sổ Tay Toán Học Tiểu Học 3-4-5',
            price: 42000,
            originalPrice: 50000,
            discount: 16,
            image: 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400',
            rating: 5
        },
        {
            title: 'Luyện Viết Chữ Đẹp Lớp 3',
            price: 19000,
            originalPrice: 22000,
            discount: 14,
            image: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&q=80&w=400',
            rating: 4
        },
        {
            title: 'Kỹ Năng Đọc Hiểu Tiếng Việt 3',
            price: 48000,
            originalPrice: 60000,
            discount: 20,
            image: 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?auto=format&fit=crop&q=80&w=400',
            rating: 5
        },
        {
            title: '100 Đề Kiểm Tra Ôn Tập Toán 3',
            price: 58000,
            originalPrice: 70000,
            discount: 17,
            image: 'https://images.unsplash.com/photo-1532012164546-f432f2e3777f?auto=format&fit=crop&q=80&w=400',
            rating: 5
        }
    ];

    function createBookCard(b) {
        var card = document.createElement('div');
        card.className = 'bg-white rounded-lg border border-slate-200/80 p-2.5 flex flex-col justify-between hover:shadow-md hover:border-[#C92127]/40 transition group cursor-pointer';
        card.innerHTML = `
            <div>
                <div class="aspect-[3/4] rounded-md overflow-hidden bg-slate-50 relative mb-2 flex items-center justify-center">
                    <img src="${b.image}" alt="${b.title}" class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300">
                    <span class="absolute top-1.5 right-1.5 bg-[#C92127] text-white text-[10px] font-bold px-1.5 py-0.5 rounded shadow-xs">
                        -${b.discount}%
                    </span>
                </div>
                <h4 class="text-xs font-semibold text-slate-800 line-clamp-2 leading-snug group-hover:text-[#C92127] transition-colors" title="${b.title}">
                    ${b.title}
                </h4>
            </div>
            <div class="pt-2">
                <div class="flex items-baseline gap-1.5 flex-wrap">
                    <span class="text-sm font-extrabold text-[#C92127] tabular-nums">${b.price.toLocaleString('vi-VN')} đ</span>
                    <span class="text-[10px] text-slate-400 line-through tabular-nums">${b.originalPrice.toLocaleString('vi-VN')} đ</span>
                </div>
                <div class="text-amber-400 text-xs mt-1">★★★★★</div>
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
        t.classList.remove('hidden');
        t.classList.add('flex');
        setTimeout(function() {
            t.classList.add('hidden');
            t.classList.remove('flex');
        }, 3000);
    }

    // Initialize CSR components when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        renderReviews();
        hydrateRelated();
        hydrateRecommendations();
        hydrateSuggestions();
    });
})();
</script>
