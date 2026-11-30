<?php
/**
 * Community post card (HomeView.tsx "Additional Community Posts").
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $post
 */
$author = is_array($post['author'] ?? null) ? $post['author'] : [];
$authorId = (string) ($author['id'] ?? '');
$authorHref = $authorId !== '' ? '/author/' . $authorId : '/status/' . (string) ($post['id'] ?? '');
$stats = is_array($post['stats'] ?? null) ? $post['stats'] : [];
$bookCard = is_array($post['bookCard'] ?? null) ? $post['bookCard'] : null;
$isLiked = !empty($stats['isLiked']);
$isSaved = !empty($stats['isSaved']);
?>
<article class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
    <div class="flex items-center justify-between">
        <a href="<?= $view->e($authorHref) ?>" class="flex items-center space-x-3 group min-w-0">
            <img src="<?= $view->e($author['avatar'] ?? '') ?>" alt="<?= $view->e($author['name'] ?? '') ?>" loading="lazy"
                 class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
            <div class="min-w-0">
                <h4 class="font-bold text-sm text-slate-900 leading-tight group-hover:text-blue-600 transition-colors truncate"><?= $view->e($author['name'] ?? '') ?></h4>
                <p class="text-[11px] text-slate-400 mt-0.5"><?= $view->e($post['timeAgo'] ?? '') ?></p>
            </div>
        </a>

        <button type="button" data-island="save" data-saved="<?= $isSaved ? 'true' : 'false' ?>"
                class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer transition-colors" aria-label="Lưu bài viết">
            <?= $view->icon('Bookmark', 'w-5 h-5' . ($isSaved ? ' fill-blue-600 text-blue-600' : '')) ?>
        </button>
    </div>

    <p class="text-sm text-slate-800 leading-relaxed font-normal whitespace-pre-line">
        <?= $view->e($post['content'] ?? '') ?>
    </p>

    <?php if (!empty($post['payload']['rating'])): ?>
        <div class="flex text-amber-400 text-sm">
            <?php for ($i = 0; $i < 5; $i++): ?>
                <?= $view->icon('Star', 'w-4 h-4' . ($i < (int) $post['payload']['rating'] ? ' fill-amber-400' : ' text-slate-300')) ?>
            <?php endfor; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($post['images']) && is_array($post['images'])): ?>
        <div class="grid grid-cols-2 gap-2">
            <?php foreach (array_slice($post['images'], 0, 4) as $image): ?>
                <img src="<?= $view->e((string) $image) ?>" alt="" loading="lazy"
                     class="w-full aspect-[4/3] object-cover rounded-xl border border-slate-200">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($bookCard !== null): ?>
        <div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-4">
            <img src="<?= $view->e($bookCard['image'] ?? '') ?>" alt="<?= $view->e($bookCard['title'] ?? '') ?>" loading="lazy"
                 class="w-16 h-20 object-cover rounded-xl border border-slate-200 shadow-2xs flex-shrink-0">
            <div class="space-y-1 flex-1 min-w-0">
                <h5 class="font-bold text-sm text-slate-900 leading-snug truncate"><?= $view->e($bookCard['title'] ?? '') ?></h5>
                <p class="text-xs text-slate-500 font-medium"><?= $view->e($bookCard['author'] ?? '') ?></p>
                <p class="text-xs font-bold text-rose-600"><?= number_format((int) ($bookCard['price'] ?? 0), 0, ',', '.') ?>đ</p>
                <button type="button" data-island="toast" data-toast="Mua ngay: <?= $view->e($bookCard['title'] ?? '') ?>"
                        class="mt-1 px-3 py-1 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg transition-all cursor-pointer">
                    Mua ngay
                </button>
            </div>
        </div>
    <?php endif; ?>

    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
        <div class="flex items-center space-x-6">
            <button type="button" data-island="like"
                    data-liked="<?= $isLiked ? 'true' : 'false' ?>"
                    data-count="<?= (int) ($stats['likes'] ?? 0) ?>"
                    class="flex items-center space-x-1.5 cursor-pointer transition-colors <?= $isLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500' ?>"
                    data-on="text-rose-600 font-bold" data-off="hover:text-rose-500" aria-label="Thích">
                <span class="inline-flex"><?= $view->icon('Heart', 'w-4 h-4' . ($isLiked ? ' fill-rose-600' : '')) ?></span>
                <span data-like-count><?= (int) ($stats['likes'] ?? 0) ?></span>
            </button>

            <a href="/status/<?= $view->e((string) ($post['id'] ?? '')) ?>"
               class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
               title="Xem bình luận">
                <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
                <span><?= (int) ($stats['commentsCount'] ?? 0) ?></span>
            </a>

            <button type="button" data-island="share" data-toast="Đã sao chép liên kết bài viết!"
                    class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                <span class="inline-flex"><?= $view->icon('Share2', 'w-4 h-4') ?></span>
                <span><?= (int) ($stats['shares'] ?? 0) ?></span>
            </button>
        </div>

        <button type="button" data-island="save" data-saved="<?= $isSaved ? 'true' : 'false' ?>" data-with-label="1"
                class="flex items-center space-x-1.5 cursor-pointer transition-colors <?= $isSaved ? 'text-blue-600 font-bold' : 'hover:text-blue-600' ?>"
                data-on="text-blue-600 font-bold" data-off="hover:text-blue-600">
            <span class="inline-flex"><?= $view->icon('Bookmark', 'w-4 h-4' . ($isSaved ? ' fill-blue-600 text-blue-600' : '')) ?></span>
            <span data-save-label>Lưu</span>
        </button>
    </div>
</article>
