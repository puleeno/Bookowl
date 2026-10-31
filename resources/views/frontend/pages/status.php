<?php
/**
 * Single status post detail page.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $status
 * @var list<array<string, mixed>> $comments
 * @var array<string, mixed> $home
 */
$author = is_array($status['author'] ?? null) ? $status['author'] : [];
$stats = is_array($status['stats'] ?? null) ? $status['stats'] : [];
$bookCard = is_array($status['bookCard'] ?? null) ? $status['bookCard'] : null;
$images = is_array($status['images'] ?? null) ? $status['images'] : [];
$isLiked = !empty($stats['isLiked']);
$isSaved = !empty($stats['isSaved']);
$currentUser = $home['currentUser'] ?? ['id' => '', 'name' => 'Bạn', 'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150'];
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">

        <!-- LEFT COLUMN -->
        <?= $view->partial('sidebar-left', ['home' => $home]) ?>

        <!-- MIDDLE COLUMN -->
        <main class="col-span-1 lg:col-span-6 xl:col-span-6 space-y-4">
            <!-- Back to Feed Navigation -->
            <div class="flex items-center justify-between">
                <a href="/"
                   class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-slate-600 hover:text-blue-600 cursor-pointer transition-colors px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs hover:bg-slate-50">
                    <span class="inline-flex"><?= $view->icon('ArrowLeft', 'w-4 h-4') ?></span>
                    <span>Quay lại Bảng tin</span>
                </a>
                <span class="text-xs text-slate-400 font-medium">Chi tiết bài đăng</span>
            </div>

            <!-- STATUS POST CARD -->
            <article class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-2xs space-y-4"
                     data-island="status-detail" data-status-id="<?= $view->e((string) ($status['id'] ?? '')) ?>">
                <!-- Author Header -->
                <div class="flex items-start justify-between">
                    <div class="flex items-center space-x-3">
                        <img src="<?= $view->e($author['avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150') ?>"
                             alt="<?= $view->e($author['name'] ?? 'Độc giả') ?>"
                             class="w-11 h-11 sm:w-12 sm:h-12 rounded-full object-cover border border-slate-200 flex-shrink-0 shadow-2xs">
                        <div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="font-bold text-sm sm:text-base text-slate-900 leading-tight">
                                    <?= $view->e($author['name'] ?? 'Độc giả BookOwl') ?>
                                </h3>
                                <?php if (!empty($author['verified'])): ?>
                                    <span class="inline-flex text-blue-600" title="Đã xác thực">
                                        <?= $view->icon('CheckCircle2', 'w-4 h-4 fill-blue-100 text-blue-600') ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($author['badge'])): ?>
                                    <span class="text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/60 px-2 py-0.5 rounded-full">
                                        <?= $view->e($author['badge']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center space-x-2 text-xs text-slate-400 mt-1">
                                <span><?= $view->e($status['timeAgo'] ?? 'Vừa xong') ?></span>
                                <span>•</span>
                                <span class="capitalize"><?= $view->e($status['type'] ?? 'Trạng thái') ?></span>
                            </div>
                        </div>
                    </div>

                    <button type="button" data-island="save" data-saved="<?= $isSaved ? 'true' : 'false' ?>"
                            class="text-slate-400 hover:text-slate-700 p-2 rounded-xl hover:bg-slate-50 cursor-pointer transition-colors"
                            aria-label="Lưu bài viết">
                        <?= $view->icon('Bookmark', 'w-5 h-5' . ($isSaved ? ' fill-blue-600 text-blue-600' : '')) ?>
                    </button>
                </div>

                <!-- Post Content -->
                <div class="text-sm sm:text-base text-slate-800 leading-relaxed font-normal whitespace-pre-line break-words">
                    <?= $view->e($status['content'] ?? '') ?>
                </div>

                <!-- Embedded Images Gallery (if any) -->
                <?php if (!empty($images)): ?>
                    <div class="grid grid-cols-1 <?= count($images) > 1 ? 'sm:grid-cols-2' : '' ?> gap-2 pt-2">
                        <?php foreach ($images as $img): ?>
                            <div class="rounded-xl overflow-hidden border border-slate-100 bg-slate-100 max-h-96">
                                <img src="<?= $view->e((string) $img) ?>" alt="Hình ảnh đính kèm" loading="lazy"
                                     class="w-full h-full object-cover hover:scale-102 transition-transform duration-300">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Embedded Book Card (if attached) -->
                <?php if ($bookCard !== null): ?>
                    <div class="bg-slate-50/90 rounded-2xl border border-slate-100 p-4 flex items-center space-x-4">
                        <img src="<?= $view->e($bookCard['image'] ?? '') ?>" alt="<?= $view->e($bookCard['title'] ?? '') ?>" loading="lazy"
                             class="w-16 h-22 sm:w-20 sm:h-26 object-cover rounded-xl border border-slate-200 shadow-2xs flex-shrink-0">
                        <div class="space-y-1.5 flex-1 min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 bg-blue-100/60 px-2 py-0.5 rounded">Sách đính kèm</span>
                            <h4 class="font-bold text-sm sm:text-base text-slate-900 leading-snug truncate">
                                <?= $view->e($bookCard['title'] ?? '') ?>
                            </h4>
                            <p class="text-xs text-slate-500 font-medium">Tác giả: <?= $view->e($bookCard['author'] ?? '') ?></p>
                            <p class="text-xs sm:text-sm font-black text-rose-600">
                                <?= number_format((int) ($bookCard['price'] ?? 0), 0, ',', '.') ?>đ
                            </p>
                            <button type="button" data-island="toast" data-toast="Đặt mua thành công sách: <?= $view->e($bookCard['title'] ?? '') ?>"
                                    class="mt-1 px-4 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg transition-all cursor-pointer shadow-xs">
                                Mua ngay
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Post Metrics & Action Bar -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">
                    <div class="flex items-center space-x-5 sm:space-x-7">
                        <button type="button" data-island="like"
                                data-liked="<?= $isLiked ? 'true' : 'false' ?>"
                                data-count="<?= (int) ($stats['likes'] ?? 0) ?>"
                                class="flex items-center space-x-1.5 cursor-pointer transition-colors <?= $isLiked ? 'text-rose-600 font-bold' : 'hover:text-rose-500' ?>"
                                data-on="text-rose-600 font-bold" data-off="hover:text-rose-500" aria-label="Thích bài viết">
                            <span class="inline-flex"><?= $view->icon('Heart', 'w-4 h-4' . ($isLiked ? ' fill-rose-600' : '')) ?></span>
                            <span data-like-count><?= (int) ($stats['likes'] ?? 0) ?></span>
                        </button>

                        <div class="flex items-center space-x-1.5 text-slate-600">
                            <span class="inline-flex"><?= $view->icon('MessageCircle', 'w-4 h-4') ?></span>
                            <span data-status-comment-count><?= count($comments) ?></span>
                        </div>

                        <button type="button" data-island="share" data-toast="Đã sao chép liên kết bài viết!"
                                class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors"
                                aria-label="Chia sẻ bài viết">
                            <span class="inline-flex"><?= $view->icon('Share2', 'w-4 h-4') ?></span>
                            <span><?= (int) ($stats['shares'] ?? 0) ?></span>
                        </button>
                    </div>

                    <button type="button" data-island="save" data-saved="<?= $isSaved ? 'true' : 'false' ?>" data-with-label="1"
                            class="flex items-center space-x-1.5 cursor-pointer transition-colors <?= $isSaved ? 'text-blue-600 font-bold' : 'hover:text-blue-600' ?>"
                            data-on="text-blue-600 font-bold" data-off="hover:text-blue-600">
                        <span class="inline-flex"><?= $view->icon('Bookmark', 'w-4 h-4' . ($isSaved ? ' fill-blue-600 text-blue-600' : '')) ?></span>
                        <span data-save-label>Lưu bài viết</span>
                    </button>
                </div>
            </article>

            <!-- COMMENTS & DISCUSSIONS SECTION (Powered by islands.js & GraphQL) -->
            <section class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-2xs space-y-5"
                     data-island="status-comments" data-status-id="<?= $view->e((string) ($status['id'] ?? '')) ?>">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h4 class="font-bold text-sm sm:text-base text-slate-900 flex items-center gap-2">
                        <span>Bình luận & Thảo luận</span>
                        <span class="text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full font-bold" data-status-comment-badge>
                            <?= count($comments) ?>
                        </span>
                    </h4>

                    <button type="button" data-status-action="reload"
                            class="text-xs text-blue-600 hover:text-blue-700 font-semibold cursor-pointer flex items-center gap-1 hover:underline">
                        <span>Tải lại (GraphQL)</span>
                    </button>
                </div>

                <!-- Comment Input Form -->
                <form data-status-form="comment" class="flex items-start space-x-3">
                    <img src="<?= $view->e($currentUser['avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150') ?>"
                         alt="<?= $view->e($currentUser['name'] ?? 'Bạn') ?>"
                         class="w-9 h-9 rounded-full object-cover border border-slate-200 flex-shrink-0">
                    <div class="flex-1 space-y-2">
                        <textarea name="comment" rows="2" required placeholder="Viết cảm nghĩ hoặc thảo luận cùng độc giả..."
                                  class="w-full text-xs sm:text-sm bg-slate-50 focus:bg-white border border-slate-200 focus:border-blue-500 rounded-xl p-3 outline-none resize-none transition-colors"></textarea>
                        <div class="flex justify-end">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs active:scale-95 transition-all cursor-pointer">
                                <span>Gửi bình luận</span>
                                <span class="inline-flex"><?= $view->icon('Send', 'w-3.5 h-3.5') ?></span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Comment List -->
                <div class="space-y-3 pt-2" data-status-comment-list>
                    <?php if (empty($comments)): ?>
                        <div class="text-center py-6 text-slate-400 text-xs sm:text-sm" data-status-empty>
                            Chưa có bình luận nào. Hãy là người đầu tiên chia sẻ cảm nghĩ!
                        </div>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <?php $cmtAuthor = is_array($comment['author'] ?? null) ? $comment['author'] : []; ?>
                            <div class="flex items-start space-x-3 p-3 rounded-xl bg-slate-50/70 border border-slate-100">
                                <img src="<?= $view->e($cmtAuthor['avatar'] ?? 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150') ?>"
                                     alt="<?= $view->e($cmtAuthor['name'] ?? 'Bạn đọc') ?>"
                                     class="w-8 h-8 rounded-full object-cover border border-slate-200 flex-shrink-0">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between mb-1">
                                        <h5 class="font-bold text-xs text-slate-900 truncate">
                                            <?= $view->e($cmtAuthor['name'] ?? 'Bạn đọc') ?>
                                        </h5>
                                        <span class="text-[10px] text-slate-400">
                                            <?= $view->e($comment['timeAgo'] ?? '') ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">
                                        <?= $view->e($comment['content'] ?? '') ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>

        <!-- RIGHT COLUMN -->
        <?= $view->partial('sidebar-right', ['home' => $home]) ?>

    </div>
</div>

