<?php
/**
 * Category browse page — /the-loai/{slug}.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var string $code   BISAC code
 * @var string $label  Vietnamese label
 * @var list<array{id: int, slug: string, title: string, author: string, image: string, price: int}> $books
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var array<string, mixed> $home
 */
$slug = \App\Support\Bisac::slug($code);
$pageLink = static function (int $target) use ($slug): string {
    return $target <= 1 ? '/the-loai/' . $slug : '/the-loai/' . $slug . '?page=' . $target;
};
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-5xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-4">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium flex-wrap">
            <a href="/" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-bold"><?= $view->e($label) ?></span>
        </nav>

        <!-- Page header -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-1">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight"><?= $view->e($label) ?></h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                <?= (int) $total > 0
                    ? 'Có ' . (int) $total . ' cuốn sách thuộc thể loại này.'
                    : 'Chưa có sách trong thể loại này.' ?>
            </p>
        </div>

        <?php if ($books === []): ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-8 sm:p-10 text-center space-y-4 shadow-2xs">
                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                    <?= $view->icon('BookOpen', 'w-8 h-8') ?>
                </div>
                <div class="space-y-2">
                    <h2 class="text-xl font-black text-slate-900 tracking-tight">Chưa có sách</h2>
                    <p class="text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                        Thể loại này hiện chưa có sách. Hãy quay lại sau hoặc khám phá thể loại khác.
                    </p>
                </div>
                <a href="/" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-bold bg-blue-600 text-white hover:bg-blue-700 transition-colors">
                    <?= $view->icon('Home', 'w-4 h-4') ?>
                    <span>Về trang chủ</span>
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-3.5">
                <?php foreach ($books as $book): ?>
                    <?php
                    $href = (string) ($book['slug'] ?? '') !== '' ? '/books/' . $book['slug'] : '';
                    $coverClass = 'w-full aspect-[3/4] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0';
                    ?>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex flex-col gap-2 group hover:border-blue-300 transition-colors">
                        <?php if ($href !== ''): ?>
                            <a href="<?= $view->e($href) ?>" class="<?= $coverClass ?> block">
                                <img src="<?= $view->e($book['image']) ?>" alt="<?= $view->e($book['title']) ?>" loading="lazy"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </a>
                        <?php else: ?>
                            <div class="<?= $coverClass ?>">
                                <img src="<?= $view->e($book['image']) ?>" alt="<?= $view->e($book['title']) ?>" loading="lazy"
                                     class="w-full h-full object-cover">
                            </div>
                        <?php endif; ?>

                        <div class="flex-1 flex flex-col justify-between min-w-0">
                            <div class="space-y-1">
                                <h4 class="font-bold text-sm text-slate-900 leading-snug line-clamp-2">
                                    <?php if ($href !== ''): ?>
                                        <a href="<?= $view->e($href) ?>" class="hover:text-blue-600 transition-colors"><?= $view->e($book['title']) ?></a>
                                    <?php else: ?>
                                        <?= $view->e($book['title']) ?>
                                    <?php endif; ?>
                                </h4>
                                <p class="text-xs text-slate-500 font-medium truncate"><?= $view->e($book['author']) ?></p>
                            </div>
                            <?php if ((int) $book['price'] > 0): ?>
                                <span class="font-bold text-blue-600 text-sm tabular-nums">
                                    <?= number_format((int) $book['price'], 0, ',', '.') ?>đ
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1): ?>
                <div class="flex items-center justify-center gap-1.5 pt-2">
                    <?php if ($page > 1): ?>
                        <a href="<?= $view->e($pageLink($page - 1)) ?>"
                           class="px-3 py-1.5 rounded-full text-xs font-bold bg-white text-slate-600 border border-slate-200 hover:border-blue-300 transition-colors">
                            ‹ Trước
                        </a>
                    <?php endif; ?>
                    <span class="text-xs text-slate-500 font-medium px-2">
                        Trang <?= (int) $page ?> / <?= (int) $pages ?>
                    </span>
                    <?php if ($page < $pages): ?>
                        <a href="<?= $view->e($pageLink($page + 1)) ?>"
                           class="px-3 py-1.5 rounded-full text-xs font-bold bg-white text-slate-600 border border-slate-200 hover:border-blue-300 transition-colors">
                            Sau ›
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>