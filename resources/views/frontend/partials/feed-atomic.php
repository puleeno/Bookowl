<?php
/**
 * Feed format: Atomic Habits review (Thu Hà) — HomeView.tsx FEED POST 1.
 * Like/save = CSR islands.
 *
 * @var \App\Services\Frontend\BookowlView $view
 */
$stars = [1, 2, 3, 4, 5];
?>
<article class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
    <!-- Header: Author + Time + Bookmark -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&amp;fit=crop&amp;q=80&amp;w=150"
                 alt="Thu Hà" class="w-10 h-10 rounded-full object-cover">
            <div>
                <h4 class="font-bold text-sm text-slate-900 leading-tight">Thu Hà</h4>
                <p class="text-[11px] text-slate-400 mt-0.5">2 giờ trước</p>
            </div>
        </div>

        <button type="button" data-island="save" data-saved="false"
                class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer transition-colors"
                title="Lưu bài viết" aria-label="Lưu bài viết">
            <?= $view->icon('Bookmark', 'w-5 h-5') ?>
        </button>
    </div>

    <!-- Post text -->
    <p class="text-sm text-slate-800 leading-relaxed font-normal">
        Vừa đọc xong cuốn "Atomic Habits" của James Clear. Thực sự là một cuốn sách đáng đọc về việc xây dựng thói quen!
    </p>

    <!-- Embedded Book Card -->
    <div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-4">
        <img src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&amp;fit=crop&amp;q=80&amp;w=300"
             alt="Atomic Habits"
             class="w-16 h-20 sm:w-20 sm:h-24 object-cover rounded-xl shadow-2xs flex-shrink-0">
        <div class="space-y-1.5 flex-1 min-w-0">
            <h5 class="font-bold text-sm text-slate-900 leading-snug">Atomic Habits</h5>
            <p class="text-xs text-slate-500 font-medium">James Clear</p>
            <div class="flex items-center space-x-1 text-xs">
                <div class="flex text-amber-400">
                    <?php foreach ($stars as $i): ?>
                        <?= $view->icon('Star', 'w-3.5 h-3.5 fill-amber-400 text-amber-400') ?>
                    <?php endforeach; ?>
                </div>
                <span class="text-xs font-bold text-slate-700 ml-1">4.5</span>
            </div>
            <button type="button" data-island="toast" data-toast="Chi tiết sách: Atomic Habits"
                    class="mt-1 px-4 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg shadow-xs transition-all cursor-pointer inline-block">
                Xem chi tiết
            </button>
        </div>
    </div>

    <!-- Interaction Bar -->
    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
        <div class="flex items-center space-x-6">
            <button type="button" data-island="like" data-liked="false" data-count="256"
                    class="flex items-center space-x-1.5 cursor-pointer transition-colors hover:text-rose-500"
                    data-on="text-rose-600 font-bold" data-off="hover:text-rose-500" aria-label="Thích">
                <span class="inline-flex"><?= $view->icon('Heart', 'w-4 h-4') ?></span>
                <span data-like-count>256</span>
            </button>

            <button type="button" data-island="toast" data-toast="48 bình luận — đang phát triển"
                    class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
                <span>48</span>
            </button>

            <button type="button" data-island="share" data-toast="Đã sao chép liên kết bài viết!"
                    class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                <span class="inline-flex"><?= $view->icon('Share2', 'w-4 h-4') ?></span>
                <span>12</span>
            </button>
        </div>

        <button type="button" data-island="save" data-saved="false" data-with-label="1"
                class="flex items-center space-x-1.5 cursor-pointer transition-colors hover:text-blue-600"
                data-on="text-blue-600 font-bold" data-off="hover:text-blue-600">
            <span class="inline-flex"><?= $view->icon('Bookmark', 'w-4 h-4') ?></span>
            <span data-save-label>Lưu</span>
        </button>
    </div>
</article>
