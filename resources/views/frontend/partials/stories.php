<?php
/**
 * Active users / stories row from HomeView.tsx.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$stories = $home['stories'];
?>
<div class="flex items-center gap-2.5 sm:gap-4 overflow-x-auto no-scrollbar py-2 -mx-1 px-1">
    <?php foreach ($stories as $story): ?>
        <div data-island="toast" data-toast="Xem tin của <?= $view->e($story['name']) ?>"
             class="flex flex-col items-center space-y-1.5 flex-shrink-0 cursor-pointer group">
            <div class="relative p-0.5 rounded-full ring-2 ring-blue-500 hover:scale-105 transition-transform">
                <img src="<?= $view->e($story['avatar']) ?>" alt="<?= $view->e($story['name']) ?>" loading="lazy"
                     class="w-11 h-11 sm:w-12 sm:h-12 rounded-full object-cover">
            </div>
            <span class="text-[10px] sm:text-[11px] font-medium text-slate-700 group-hover:text-blue-600">
                <?= $view->e($story['name']) ?>
            </span>
        </div>
    <?php endforeach; ?>
</div>
