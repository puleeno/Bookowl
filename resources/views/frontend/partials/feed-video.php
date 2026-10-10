<?php
/**
 * Feed format: Video review (Sách & Cuộc Sống) — HomeView.tsx FORMAT 2.
 * Subscribe toggle = CSR island.
 *
 * @var \App\Services\Frontend\BookowlView $view
 */
?>
<article class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-2xs space-y-4">
    <!-- Video Thumbnail -->
    <div data-island="toast" data-toast='Đang phát video review: "Nghệ Thuật Tinh Tế Của Việc Đếch Quan Tâm"'
         class="relative aspect-[16/10] sm:aspect-[16/9] w-full bg-slate-900 group cursor-pointer overflow-hidden">
        <img src="https://images.unsplash.com/photo-1507842229458-57754d9093a1?auto=format&amp;fit=crop&amp;q=80&amp;w=1000"
             alt="Video Review Sách" loading="lazy"
             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 opacity-95">
        <!-- Centered Large Play Button -->
        <div class="absolute inset-0 flex items-center justify-center">
            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-white/80 hover:bg-white text-slate-800 flex items-center justify-center shadow-2xl backdrop-blur-xs transition-all group-hover:scale-110">
                <?= $view->icon('Play', 'w-6 h-6 sm:w-7 sm:h-7 fill-slate-800 ml-1 text-slate-800') ?>
            </div>
        </div>
    </div>

    <div class="p-5 pt-0 space-y-3">
        <!-- Author & Channel Bar -->
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&amp;fit=crop&amp;q=80&amp;w=150"
                     alt="Sách &amp; Cuộc Sống" class="w-10 h-10 rounded-full object-cover">
                <div>
                    <h4 class="font-bold text-sm text-slate-900 leading-tight">Sách &amp; Cuộc Sống</h4>
                    <p class="text-[11px] text-slate-400 mt-0.5">15K lượt xem • 3 giờ trước</p>
                </div>
            </div>

            <div class="flex items-center space-x-2">
                <span class="text-[10px] font-bold text-blue-600 border border-blue-200 bg-blue-50 px-1.5 py-0.5 rounded-md">HD</span>
                <button type="button" data-island="subscribe" data-subscribed="false"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all cursor-pointer flex items-center gap-1 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white shadow-xs"
                        data-on="bg-blue-600 hover:bg-blue-700 active:scale-95 text-white shadow-xs"
                        data-off="bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <span data-subscribe-off class="inline-flex">Đăng ký</span>
                    <span data-subscribe-on class="hidden items-center gap-1">
                        <span class="inline-flex"><?= $view->icon('Check', 'w-3.5 h-3.5 text-emerald-600') ?></span>
                        <span>Đã đăng ký</span>
                    </span>
                </button>
            </div>
        </div>

        <!-- Video Title & Description -->
        <div class="space-y-1">
            <h3 class="font-bold text-sm sm:text-base text-slate-900 leading-snug">
                Review Sách: Nghệ Thuật Tinh Tế Của Việc Đếch Quan Tâm
            </h3>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal">
                Cùng khám phá những bài học thú vị từ cuốn sách của Mark Manson về nghệ thuật sống hạnh phúc.
            </p>
        </div>
    </div>
</article>
