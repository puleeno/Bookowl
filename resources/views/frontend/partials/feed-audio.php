<?php
/**
 * Feed format: Audio / podcast card.
 * Audio play/pause + progress = CSR island.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $post
 */
$author   = is_array($post['author']   ?? null) ? $post['author']   : [];
$authorId = (string) ($author['id'] ?? '');
$authorHref = $authorId !== '' ? '/author/' . $authorId : '/status/' . (string) ($post['id'] ?? '');
$stats    = is_array($post['stats']    ?? null) ? $post['stats']    : [];
$payload  = is_array($post['payload']  ?? null) ? $post['payload']  : [];
$bookCard = is_array($post['bookCard'] ?? null) ? $post['bookCard'] : null;
$isLiked  = !empty($stats['isLiked']);
$mediaUrl = (string) ($post['media_url'] ?? '');
$title    = (string) ($payload['audio_title'] ?? ($payload['title'] ?? ($post['content'] ?? '')));
$desc     = (string) ($payload['description'] ?? '');
$duration = (string) ($payload['duration'] ?? '45:00');
$initProgress = max(0, min(100, (int) ($payload['progress'] ?? 0)));
?>
<article class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3.5">
    <!-- Header: Author, time, more options -->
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
                <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <span class="inline-flex"><?= $view->icon('Clock', 'w-3 h-3 text-slate-400') ?></span>
                    <span><?= $view->e($post['timeAgo'] ?? '') ?></span>
                </p>
            </div>
        </a>
        <button type="button" data-island="toast" data-toast="Tùy chọn bài viết"
                class="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition-colors cursor-pointer" aria-label="Tùy chọn">
            <?= $view->icon('MoreHorizontal', 'w-5 h-5') ?>
        </button>
    </div>

    <!-- Post text / title -->
    <?php if (trim($post['content'] ?? '') !== ''): ?>
        <p class="text-sm text-slate-800 leading-relaxed font-normal whitespace-pre-line">
            <?= $view->e($post['content'] ?? '') ?>
        </p>
    <?php endif; ?>

    <!-- Audio Player Bar -->
    <div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-3.5"
         data-island="audio-player" data-playing="false" data-progress="<?= $initProgress ?>">
        <button type="button" data-audio-action="toggle"
                class="w-9 h-9 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-95 text-white flex items-center justify-center shadow-xs transition-all flex-shrink-0 cursor-pointer"
                title="Nghe audio tóm tắt" aria-label="Phát audio">
            <span data-audio-icon-play class="inline-flex ml-0.5"><?= $view->icon('Play', 'w-4 h-4 fill-white') ?></span>
            <span data-audio-icon-pause class="hidden"><?= $view->icon('Pause', 'w-4 h-4 fill-white') ?></span>
        </button>

        <div class="flex-1 space-y-1">
            <?php if ($title !== ''): ?>
                <p class="text-xs font-semibold text-slate-700 truncate"><?= $view->e($title) ?></p>
            <?php endif; ?>
            <div data-audio-action="seek"
                 class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden relative cursor-pointer">
                <div data-audio-progress
                     class="bg-blue-600 h-full rounded-full transition-all duration-300"
                     style="width: <?= $initProgress ?>%"></div>
            </div>
        </div>

        <div class="flex items-center space-x-1.5 text-xs text-slate-500 font-mono font-medium flex-shrink-0">
            <span class="inline-flex"><?= $view->icon('Volume2', 'w-4 h-4 text-slate-400') ?></span>
            <span data-audio-time>00:00 / <?= $view->e($duration) ?></span>
        </div>
    </div>

    <?php if ($desc !== ''): ?>
        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-normal"><?= $view->e($desc) ?></p>
    <?php endif; ?>

    <!-- Embedded Book Card -->
    <?php if ($bookCard !== null): ?>
        <div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3 flex items-center space-x-3">
            <img src="<?= $view->e($bookCard['image'] ?? '') ?>"
                 alt="<?= $view->e($bookCard['title'] ?? '') ?>"
                 loading="lazy"
                 class="w-12 h-16 object-cover rounded-xl border border-slate-200 shadow-2xs flex-shrink-0">
            <div class="min-w-0 flex-1 space-y-0.5">
                <h5 class="font-bold text-xs text-slate-900 truncate"><?= $view->e($bookCard['title'] ?? '') ?></h5>
                <p class="text-[11px] text-slate-500 truncate"><?= $view->e($bookCard['author'] ?? '') ?></p>
                <?php if ((int) ($bookCard['price'] ?? 0) > 0): ?>
                    <p class="text-xs font-bold text-blue-600"><?= number_format((int) $bookCard['price'], 0, ',', '.') ?>đ</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Interaction Footer -->
    <div class="pt-2 border-t border-slate-100 flex items-center space-x-6 text-xs text-slate-500 font-semibold">
        <button type="button" data-island="like"
                data-liked="<?= $isLiked ? 'true' : 'false' ?>"
                data-count="<?= (int) ($stats['likes'] ?? 0) ?>"
                data-format-k="1"
                class="flex items-center space-x-1.5 cursor-pointer transition-colors <?= $isLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500' ?>"
                data-on="text-rose-600 font-bold" data-off="hover:text-rose-500" aria-label="Thích">
            <span class="inline-flex"><?= $view->icon('Heart', 'w-4 h-4' . ($isLiked ? ' fill-rose-600' : '')) ?></span>
            <span data-like-count><?= (int) ($stats['likes'] ?? 0) >= 1000
                ? round($stats['likes'] / 1000, 1) . 'K'
                : (int) ($stats['likes'] ?? 0) ?></span>
        </button>

        <a href="/status/<?= $view->e((string) ($post['id'] ?? '')) ?>"
           class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
            <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
            <span><?= (int) ($stats['commentsCount'] ?? 0) ?></span>
        </a>

        <button type="button" data-island="share" data-toast="Đã sao chép liên kết audio podcast!"
                class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
            <span class="inline-flex"><?= $view->icon('Share2', 'w-4 h-4') ?></span>
            <span><?= (int) ($stats['shares'] ?? 0) ?></span>
        </button>
    </div>
</article>
