<?php
/**
 * Quote banner from HomeView.tsx.
 * Supports nullable book reference: when quote references a book,
 * links to the book data and renders an embedded book preview card.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed>|null $post
 */
$quote = !empty($post['content']) ? $post['content'] : '"Đọc sách hay cũng giống như trò chuyện với những bộ óc tinh túy nhất của những thế kỷ đã trôi qua."';
$author = $post['payload']['quote_author'] ?? ($post['quote_author'] ?? 'Descartes');
$book = $post['book'] ?? ($post['bookCard'] ?? null);
?>
<div class="bg-blue-600 rounded-2xl p-5 sm:p-6 text-white shadow-sm space-y-4">
    <div class="space-y-3">
        <div class="flex items-start justify-between gap-4">
            <span class="inline-flex text-blue-200/80 -mt-1">
                <?= $view->icon('Quote', 'w-7 h-7 fill-current opacity-70') ?>
            </span>
        </div>

        <p class="text-base sm:text-lg font-medium italic leading-relaxed text-blue-50">
            <?= $view->e($quote) ?>
        </p>

        <p class="text-right text-xs sm:text-sm font-semibold text-blue-200">- <?= $view->e($author) ?></p>
    </div>

    <?php if ($book !== null && !empty($book['title'])): ?>
        <!-- Referenced Book Card (rendered when quote references a book) -->
        <div class="pt-3 border-t border-blue-500/50">
            <div class="flex items-center justify-between text-[11px] text-blue-200 font-semibold mb-2">
                <span class="flex items-center gap-1.5 uppercase tracking-wider text-[10px] text-blue-200/90 font-bold">
                    <?= $view->icon('BookOpen', 'w-3.5 h-3.5 text-cyan-300') ?>
                    Trích từ sách
                </span>
                <?php if (!empty($book['page'])): ?>
                    <span class="text-blue-100 font-mono text-[11px] bg-blue-700/70 px-2 py-0.5 rounded-md border border-blue-400/30">
                        <?= $view->e($book['page']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="bg-blue-950/40 hover:bg-blue-950/60 transition-colors border border-white/15 rounded-xl p-3 flex items-center justify-between gap-3 group">
                <a href="<?= !empty($book['url']) ? $view->e($book['url']) : '#book' ?>"
                   class="flex items-center space-x-3 min-w-0 flex-1">
                    <?php if (!empty($book['image'])): ?>
                        <img src="<?= $view->e($book['image']) ?>" alt="<?= $view->e($book['title']) ?>" loading="lazy"
                             class="w-12 h-16 sm:w-14 sm:h-18 object-cover rounded-lg shadow-md border border-white/20 flex-shrink-0 group-hover:scale-105 transition-transform duration-300">
                    <?php else: ?>
                        <div class="w-12 h-16 sm:w-14 sm:h-18 rounded-lg bg-blue-800/80 border border-white/20 flex items-center justify-center flex-shrink-0 text-cyan-200">
                            <?= $view->icon('BookOpen', 'w-6 h-6') ?>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-1 min-w-0 flex-1">
                        <h5 class="font-bold text-sm text-white leading-snug group-hover:text-cyan-200 transition-colors truncate">
                            <?= $view->e($book['title']) ?>
                        </h5>
                        <p class="text-xs text-blue-200 font-medium truncate">
                            <?= $view->e($book['author'] ?: $author) ?>
                        </p>
                        <?php if (!empty($book['price'])): ?>
                            <p class="text-xs font-bold text-cyan-300 tabular-nums">
                                <?= number_format((int) $book['price'], 0, ',', '.') ?>đ
                            </p>
                        <?php endif; ?>
                    </div>
                </a>

                <div class="flex-shrink-0">
                    <button type="button" data-island="toast" data-toast="Khám phá sách: <?= $view->e($book['title']) ?>"
                            class="px-3 py-1.5 bg-white text-blue-700 hover:bg-cyan-50 active:scale-95 text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer whitespace-nowrap">
                        Xem Sách
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

