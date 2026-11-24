<?php
/**
 * Author profile page — /author/{id}.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $author
 * @var array<string, mixed> $home
 */
$authorName = (string) ($author['name'] ?? 'Độc giả');
$authorAvatar = (string) ($author['avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150');
$authorId = (string) ($author['id'] ?? '');
$authorBadge = (string) ($author['badge'] ?? '');
$authorVerified = !empty($author['verified']);
?>
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs">
        <div class="flex flex-col items-center text-center space-y-4">
            <img src="<?= $view->e($authorAvatar) ?>"
                 alt="<?= $view->e($authorName) ?>"
                 loading="lazy"
                 class="w-24 h-24 rounded-full object-cover border-4 border-slate-100 shadow-xs">
            <div class="space-y-1.5">
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 leading-tight">
                    <?= $view->e($authorName) ?>
                    <?php if ($authorVerified): ?>
                        <span class="inline-flex text-blue-600 align-middle ml-1">
                            <?= $view->icon('CheckCircle2', 'w-5 h-5 fill-blue-100 text-blue-600') ?>
                        </span>
                    <?php endif; ?>
                </h1>
                <?php if ($authorBadge !== ''): ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200">
                        <?= $view->icon('BadgeCheck', 'w-3.5 h-3.5') ?>
                        <?= $view->e($authorBadge) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-6 pt-6 border-t border-slate-100 text-center">
            <p class="text-sm text-slate-500 font-medium">
                Trang của tác giả này hiện chỉ hiển thị thông tin cơ bản.
            </p>
        </div>
    </div>
</div>