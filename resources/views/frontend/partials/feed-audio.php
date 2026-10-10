<?php
/**
 * Feed format: Audio / podcast (Mai Phương) — HomeView.tsx FORMAT 1.
 * Audio play/pause + progress = CSR island.
 *
 * @var \App\Services\Frontend\BookowlView $view
 */
?>
<article class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3.5">
    <!-- Header: Mai Phương, 2 giờ trước, three dots menu -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&amp;fit=crop&amp;q=80&amp;w=150"
                 alt="Mai Phương" class="w-10 h-10 rounded-full object-cover">
            <div>
                <h4 class="font-bold text-sm text-slate-900 leading-tight">Mai Phương</h4>
                <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <span class="inline-flex"><?= $view->icon('Clock', 'w-3 h-3 text-slate-400') ?></span>
                    <span>2 giờ trước</span>
                </p>
            </div>
        </div>
        <button type="button" data-island="toast" data-toast="Tùy chọn bài viết"
                class="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition-colors cursor-pointer" aria-label="Tùy chọn">
            <?= $view->icon('MoreHorizontal', 'w-5 h-5') ?>
        </button>
    </div>

    <!-- Audio Player Bar -->
    <div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-3.5" data-island="audio-player" data-playing="false" data-progress="32">
        <button type="button" data-audio-action="toggle"
                class="w-9 h-9 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-95 text-white flex items-center justify-center shadow-xs transition-all flex-shrink-0 cursor-pointer"
                title="Nghe audio tóm tắt" aria-label="Phát audio">
            <span data-audio-icon-play class="inline-flex ml-0.5"><?= $view->icon('Play', 'w-4 h-4 fill-white') ?></span>
            <span data-audio-icon-pause class="hidden"><?= $view->icon('Pause', 'w-4 h-4 fill-white') ?></span>
        </button>

        <div class="flex-1 space-y-1">
            <div data-audio-action="seek"
                 class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden relative cursor-pointer">
                <div data-audio-progress
                     class="bg-blue-600 h-full rounded-full transition-all duration-300" style="width: 32%"></div>
            </div>
        </div>

        <div class="flex items-center space-x-1.5 text-xs text-slate-500 font-mono font-medium flex-shrink-0">
            <span class="inline-flex"><?= $view->icon('Volume2', 'w-4 h-4 text-slate-400') ?></span>
            <span data-audio-time>00:00 / 45:00</span>
        </div>
    </div>

    <!-- Post Content -->
    <div class="space-y-1">
        <h3 class="font-bold text-sm sm:text-base text-slate-900 leading-snug">Sách Hay Tuần Này: Atomic Habits</h3>
        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
            Cùng thảo luận về những thói quen nhỏ tạo nên sự thay đổi lớn trong cuốn sách bestseller của James Clear.
        </p>
    </div>

    <!-- Interaction Footer -->
    <div class="pt-2 border-t border-slate-100 flex items-center space-x-6 text-xs text-slate-500 font-semibold">
        <button type="button" data-island="like" data-liked="false" data-count="2500" data-format-k="1"
                class="flex items-center space-x-1.5 cursor-pointer transition-colors hover:text-rose-500"
                data-on="text-rose-600 font-bold" data-off="hover:text-rose-500" aria-label="Thích">
            <span class="inline-flex"><?= $view->icon('Heart', 'w-4 h-4') ?></span>
            <span data-like-count>2.5K</span>
        </button>

        <button type="button" data-island="toast" data-toast="128 bình luận — đang phát triển"
                class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
            <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
            <span>128</span>
        </button>

        <button type="button" data-island="share" data-toast="Đã sao chép liên kết audio podcast!"
                class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
            <span class="inline-flex"><?= $view->icon('Share2', 'w-4 h-4') ?></span>
            <span>45</span>
        </button>
    </div>
</article>
