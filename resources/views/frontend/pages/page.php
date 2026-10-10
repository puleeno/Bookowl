<?php
/**
 * Static page (page / page-no-title templates).
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $post
 * @var array<string, mixed> $home
 */
$title = (string) ($post['post_title'] ?? ($post['title'] ?? ''));
$content = (string) ($post['post_content'] ?? ($post['content'] ?? ''));
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-3xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 space-y-4">
        <article class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-7 shadow-2xs space-y-5">
            <?php if ($title !== ''): ?>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                    <?= $view->e($title) ?>
                </h1>
            <?php endif; ?>

            <div class="prose prose-slate max-w-none text-sm sm:text-base text-slate-800 leading-relaxed space-y-4">
                <?php if (trim($content) !== ''): ?>
                    <?= $content ?>
                <?php else: ?>
                    <p>Nội dung trang đang được cập nhật.</p>
                    <p><a href="/" class="text-blue-600 font-semibold hover:underline">Về trang chủ</a></p>
                <?php endif; ?>
            </div>
        </article>
    </div>
</div>
