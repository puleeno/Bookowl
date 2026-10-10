<?php
/**
 * Feed format: NXB Kim Đồng sponsored/ad card — HomeView.tsx FORMAT 4.
 *
 * @var \App\Services\Frontend\BookowlView $view
 */
?>
<article class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
    <!-- Header: NXB Kim Đồng + Verified + "Quảng Cáo" Badge -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black text-xs shadow-xs">KD</div>
            <div class="flex items-center space-x-1.5">
                <h4 class="font-bold text-sm text-slate-900 leading-tight">NXB Kim Đồng</h4>
                <?= $view->icon('CheckCircle2', 'w-4 h-4 text-blue-600 fill-blue-600 text-white') ?>
            </div>
        </div>

        <span class="bg-amber-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full uppercase tracking-wider shadow-2xs">
            Quảng Cáo
        </span>
    </div>

    <!-- Large Open Book Banner Image -->
    <div class="rounded-xl overflow-hidden aspect-[16/9] w-full bg-slate-100 border border-slate-200">
        <img src="https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?auto=format&amp;fit=crop&amp;q=80&amp;w=900"
             alt="Khám Phá Bộ Sách Thiếu Nhi Mới Nhất" loading="lazy"
             class="w-full h-full object-cover hover:scale-105 transition-transform duration-500">
    </div>

    <!-- Ad Content -->
    <div class="space-y-1.5">
        <h3 class="font-bold text-base text-slate-900 leading-snug">Khám Phá Bộ Sách Thiếu Nhi Mới Nhất</h3>
        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
            Tặng ngay voucher 50.000đ cho đơn hàng từ 299.000đ. Áp dụng cho tất cả sách thiếu nhi.
        </p>
    </div>

    <!-- Buttons: Mua Ngay + Tìm Hiểu Thêm -->
    <div class="flex items-center gap-2 pt-1">
        <button type="button" data-island="toast" data-toast="Mua ngay bộ sách thiếu nhi"
                class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer">
            Mua Ngay
        </button>
        <button type="button" data-island="toast" data-toast="Tìm hiểu thêm về bộ sách"
                class="px-4 py-1.5 border border-blue-600 text-blue-600 hover:bg-blue-50 active:scale-95 font-bold text-xs rounded-xl transition-all cursor-pointer">
            Tìm Hiểu Thêm
        </button>
    </div>
</article>
