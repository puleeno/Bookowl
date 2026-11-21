<?php
/**
 * Feed format: Sách bán lại — 3-card grid, same shell as feed-books.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$books = $books ?? ($post['books'] ?? []);
$stars = [1, 2, 3, 4, 5];
$title = $title ?? ($post['title'] ?? 'Sách bán lại');
?>
<div class="space-y-3 pt-1">
    <h2 class="text-lg font-black text-slate-900 tracking-tight"><?= $view->e($title) ?></h2>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5">
        <?php foreach ($books as $book): ?>
            <?php
            $slug = (string) ($book['slug'] ?? '');
            $token = (string) ($book['token'] ?? '');
            $href = $slug !== '' ? '/books/' . $slug . ($token !== '' ? '?variation_id=' . rawurlencode($token) : '') : '';
            $coverClass = 'w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0';
            ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-emerald-300 transition-colors">
                <?php if ($href !== ''): ?>
                    <a href="<?= $view->e($href) ?>" class="<?= $coverClass ?> block">
                        <img src="<?= $view->e($book['image']) ?>" alt="<?= $view->e($book['title']) ?>" loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </a>
                <?php else: ?>
                    <div class="<?= $coverClass ?>">
                        <img src="<?= $view->e($book['image']) ?>" alt="<?= $view->e($book['title']) ?>" loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </div>
                <?php endif; ?>

                <div class="flex-1 flex flex-col justify-between min-w-0">
                    <div class="space-y-1">
                        <h4 class="font-bold text-sm text-slate-900 leading-tight truncate">
                            <?php if ($href !== ''): ?>
                                <a href="<?= $view->e($href) ?>" class="hover:text-emerald-600 transition-colors"><?= $view->e($book['title']) ?></a>
                            <?php else: ?>
                                <?= $view->e($book['title']) ?>
                            <?php endif; ?>
                        </h4>
                        <p class="text-xs text-slate-500 font-medium"><?= $view->e($book['author']) ?></p>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold">Đã qua sử dụng</span>
                            <?php if (!empty($book['token'])): ?>
                                <span class="text-[10px] text-slate-400 font-mono">#<?= $view->e(substr((string) $book['token'], 0, 8)) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="flex text-amber-400 text-xs">
                            <?php foreach ($stars as $i): ?>
                                <?= $view->icon('Star', 'w-3 h-3 fill-amber-400 text-amber-400') ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <span class="font-bold text-emerald-600 text-sm tabular-nums"><?= number_format((int) $book['price'], 0, ',', '.') ?>đ</span>
                        <button type="button" data-island="toast" data-toast="Mua ngay: <?= $view->e($book['title']) ?>"
                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer">
                            Mua ngay
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>