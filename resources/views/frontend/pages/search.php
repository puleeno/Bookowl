<?php
/**
 * Search results page.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var string $query
 * @var list<array<string, mixed>> $results
 * @var array<string, mixed> $home
 */
$stars = [1, 2, 3, 4, 5];
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-3xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 space-y-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                <?= $query !== '' ? 'Kết quả cho "' . $view->e($query) . '"' : 'Tìm kiếm sách' ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                <?= count($results) ?> kết quả
            </p>
        </div>

        <!-- Search form (island-enhanced, works as plain GET without JS) -->
        <form data-island="search" action="/search" method="get" role="search"
              class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 shadow-2xs flex items-center gap-2">
            <span class="text-slate-400 flex-shrink-0 inline-flex pl-1"><?= $view->icon('Search', 'w-4 h-4') ?></span>
            <input type="search" name="q" value="<?= $view->e($query) ?>"
                   placeholder="Tìm sách, tác giả, ISBN..."
                   class="flex-1 bg-transparent text-sm text-slate-800 placeholder-slate-400 focus:outline-hidden py-1"
                   aria-label="Tìm kiếm">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer">
                Tìm
            </button>
        </form>

        <?php if ($results === []): ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-8 shadow-2xs text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                    <?= $view->icon('Search', 'w-6 h-6') ?>
                </div>
                <p class="font-bold text-sm text-slate-900">Không tìm thấy kết quả nào</p>
                <p class="text-xs text-slate-500">Thử từ khóa khác hoặc khám phá feed trang chủ.</p>
                <a href="/" class="inline-block px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all">
                    Về trang chủ
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($results as $result): ?>
                    <?php
                    $author = is_array($result['author'] ?? null) ? $result['author'] : [];
                    $bookCard = is_array($result['bookCard'] ?? null) ? $result['bookCard'] : null;
                    ?>
                    <article class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-3">
                        <div class="flex items-center space-x-3">
                            <img src="<?= $view->e($author['avatar'] ?? '') ?>" alt="<?= $view->e($author['name'] ?? '') ?>" loading="lazy"
                                 class="w-10 h-10 rounded-full object-cover border border-slate-200">
                            <div>
                                <h4 class="font-bold text-sm text-slate-900 leading-tight"><?= $view->e($author['name'] ?? '') ?></h4>
                                <p class="text-[11px] text-slate-400 mt-0.5"><?= $view->e($result['timeAgo'] ?? '') ?></p>
                            </div>
                        </div>

                        <p class="text-sm text-slate-800 leading-relaxed font-normal">
                            <?= $view->e($result['content'] ?? '') ?>
                        </p>

                        <?php if ($bookCard !== null): ?>
                            <div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-4">
                                <img src="<?= $view->e($bookCard['image'] ?? '') ?>" alt="<?= $view->e($bookCard['title'] ?? '') ?>" loading="lazy"
                                     class="w-16 h-20 object-cover rounded-xl border border-slate-200 shadow-2xs flex-shrink-0">
                                <div class="space-y-1 flex-1 min-w-0">
                                    <h5 class="font-bold text-sm text-slate-900 leading-snug truncate"><?= $view->e($bookCard['title'] ?? '') ?></h5>
                                    <p class="text-xs text-slate-500 font-medium"><?= $view->e($bookCard['author'] ?? '') ?></p>
                                    <p class="text-xs font-bold text-rose-600"><?= number_format((int) ($bookCard['price'] ?? 0), 0, ',', '.') ?>đ</p>
                                    <div class="flex text-amber-400 text-xs pt-0.5">
                                        <?php foreach ($stars as $i): ?>
                                            <?= $view->icon('Star', 'w-3 h-3 fill-amber-400 text-amber-400') ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
