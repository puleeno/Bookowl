<?php
/**
 * Right sidebar widgets ported from HomeView.tsx right column:
 * Pomodoro timer (island), Sách đang hot, Sự kiện sắp diễn ra.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$hotBooks = $home['hotBooks'];
$events = $home['events'];
?>
<aside class="hidden lg:block lg:col-span-3 xl:col-span-3 space-y-4 sticky top-20 pl-1">
    <!-- WIDGET 1: Pomodoro Timer -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-3.5 shadow-2xs">
        <h3 class="font-bold text-xs text-slate-900 uppercase tracking-wider">Pomodoro Timer</h3>

        <div class="text-center py-2 space-y-3" data-island="pomodoro" data-seconds="1500" data-running="false">
            <span class="text-4xl font-black text-slate-900 tracking-tight tabular-nums block" data-pomodoro-display>25:00</span>

            <!-- Controls: Play, Pause, Reset -->
            <div class="flex items-center justify-center space-x-2 pt-1">
                <button type="button" data-pomodoro-action="start"
                        class="w-8 h-8 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-2xs flex items-center justify-center transition-all cursor-pointer"
                        title="Bắt đầu đếm giờ" aria-label="Bắt đầu đếm giờ">
                    <span class="inline-flex ml-0.5"><?= $view->icon('Play', 'w-3.5 h-3.5 fill-white') ?></span>
                </button>

                <button type="button" data-pomodoro-action="pause"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-all cursor-pointer shadow-2xs border border-slate-200"
                        title="Tạm dừng" aria-label="Tạm dừng">
                    <span class="inline-flex"><?= $view->icon('Pause', 'w-3.5 h-3.5 fill-slate-700') ?></span>
                </button>

                <button type="button" data-pomodoro-action="reset"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-all cursor-pointer shadow-2xs border border-slate-200"
                        title="Đặt lại 25 phút" aria-label="Đặt lại 25 phút">
                    <span class="inline-flex"><?= $view->icon('RotateCcw', 'w-3.5 h-3.5') ?></span>
                </button>
            </div>
        </div>

        <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600 font-medium">
            <span class="flex items-center gap-1.5">
                <?= $view->icon('Clock', 'w-3.5 h-3.5 text-slate-400') ?> Hôm nay
            </span>
            <?php
            // Calculate reading time from stats if available
            $readingValue = '';
            foreach (($home['stats'] ?? []) as $stat) {
                if (isset($stat['label']) && $stat['label'] === 'Đang đọc') {
                    $readingValue = (string) ($stat['value'] ?? '');
                    break;
                }
            }
            ?>
            <span class="font-bold text-slate-800">
                <?= $readingValue !== '' ? $view->e($readingValue) : '—' ?>
            </span>
        </div>
    </div>

    <!-- WIDGET 2: Sách đang hot -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
        <h3 class="font-bold text-xs text-slate-900 uppercase tracking-wider">Sách đang hot</h3>
        <div class="space-y-2.5">
            <?php foreach ($hotBooks as $book): ?>
                <?php $bookUrl = (string) ($book['url'] ?? ''); ?>
                <?php if ($bookUrl !== ''): ?>
                    <a href="<?= $view->e($bookUrl) ?>"
                       class="flex items-center space-x-3 cursor-pointer group hover:bg-slate-50 p-1.5 rounded-xl transition-colors border border-transparent hover:border-slate-100">
                        <img src="<?= $view->e($book['image']) ?>" alt="<?= $view->e($book['title']) ?>" loading="lazy"
                             class="w-10 h-14 object-cover rounded-lg border border-slate-200 shadow-2xs flex-shrink-0 group-hover:scale-105 transition-transform">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <h4 class="font-bold text-xs text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                                <?= $view->e($book['title']) ?>
                            </h4>
                            <p class="text-[11px] text-slate-500 truncate"><?= $view->e($book['author']) ?></p>
                            <?php if ((int) $book['price'] > 0): ?>
                                <p class="text-xs font-bold text-blue-600 tabular-nums">
                                    <?= number_format((int) $book['price'], 0, ',', '.') ?>đ
                                </p>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php else: ?>
                    <div data-island="toast" data-toast="Xem chi tiết: <?= $view->e($book['title']) ?>"
                         class="flex items-center space-x-3 cursor-pointer group hover:bg-slate-50 p-1.5 rounded-xl transition-colors border border-transparent hover:border-slate-100">
                        <img src="<?= $view->e($book['image']) ?>" alt="<?= $view->e($book['title']) ?>" loading="lazy"
                             class="w-10 h-14 object-cover rounded-lg border border-slate-200 shadow-2xs flex-shrink-0 group-hover:scale-105 transition-transform">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <h4 class="font-bold text-xs text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                                <?= $view->e($book['title']) ?>
                            </h4>
                            <p class="text-[11px] text-slate-500 truncate"><?= $view->e($book['author']) ?></p>
                            <?php if ((int) $book['price'] > 0): ?>
                                <p class="text-xs font-bold text-blue-600 tabular-nums">
                                    <?= number_format((int) $book['price'], 0, ',', '.') ?>đ
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- WIDGET 3: Sự kiện sắp diễn ra -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
        <h3 class="font-bold text-xs text-slate-900 uppercase tracking-wider">Sự kiện sắp diễn ra</h3>
        <div class="space-y-2.5">
            <?php foreach ($events as $event): ?>
                <div data-island="toast" data-toast="Sự kiện: <?= $view->e($event['title']) ?>"
                     class="flex items-start space-x-3 cursor-pointer group hover:bg-slate-50 p-1.5 rounded-xl transition-colors border border-transparent hover:border-slate-100">
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <?= $view->icon('Calendar', 'w-3.5 h-3.5') ?>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 class="font-bold text-xs text-slate-900 group-hover:text-blue-600 transition-colors leading-snug">
                            <?= $view->e($event['title']) ?>
                        </h4>
                        <p class="text-[11px] text-slate-400 mt-0.5"><?= $view->e($event['date']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</aside>
