<?php
/**
 * Mobile bottom navigation ported from bookowl-nest BottomNav.tsx.
 * Active-tab switching = CSR island (data-island="group-toggle").
 *
 * @var \App\Services\Frontend\BookowlView $view
 */
$navItems = [
    ['id' => 'home', 'label' => 'Trang chủ', 'icon' => 'Home'],
    ['id' => 'reviews', 'label' => 'Review', 'icon' => 'BookOpen'],
    ['id' => 'auction', 'label' => 'Đấu giá', 'icon' => 'Gavel', 'badgeText' => 'HOT'],
    ['id' => 'store', 'label' => 'Cửa hàng', 'icon' => 'ShoppingBag', 'badge' => '2'],
    ['id' => 'messages', 'label' => 'Tin nhắn', 'icon' => 'MessageSquare', 'badge' => '3'],
    ['id' => 'profile', 'label' => 'Cá nhân', 'icon' => 'User'],
];
?>
<nav class="md:hidden fixed bottom-0 left-0 right-0 w-full z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 pt-1.5 pb-2 px-1 flex items-center justify-around shadow-xl shadow-slate-900/10">
    <?php foreach ($navItems as $item): ?>
        <?php $isActive = ($item['id'] === 'home'); ?>
        <button type="button" data-island="group-toggle" data-group="bottom-nav"
                data-state="<?= $isActive ? 'on' : 'off' ?>"
                data-on="text-blue-600 font-bold bg-blue-50/70"
                data-off="text-slate-500 hover:text-slate-900 hover:bg-slate-50"
                class="flex-1 min-h-[48px] flex flex-col items-center justify-center py-1 px-1 rounded-xl transition-all cursor-pointer relative active:scale-95 <?= $isActive ? 'text-blue-600 font-bold bg-blue-50/70' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' ?>"
                id="bottom-nav-<?= $view->e($item['id']) ?>">
            <div class="relative">
                <span class="inline-flex <?= $isActive ? 'stroke-[2.5] stroke-blue-600 scale-110' : 'stroke-[1.8]' ?>"
                      data-on="stroke-[2.5] stroke-blue-600 scale-110" data-off="stroke-[1.8]"
                      data-island="group-toggle-child">
                    <?= $view->icon($item['icon'], 'w-5 h-5 transition-transform') ?>
                </span>
                <?php if (isset($item['badge'])): ?>
                    <span class="absolute -top-1 -right-2 bg-rose-500 text-white text-[9px] font-bold px-1 py-0.2 rounded-full border border-white shadow-2xs">
                        <?= $view->e($item['badge']) ?>
                    </span>
                <?php endif; ?>
                <?php if (isset($item['badgeText'])): ?>
                    <span class="absolute -top-1.5 -right-3.5 bg-gradient-to-r from-amber-500 to-rose-500 text-white text-[8px] font-extrabold px-1 py-0.1 rounded-full animate-pulse border border-white shadow-2xs">
                        <?= $view->e($item['badgeText']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <span class="text-[10px] mt-1 tracking-tight whitespace-nowrap <?= $isActive ? 'font-black text-blue-600' : 'font-medium' ?>"
                  data-on="font-black text-blue-600" data-off="font-medium"
                  data-island="group-toggle-child">
                <?= $view->e($item['label']) ?>
            </span>
        </button>
    <?php endforeach; ?>
</nav>
