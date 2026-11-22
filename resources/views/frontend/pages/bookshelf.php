<?php
/**
 * Bookshelf page — /bookshelf.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var list<array<string, mixed>> $books
 * @var array{total: int, unrated: int, listed: int, sold: int} $summary
 * @var string $filter Current filter: all|unrated|listed|sold
 * @var int $page
 * @var int $pages
 * @var int $total
 * @var string $flash
 * @var string $flashTone
 * @var array<string, mixed> $home
 */
$money = static fn (int $v): string => number_format($v, 0, ',', '.') . 'đ';

$tabs = [
    ['id' => 'all', 'label' => 'Tất cả', 'icon' => 'List'],
    ['id' => 'unrated', 'label' => 'Chưa đánh giá', 'icon' => 'Star'],
    ['id' => 'listed', 'label' => 'Đang pass', 'icon' => 'Tag'],
    ['id' => 'sold', 'label' => 'Đã bán', 'icon' => 'CheckCircle2'],
];
$summaryCards = [
    ['label' => 'Tổng số sách', 'value' => (int) $summary['total'], 'icon' => 'Library'],
    ['label' => 'Chưa đánh giá', 'value' => (int) $summary['unrated'], 'icon' => 'Star'],
    ['label' => 'Đang pass', 'value' => (int) $summary['listed'], 'icon' => 'Tag'],
    ['label' => 'Đã bán', 'value' => (int) $summary['sold'], 'icon' => 'CheckCircle2'],
];
$statusBadges = [
    'listed' => ['label' => 'Đang pass', 'classes' => 'bg-blue-50 text-blue-700 border-blue-200'],
    'sold' => ['label' => 'Đã bán', 'classes' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
];

// Pagination link that keeps the active filter.
$link = static function (int $target) use ($filter): string {
    $params = [];
    if ($filter !== 'all') {
        $params['filter'] = $filter;
    }
    if ($target > 1) {
        $params['page'] = $target;
    }

    return '/bookshelf' . ($params !== [] ? '?' . http_build_query($params) : '');
};

// Tab link: the "all" tab drops the query string entirely.
$tabLink = static function (string $id): string {
    return $id === 'all' ? '/bookshelf' : '/bookshelf?' . http_build_query(['filter' => $id]);
};
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-5xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-4">

        <!-- Flash banner (static: CSP forbids inline scripts, so no auto-dismiss) -->
        <?php if ($flash !== ''): ?>
            <div class="flex items-center gap-2 px-4 py-3 rounded-2xl border text-sm font-bold <?= $flashTone === 'error' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' ?>">
                <?= $view->icon($flashTone === 'error' ? 'Info' : 'CheckCircle2', 'w-4 h-4 shrink-0') ?>
                <span><?= $view->e($flash) ?></span>
            </div>
        <?php endif; ?>

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium flex-wrap">
            <a href="/" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-bold">Tủ sách</span>
        </nav>

        <!-- Page header -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-1">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Tủ sách của tôi</h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                Mọi cuốn sách bạn mua thành công sẽ tự động lên tủ — cho sao những cuốn đã đọc,
                đặt giá mong muốn và pass lại thật nhanh. Mỗi cuốn có một token sở hữu vĩnh viễn;
                chỉ sách đã có token mới pass được. Khi có người mua, hệ thống BookPress sẽ hiển thị badge “Đã mua”.
            </p>
        </div>

        <!-- Summary cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
            <?php foreach ($summaryCards as $card): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 space-y-1.5 shadow-2xs">
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                        <?= $view->icon($card['icon'], 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
                    </div>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-medium"><?= $view->e($card['label']) ?></p>
                    <p class="text-sm sm:text-base font-black text-slate-900 tabular-nums">
                        <?= (int) $card['value'] ?> cuốn
                    </p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Filter tabs -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <?php foreach ($tabs as $tab): ?>
                <?php $isActive = $tab['id'] === $filter; ?>
                <a href="<?= $view->e($tabLink((string) $tab['id'])) ?>"
                   class="<?= $isActive ? 'bg-blue-600 text-white shadow-xs font-bold' : 'bg-white text-slate-600 border border-slate-200 font-medium hover:border-blue-300' ?> px-3 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors inline-flex items-center gap-1.5">
                    <?= $view->icon($tab['icon'], 'w-3.5 h-3.5') ?>
                    <span><?= $view->e($tab['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($books === []): ?>
            <?php $shelfEmpty = (int) $summary['total'] === 0; ?>
            <!-- Empty state: whole shelf empty vs nothing in this filter -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-8 sm:p-10 text-center space-y-4 shadow-2xs">
                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                    <?= $view->icon('Library', 'w-8 h-8') ?>
                </div>
                <div class="space-y-2">
                    <h2 class="text-xl font-black text-slate-900 tracking-tight">
                        <?php if ($shelfEmpty && empty($loggedIn)): ?>
                            Đăng nhập để xem tủ sách
                        <?php elseif ($shelfEmpty): ?>
                            Tủ sách còn trống
                        <?php else: ?>
                            Không có cuốn nào ở trạng thái này
                        <?php endif; ?>
                    </h2>
                    <p class="text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                        <?php if ($shelfEmpty && empty($loggedIn)): ?>
                            Đăng nhập để xem những cuốn sách bạn đã mua thành công và pass lại nhanh chóng.
                        <?php elseif ($shelfEmpty): ?>
                            Những cuốn sách bạn mua thành công sẽ tự động lên tủ sách của bạn.
                        <?php else: ?>
                            Thử đổi bộ lọc khác để xem những cuốn còn lại.
                        <?php endif; ?>
                    </p>
                </div>
                <a href="<?= $shelfEmpty && empty($loggedIn) ? '/login?redirect=' . urlencode('/bookshelf') : ($shelfEmpty ? '/' : '/bookshelf') ?>"
                   class="inline-flex items-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-xs transition-colors">
                    <?= $view->icon('BookOpen', 'w-4 h-4 mr-2') ?>
                    <?= $shelfEmpty && empty($loggedIn) ? 'Đăng nhập' : ($shelfEmpty ? 'Khám phá sách' : 'Xem tất cả') ?>
                </a>
            </div>
        <?php else: ?>
            <!-- Book cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <?php foreach ($books as $book): ?>
                    <?php
                    $rating = (int) ($book['rating'] ?? 0);
                    $status = (string) ($book['status'] ?? 'owned');
                    $cover = (string) ($book['cover'] ?? '');
                    $key = (string) ($book['key'] ?? '');
                    $badge = $statusBadges[$status] ?? null;
                    $title = (string) ($book['title'] ?? '');
                    $author = (string) ($book['author'] ?? '');
                    $passPrice = max(0, (int) ($book['passPrice'] ?? 0));
                    $token = (string) ($book['token'] ?? '');
                    $hasToken = $token !== '';
                    // Seed the price input with the last desired price (or 0).
                    $priceInput = $passPrice > 0 ? $passPrice : 0;
                    ?>
                    <article class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="w-16 h-24 rounded-lg bg-slate-100 overflow-hidden shrink-0 flex items-center justify-center">
                                <?php if ($cover !== ''): ?>
                                    <img src="<?= $view->e($cover) ?>" alt="<?= $view->e($title) ?>"
                                         class="w-full h-full object-cover" loading="lazy">
                                <?php else: ?>
                                    <?= $view->icon('BookOpen', 'w-6 h-6 text-slate-400') ?>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-bold text-slate-900 line-clamp-2"><?= $view->e($title) ?></p>
                                    <span class="shrink-0 px-2 py-0.5 rounded-full border text-[10px] font-bold whitespace-nowrap bg-amber-50 text-amber-700 border-amber-200">
                                        Đã mua
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 line-clamp-1"><?= $view->e($author !== '' ? $author : 'Đang cập nhật') ?></p>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="text-sm font-black text-rose-600 tabular-nums"><?= $money((int) ($book['price'] ?? 0)) ?></p>
                                    <?php if ($badge !== null): ?>
                                        <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold whitespace-nowrap <?= $badge['classes'] ?>">
                                            <?= $view->e($badge['label']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <!-- Permanent ownership token (minted by the book-tokens daemon) -->
                                <?php if ($hasToken): ?>
                                    <p class="inline-flex items-center gap-1 text-[10px] font-mono text-emerald-600 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-md" title="Token sở hữu vĩnh viễn của cuốn sách">
                                        <?= $view->icon('Hash', 'w-3 h-3') ?>
                                        <?= $view->e(mb_substr($token, 0, 12)) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="inline-flex items-center gap-1 text-[10px] text-slate-500 bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded-md">
                                        <?= $view->icon('Hash', 'w-3 h-3') ?>
                                        Chưa có token
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Rating + pass actions -->
                        <div class="pt-3 border-t border-slate-100 space-y-2">
                            <form method="post" action="/bookshelf/rate" class="flex items-center gap-1.5">
                                <input type="hidden" name="book" value="<?= $view->e($key) ?>">
                                <input type="hidden" name="filter" value="<?= $view->e($filter) ?>">
                                <span class="text-[11px] text-slate-500 font-medium"><?= $rating > 0 ? 'Bạn chấm' : 'Chấm điểm' ?></span>
                                <?php for ($star = 1; $star <= 5; $star++): ?>
                                    <button type="submit" name="rating" value="<?= $star ?>"
                                            title="<?= $star ?> sao"
                                            class="p-0.5 rounded cursor-pointer transition-colors <?= $star <= $rating ? 'text-amber-400' : 'text-slate-300' ?>">
                                        <?= $view->icon('Star', $star <= $rating ? 'w-4 h-4 fill-amber-400' : 'w-4 h-4') ?>
                                    </button>
                                <?php endfor; ?>
                                <span class="text-[11px] font-bold tabular-nums ml-1 <?= $rating > 0 ? 'text-amber-500' : 'text-slate-400' ?>">
                                    <?= $rating > 0 ? $rating . '/5' : '—' ?>
                                </span>
                            </form>

                            <div class="space-y-2">
                                <?php if ($status === 'owned'): ?>
                                    <!-- Desired price input + pass action -->
                                    <form method="post" action="/bookshelf/pass" class="space-y-1.5">
                                        <input type="hidden" name="book" value="<?= $view->e($key) ?>">
                                        <input type="hidden" name="filter" value="<?= $view->e($filter) ?>">
                                        <input type="hidden" name="action" value="listed">
                                        <label class="block text-[11px] text-slate-500 font-medium" for="price-<?= $view->e($key) ?>">
                                            Giá mong muốn (đ)
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <input id="price-<?= $view->e($key) ?>" type="number" name="price"
                                                   min="0" max="999999999" step="1000" required
                                                   value="<?= $priceInput ?>"
                                                   placeholder="129000"
                                                   class="w-full min-w-0 px-3 py-1.5 border border-slate-200 rounded-full text-xs font-bold tabular-nums text-slate-900 bg-white">
                                            <?php if ($hasToken): ?>
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-full shadow-xs transition-colors cursor-pointer active:scale-95 shrink-0">
                                                    <?= $view->icon('Tag', 'w-3.5 h-3.5') ?>
                                                    Pass lại
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" disabled
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-200 text-slate-500 text-xs font-bold rounded-full cursor-not-allowed shrink-0">
                                                    <?= $view->icon('Tag', 'w-3.5 h-3.5') ?>
                                                    Pass lại
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!$hasToken): ?>
                                            <p class="text-[10px] text-slate-500">Chờ token từ daemon — chỉ sách có token mới pass được.</p>
                                        <?php endif; ?>
                                    </form>
                                <?php elseif ($status === 'listed'): ?>
                                    <!-- Desired price line + listed actions -->
                                    <p class="text-[11px] text-slate-500">
                                        Giá mong muốn:
                                        <span class="font-black text-slate-900 tabular-nums"><?= $money($passPrice) ?></span>
                                    </p>
                                    <div class="flex items-center gap-2">
                                        <form method="post" action="/bookshelf/pass">
                                            <input type="hidden" name="book" value="<?= $view->e($key) ?>">
                                            <input type="hidden" name="filter" value="<?= $view->e($filter) ?>">
                                            <input type="hidden" name="action" value="sold">
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-full shadow-xs transition-colors cursor-pointer active:scale-95">
                                                <?= $view->icon('Check', 'w-3.5 h-3.5') ?>
                                                Đã bán
                                            </button>
                                        </form>
                                        <form method="post" action="/bookshelf/pass">
                                            <input type="hidden" name="book" value="<?= $view->e($key) ?>">
                                            <input type="hidden" name="filter" value="<?= $view->e($filter) ?>">
                                            <input type="hidden" name="action" value="owned">
                                            <button type="submit"
                                                    class="px-3 py-1.5 bg-white border border-slate-200 text-slate-600 text-xs font-bold rounded-full hover:border-blue-300 transition-colors cursor-pointer">
                                                Huỷ pass
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <!-- Sold price line + restore action -->
                                    <p class="text-[11px] text-slate-500">
                                        Giá đã bán:
                                        <span class="font-black text-emerald-600 tabular-nums"><?= $money($passPrice) ?></span>
                                    </p>
                                    <div class="flex items-center gap-2">
                                        <form method="post" action="/bookshelf/pass">
                                            <input type="hidden" name="book" value="<?= $view->e($key) ?>">
                                            <input type="hidden" name="filter" value="<?= $view->e($filter) ?>">
                                            <input type="hidden" name="action" value="owned">
                                            <button type="submit"
                                                    class="px-3 py-1.5 bg-white border border-slate-200 text-slate-600 text-xs font-bold rounded-full hover:border-blue-300 transition-colors cursor-pointer">
                                                Hoàn tác
                                            </button>
                                        </form>
                                        <span class="text-[10px] text-slate-400">Đã bán xong</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($pages > 1): ?>
                <div class="flex items-center justify-center gap-2 pt-2">
                    <?php if ($page > 1): ?>
                        <a href="<?= $view->e($link($page - 1)) ?>"
                           class="px-3 py-1.5 bg-white border border-slate-200 rounded-full text-xs font-medium text-slate-600 hover:border-blue-300 transition-colors inline-flex items-center gap-1">
                            <?= $view->icon('ChevronLeft', 'w-3.5 h-3.5') ?>
                            Trước
                        </a>
                    <?php endif; ?>
                    <span class="text-xs text-slate-500 font-medium px-2 tabular-nums">
                        Trang <?= $page ?> / <?= $pages ?>
                    </span>
                    <?php if ($page < $pages): ?>
                        <a href="<?= $view->e($link($page + 1)) ?>"
                           class="px-3 py-1.5 bg-white border border-slate-200 rounded-full text-xs font-medium text-slate-600 hover:border-blue-300 transition-colors inline-flex items-center gap-1">
                            Sau
                            <?= $view->icon('ChevronRight', 'w-3.5 h-3.5') ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
