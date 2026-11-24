<?php
/**
 * Feed format: Video review card.
 * Subscribe toggle = CSR island.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $post
 */
$author     = is_array($post['author']  ?? null) ? $post['author']  : [];
$authorId   = (string) ($author['id'] ?? '');
$authorHref = $authorId !== '' ? '/author/' . $authorId : '/status/' . (string) ($post['id'] ?? '');
$stats      = is_array($post['stats']   ?? null) ? $post['stats']   : [];
$payload    = is_array($post['payload'] ?? null) ? $post['payload'] : [];
$isLiked    = !empty($stats['isLiked']);
$embedUrl   = (string) ($post['embed_url']     ?? '');
$thumbUrl   = (string) ($post['thumbnail_url'] ?? '');
$videoTitle = (string) ($payload['video_title'] ?? ($post['content'] ?? ''));
$videoDesc  = (string) ($payload['video_desc']  ?? '');
$views      = (int) ($payload['views'] ?? 0);

// Fallback thumbnail
if ($thumbUrl === '') {
    $thumbUrl = 'https://images.unsplash.com/photo-1507842229458-57754d9093a1?auto=format&fit=crop&q=80&w=1000';
}
$toastMsg = 'Đang phát video review' . ($videoTitle !== '' ? ': "' . strip_tags($videoTitle) . '"' : '');
?>
<article class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-2xs space-y-4">
    <!-- Video Thumbnail -->
    <div data-island="toast" data-toast="<?= $view->e($toastMsg) ?>"
         class="relative aspect-[16/10] sm:aspect-[16/9] w-full bg-slate-900 group cursor-pointer overflow-hidden">
        <img src="<?= $view->e($thumbUrl) ?>"
             alt="<?= $view->e($videoTitle !== '' ? $videoTitle : 'Video review sách') ?>"
             loading="lazy"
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
            <a href="<?= $view->e($authorHref) ?>"
               class="flex items-center space-x-3 group min-w-0">
                <img src="<?= $view->e($author['avatar'] ?? '') ?>"
                     alt="<?= $view->e($author['name'] ?? '') ?>"
                     loading="lazy"
                     class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                <div class="min-w-0">
                    <h4 class="font-bold text-sm text-slate-900 leading-tight group-hover:text-blue-600 transition-colors truncate">
                        <?= $view->e($author['name'] ?? '') ?>
                    </h4>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        <?php if ($views > 0): ?>
                            <?= number_format($views, 0, ',', '.') ?> lượt xem •
                        <?php endif; ?>
                        <?= $view->e($post['timeAgo'] ?? '') ?>
                    </p>
                </div>
            </a>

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
        <?php if ($videoTitle !== '' || (string) ($post['content'] ?? '') !== ''): ?>
            <div class="space-y-1">
                <?php if ($videoTitle !== ''): ?>
                    <h3 class="font-bold text-sm sm:text-base text-slate-900 leading-snug">
                        <?= $view->e($videoTitle) ?>
                    </h3>
                <?php else: ?>
                    <h3 class="font-bold text-sm sm:text-base text-slate-900 leading-snug">
                        <?= $view->e($post['content'] ?? '') ?>
                    </h3>
                <?php endif; ?>
                <?php if ($videoDesc !== ''): ?>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal"><?= $view->e($videoDesc) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Interaction Bar -->
        <div class="pt-2 border-t border-slate-100 flex items-center space-x-6 text-xs text-slate-500 font-semibold">
            <button type="button" data-island="like"
                    data-liked="<?= $isLiked ? 'true' : 'false' ?>"
                    data-count="<?= (int) ($stats['likes'] ?? 0) ?>"
                    data-format-k="1"
                    class="flex items-center space-x-1.5 cursor-pointer transition-colors <?= $isLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500' ?>"
                    data-on="text-rose-600 font-bold" data-off="hover:text-rose-500" aria-label="Thích">
                <span class="inline-flex"><?= $view->icon('Heart', 'w-4 h-4' . ($isLiked ? ' fill-rose-600' : '')) ?></span>
                <span data-like-count><?= (int) ($stats['likes'] ?? 0) ?></span>
            </button>

            <a href="/status/<?= $view->e((string) ($post['id'] ?? '')) ?>"
               class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
                <span><?= (int) ($stats['commentsCount'] ?? 0) ?></span>
            </a>

            <button type="button" data-island="share" data-toast="Đã sao chép liên kết video!"
                    class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                <span class="inline-flex"><?= $view->icon('Share2', 'w-4 h-4') ?></span>
                <span><?= (int) ($stats['shares'] ?? 0) ?></span>
            </button>
        </div>
    </div>
</article>
