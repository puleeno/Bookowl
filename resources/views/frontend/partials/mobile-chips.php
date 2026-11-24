<?php
/**
 * Mobile category/trending chips from HomeView.tsx (visible when sidebar hidden).
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$categories = $home['categories'];
$hashtags = $home['hashtags'];
?>
<div class="lg:hidden flex items-center gap-1.5 overflow-x-auto no-scrollbar py-1 -mx-1 px-1">
    <button type="button" data-island="group-toggle" data-group="mobile-chips" data-state="on"
            data-on="bg-blue-600 text-white shadow-xs"
            data-off="bg-white text-slate-700 border border-slate-200 hover:bg-slate-100"
            class="px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 active:scale-95 bg-blue-600 text-white shadow-xs">
        Tất cả
    </button>
    <?php foreach ($categories as $cat): ?>
        <?php
        $catUrl = is_array($cat) ? (string) ($cat['url'] ?? '') : '';
        $catLabel = is_array($cat) ? (string) ($cat['label'] ?? '') : (string) $cat;
        $chipClass = 'px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-all flex-shrink-0 active:scale-95';
        ?>
        <?php if ($catUrl !== '' && $catLabel !== ''): ?>
            <a href="<?= $view->e($catUrl) ?>"
               class="<?= $chipClass ?> bg-white text-slate-700 border border-slate-200 hover:bg-slate-100">
                <?= $view->e($catLabel) ?>
            </a>
        <?php elseif ($catLabel !== ''): ?>
            <button type="button" data-island="group-toggle" data-group="mobile-chips" data-state="off"
                    data-on="bg-blue-600 text-white shadow-xs"
                    data-off="bg-white text-slate-700 border border-slate-200 hover:bg-slate-100"
                    class="<?= $chipClass ?> bg-white text-slate-700 border border-slate-200 hover:bg-slate-100">
                <?= $view->e($catLabel) ?>
            </button>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach ($hashtags as $tag): ?>
        <button type="button" data-island="toast" data-toast="Đang xem #<?= $view->e(ltrim($tag, '#')) ?>"
                class="px-2.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all cursor-pointer flex-shrink-0 bg-blue-50/80 text-blue-700 border border-blue-200 hover:bg-blue-100 flex items-center gap-1 active:scale-95">
            <span class="text-blue-500 font-bold">#</span>
            <span><?= $view->e(ltrim($tag, '#')) ?></span>
        </button>
    <?php endforeach; ?>
</div>
