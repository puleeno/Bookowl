<?php
/**
 * Single post/page detail.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $post
 * @var array<string, mixed> $home
 */
$title   = (string) ($post['post_title'] ?? ($post['title'] ?? ''));
$content = (string) ($post['post_content'] ?? ($post['content'] ?? ''));
$excerpt = (string) ($post['excerpt'] ?? '');

// Author info
$postAuthor = is_array($post['author'] ?? null) ? $post['author'] : [];
$authorName   = (string) ($postAuthor['name'] ?? ($post['author_name'] ?? 'Độc giả BookOwl'));
$authorAvatar = (string) ($postAuthor['avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120');
$postTimeAgo  = (string) ($post['timeAgo'] ?? 'Cập nhật hôm nay');

// Stats
$postStats       = is_array($post['stats'] ?? null) ? $post['stats'] : [];
$likesCount      = (int) ($postStats['likes']         ?? ($post['like_count']    ?? 0));
$commentsCount   = (int) ($postStats['commentsCount'] ?? ($post['comment_count'] ?? 0));
$sharesCount     = (int) ($postStats['shares']        ?? 0);
$isLiked         = !empty($postStats['isLiked']);
$isSaved         = !empty($postStats['isSaved']);
$statusId        = (string) ($post['id'] ?? '');
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-3xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 space-y-4">
        <button type="button" data-island="toast" data-toast="Quay lại trang chủ"
                class="flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-blue-600 cursor-pointer transition-colors">
            <span class="inline-flex"><?= $view->icon('ArrowLeft', 'w-4 h-4') ?></span>
            <span>Quay lại</span>
        </button>

        <article class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-7 shadow-2xs space-y-5">
            <header class="space-y-3">
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                    <?= $view->e($title !== '' ? $title : 'Bài viết BookOwl') ?>
                </h1>
                <div class="flex items-center justify-between text-xs text-slate-400">
                    <div class="flex items-center space-x-3">
                        <img src="<?= $view->e($authorAvatar) ?>"
                             alt="<?= $view->e($authorName) ?>" width="32" height="32"
                             class="w-8 h-8 rounded-full object-cover border border-slate-200">
                        <span class="font-semibold text-slate-600"><?= $view->e($authorName) ?></span>
                    </div>
                    <span><?= $view->e($postTimeAgo) ?></span>
                </div>
            </header>

            <?php if ($excerpt !== ''): ?>
                <p class="text-sm sm:text-base text-slate-600 leading-relaxed font-normal border-l-4 border-blue-500 pl-4 italic">
                    <?= $view->e($excerpt) ?>
                </p>
            <?php endif; ?>

            <div class="prose prose-slate max-w-none text-sm sm:text-base text-slate-800 leading-relaxed space-y-4">
                <?php if (trim($content) !== ''): ?>
                    <?= $content ?>
                <?php else: ?>
                    <p>Nội dung bài viết đang được cập nhật. Khám phá thêm các bài viết khác trong cộng đồng đọc sách BookOwl.</p>
                    <p><a href="/" class="text-blue-600 font-semibold hover:underline">Về trang chủ</a> để xem thêm feed mới nhất.</p>
                <?php endif; ?>
            </div>

            <?php
            $referencedBook = $post['book'] ?? ($post['bookCard'] ?? null);
            if ($referencedBook !== null && !empty($referencedBook['title'])):
            ?>
                <!-- Embedded Referenced Book Card -->
                <div class="bg-slate-50/80 rounded-2xl border border-slate-200/80 p-4 flex items-center space-x-4">
                    <img src="<?= $view->e($referencedBook['image'] ?? '') ?>"
                         alt="<?= $view->e($referencedBook['title'] ?? '') ?>"
                         loading="lazy"
                         class="w-16 h-20 sm:w-20 sm:h-24 object-cover rounded-xl shadow-2xs flex-shrink-0 border border-slate-200">
                    <div class="space-y-1.5 flex-1 min-w-0">
                        <div class="flex items-center gap-1.5 text-xs text-blue-600 font-bold uppercase tracking-wider">
                            <?= $view->icon('BookOpen', 'w-3.5 h-3.5') ?>
                            <span>Tác phẩm liên quan</span>
                            <?php if (!empty($referencedBook['page'])): ?>
                                <span class="text-slate-400 font-mono text-[11px] font-normal">• <?= $view->e($referencedBook['page']) ?></span>
                            <?php endif; ?>
                        </div>
                        <h4 class="font-bold text-base text-slate-900 leading-snug truncate"><?= $view->e($referencedBook['title'] ?? '') ?></h4>
                        <p class="text-xs text-slate-500 font-medium"><?= $view->e($referencedBook['author'] ?? '') ?></p>
                        <?php if (!empty($referencedBook['price'])): ?>
                            <div class="flex items-center justify-between pt-1">
                                <span class="font-bold text-rose-600 text-sm tabular-nums"><?= number_format((int) $referencedBook['price'], 0, ',', '.') ?>đ</span>
                                <button type="button" data-island="toast" data-toast="Mua ngay: <?= $view->e($referencedBook['title'] ?? '') ?>"
                                        class="px-3 py-1 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-lg transition-all cursor-pointer">
                                    Mua Ngay
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Interaction Bar -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
                <div class="flex items-center space-x-6">
                    <button type="button" data-island="like"
                            data-liked="<?= $isLiked ? 'true' : 'false' ?>"
                            data-count="<?= $likesCount ?>"
                            class="flex items-center space-x-1.5 cursor-pointer transition-colors <?= $isLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500' ?>"
                            data-on="text-rose-600 font-bold" data-off="hover:text-rose-500" aria-label="Thích">
                        <span class="inline-flex"><?= $view->icon('Heart', 'w-4 h-4' . ($isLiked ? ' fill-rose-600' : '')) ?></span>
                        <span data-like-count><?= $likesCount ?></span>
                    </button>
                    <?php if ($statusId !== ''): ?>
                        <a href="/status/<?= $view->e($statusId) ?>"
                           class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                            <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
                            <span><?= $commentsCount ?></span>
                        </a>
                    <?php else: ?>
                        <button type="button" data-island="toast" data-toast="Bình luận — đang phát triển"
                                class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                            <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
                            <span><?= $commentsCount ?></span>
                        </button>
                    <?php endif; ?>
                    <button type="button" data-island="share" data-toast="Đã sao chép liên kết bài viết!"
                            class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">
                        <span class="inline-flex"><?= $view->icon('Share2', 'w-4 h-4') ?></span>
                        <span><?= $sharesCount ?></span>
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
    </div>
</div>
