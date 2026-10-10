<?php
/**
 * Custom 404 page (BookOwl style).
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-xl mx-auto px-4 py-16 sm:py-24 pb-32 text-center space-y-6">
        <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-600 via-indigo-500 to-cyan-400 text-white shadow-blue-500/30 flex items-center justify-center mx-auto ring-1 ring-white/20 shadow-lg">
            <?= $view->icon('BookOpen', 'w-8 h-8') ?>
        </div>

        <p class="text-7xl sm:text-8xl font-black text-blue-600 tracking-tight leading-none">404</p>

        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Không tìm thấy trang</h1>

        <p class="text-sm sm:text-base text-slate-500 leading-relaxed">
            Trang bạn tìm kiếm không tồn tại hoặc đã được di chuyển. Hãy quay lại trang chủ để tiếp tục khám phá cộng đồng đọc sách BookOwl.
        </p>

        <div class="flex items-center justify-center gap-3 pt-2">
            <a href="/"
               class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-sm font-bold rounded-xl shadow-xs transition-all cursor-pointer inline-flex items-center gap-2">
                <span class="inline-flex"><?= $view->icon('Home', 'w-4 h-4') ?></span>
                <span>Về trang chủ</span>
            </a>
            <a href="/search"
               class="px-5 py-2.5 border border-blue-600 text-blue-600 hover:bg-blue-50 active:scale-95 text-sm font-bold rounded-xl transition-all cursor-pointer inline-flex items-center gap-2">
                <span class="inline-flex"><?= $view->icon('Search', 'w-4 h-4') ?></span>
                <span>Tìm kiếm</span>
            </a>
        </div>
    </div>
</div>
