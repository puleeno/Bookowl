<?php
/**
 * Left sidebar ported from HomeView.tsx left column (nav, categories, trending).
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$categories = $home['categories'];
$hashtags = $home['hashtags'];
$feed = (string) ($home['feed'] ?? 'all');
$navItems = [
    ['id' => 'home', 'label' => 'Trang chủ', 'icon' => 'Home', 'active' => $feed !== 'following', 'href' => '/'],
    ['id' => 'explore', 'label' => 'Khám phá', 'icon' => 'Compass', 'active' => false, 'href' => '/explore'],
    ['id' => 'bookshelf', 'label' => 'Tủ sách của tôi', 'icon' => 'Library', 'active' => false, 'href' => '/bookshelf'],
    ['id' => 'orders', 'label' => 'Đơn hàng', 'icon' => 'ShoppingBag', 'active' => false, 'href' => '/orders'],
    ['id' => 'following', 'label' => 'Theo dõi', 'icon' => 'Users', 'active' => $feed === 'following', 'href' => '/?feed=following'],
    ['id' => 'collections', 'label' => 'Bộ sưu tập', 'icon' => 'FolderHeart', 'active' => false, 'href' => '/collections'],
];
?>
<aside class="hidden lg:block lg:col-span-3 xl:col-span-3 space-y-4 pr-1 sticky top-20">
    <!-- Main Navigation List -->
    <nav class="space-y-1">
        <?php foreach ($navItems as $item): ?>
            <?php
            $href = (string) ($item['href'] ?? '');
            $classes = 'w-full flex items-center space-x-3 px-4 py-3 rounded-xl '
                . ($item['active'] ? 'font-bold' : 'font-medium')
                . ' text-sm transition-all cursor-pointer '
                . ($item['active'] ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100');
            ?>
            <?php if ($href !== ''): ?>
                <a href="<?= $view->e($href) ?>" class="<?= $classes ?>">
                    <span class="flex-shrink-0 inline-flex"><?= $view->icon($item['icon'], 'w-5 h-5 flex-shrink-0') ?></span>
                    <span><?= $view->e($item['label']) ?></span>
                </a>
            <?php else: ?>
                <button type="button" data-island="group-toggle" data-group="sidebar-nav"
                        data-state="<?= $item['active'] ? 'on' : 'off' ?>"
                        data-on="bg-blue-600 text-white shadow-xs font-bold"
                        data-off="text-slate-600 hover:text-slate-900 hover:bg-slate-100 font-medium"
                        class="<?= $classes ?>">
                    <span class="flex-shrink-0 inline-flex"><?= $view->icon($item['icon'], 'w-5 h-5 flex-shrink-0') ?></span>
                    <span><?= $view->e($item['label']) ?></span>
                </button>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <!-- Section: Thể loại phổ biến -->
    <div class="pt-2">
        <h3 class="text-sm font-bold text-slate-900 mb-3 px-4">Thể loại phổ biến</h3>
        <div class="space-y-1">
            <?php foreach ($categories as $cat): ?>
                <?php
                $catUrl = is_array($cat) ? (string) ($cat['url'] ?? '') : '';
                $catLabel = is_array($cat) ? (string) ($cat['label'] ?? '') : (string) $cat;
                ?>
                <?php if ($catUrl !== '' && $catLabel !== ''): ?>
                    <a href="<?= $view->e($catUrl) ?>"
                       class="block w-full text-left px-4 py-2 rounded-xl text-sm transition-colors cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-slate-50">
                        <?= $view->e($catLabel) ?>
                    </a>
                <?php elseif ($catLabel !== ''): ?>
                    <button type="button" data-island="group-toggle" data-group="sidebar-category"
                            data-state="off"
                            data-on="text-blue-600 font-bold bg-blue-50"
                            data-off="text-slate-600 hover:text-slate-900 hover:bg-slate-50"
                            class="w-full text-left px-4 py-2 rounded-xl text-sm transition-colors cursor-pointer text-slate-600 hover:text-slate-900 hover:bg-slate-50">
                        <?= $view->e($catLabel) ?>
                    </button>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Section: Trending -->
    <div class="pt-2">
        <h3 class="text-sm font-bold text-slate-900 mb-3 px-4">Trending</h3>
        <div class="space-y-2 px-4">
            <?php foreach ($hashtags as $tag): ?>
                <div data-island="toast" data-toast="Đang xem #<?= $view->e(ltrim($tag, '#')) ?>"
                     class="text-sm font-medium text-slate-700 hover:text-blue-600 cursor-pointer transition-colors flex items-center space-x-1">
                    <span class="text-blue-600 font-bold">#</span>
                    <span><?= $view->e(ltrim($tag, '#')) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</aside>
