<?php
/**
 * Orders page — /orders.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var list<array<string, mixed>> $orders
 * @var array{total: int, active: int, delivered: int, cancelled: int} $summary
 * @var string $status Current filter: all|active|delivered|cancelled
 * @var int $page
 * @var int $pages
 * @var int $total
 * @var string $flash Confirmation message (e.g. after checkout)
 * @var array<string, mixed> $home
 */
$tabs = [
    ['id' => 'all', 'label' => 'Tất cả', 'icon' => 'List'],
    ['id' => 'active', 'label' => 'Đang xử lý', 'icon' => 'Truck'],
    ['id' => 'delivered', 'label' => 'Đã giao', 'icon' => 'CheckCircle2'],
    ['id' => 'cancelled', 'label' => 'Đã hủy', 'icon' => 'X'],
];
$summaryCards = [
    ['label' => 'Tổng đơn', 'value' => (int) $summary['total'], 'icon' => 'ShoppingBag'],
    ['label' => 'Đang xử lý', 'value' => (int) $summary['active'], 'icon' => 'Truck'],
    ['label' => 'Đã giao', 'value' => (int) $summary['delivered'], 'icon' => 'CheckCircle2'],
    ['label' => 'Đã hủy', 'value' => (int) $summary['cancelled'], 'icon' => 'X'],
];
$tones = [
    'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
    'blue' => 'bg-blue-50 text-blue-700 border-blue-200',
    'indigo' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
    'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'rose' => 'bg-rose-50 text-rose-700 border-rose-200',
    'slate' => 'bg-slate-100 text-slate-600 border-slate-200',
];
$money = static fn (int $v): string => number_format($v, 0, ',', '.') . 'đ';
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-5xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-4">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium flex-wrap">
            <a href="/" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-bold">Đơn hàng</span>
        </nav>

        <!-- Flash banner (checkout confirmation, …) -->
        <?php if (($flash ?? '') !== ''): ?>
            <div class="flex items-center gap-2 px-4 py-3 rounded-2xl border text-sm font-bold bg-emerald-50 text-emerald-700 border-emerald-200">
                <?= $view->icon('CheckCircle2', 'w-4 h-4 shrink-0') ?>
                <span><?= $view->e($flash) ?></span>
            </div>
        <?php endif; ?>

        <!-- Page header -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-1">
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Đơn hàng của tôi</h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                Theo dõi trạng thái và lịch sử các đơn sách bạn đã đặt trên BookOwl.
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
                        <?= (int) $card['value'] ?> đơn
                    </p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Status filter tabs -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
            <?php foreach ($tabs as $tab): ?>
                <?php $isActive = $tab['id'] === $status; ?>
                <a href="/orders<?= $tab['id'] === 'all' ? '' : '?status=' . $tab['id'] ?>"
                   class="<?= $isActive ? 'bg-blue-600 text-white shadow-xs font-bold' : 'bg-white text-slate-600 border border-slate-200 font-medium hover:border-blue-300' ?> px-3 py-1.5 rounded-full text-xs whitespace-nowrap transition-colors inline-flex items-center gap-1.5">
                    <?= $view->icon($tab['icon'], 'w-3.5 h-3.5') ?>
                    <span><?= $view->e($tab['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($orders === []): ?>
            <!-- Empty state -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-8 sm:p-10 text-center space-y-4 shadow-2xs">
                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                    <?= $view->icon('ShoppingBag', 'w-8 h-8') ?>
                </div>
                <div class="space-y-2">
                    <h2 class="text-xl font-black text-slate-90 tracking-tight">Chưa có đơn hàng nào</h2>
                    <p class="text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                        Không tìm thấy đơn hàng nào ở trạng thái này. Hãy khám phá các cuốn sách đang bán trên BookOwl.
                    </p>
                </div>
                <a href="/"
                   class="inline-flex items-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-xs transition-colors">
                    <?= $view->icon('BookOpen', 'w-4 h-4 mr-2') ?>
                    Khám phá sách
                </a>
            </div>
        <?php else: ?>
            <!-- Order cards -->
            <div class="space-y-3">
                <?php foreach ($orders as $order): ?>
                    <?php
                    $tone = (string) ($order['statusTone'] ?? 'slate');
                    $toneClasses = $tones[$tone] ?? $tones['slate'];
                    $items = is_array($order['items'] ?? null) ? $order['items'] : [];
                    $visibleItems = array_slice($items, 0, 3);
                    $hiddenCount = max(0, count($items) - count($visibleItems));
                    $subtotal = (int) ($order['subtotal'] ?? 0);
                    $shipping = (int) ($order['shippingFee'] ?? 0);
                    $discount = (int) ($order['discountTotal'] ?? 0);
                    $total = (int) ($order['total'] ?? 0);
                    ?>
                    <article class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                        <!-- Card header -->
                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-5 py-3 border-b border-slate-100 bg-slate-50/80">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-mono text-xs font-bold text-slate-700 truncate">
                                    <?= $view->e((string) ($order['code'] ?? '')) ?>
                                </span>
                                <span class="text-[10px] text-slate-400 whitespace-nowrap">
                                    <?= $view->e((string) ($order['sourceLabel'] ?? '')) ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] text-slate-500 whitespace-nowrap">
                                    <?= $view->e((string) ($order['createdLabel'] ?? '')) ?>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold whitespace-nowrap <?= $toneClasses ?>">
                                    <?= $view->e((string) ($order['statusLabel'] ?? '')) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Items -->
                        <div class="p-4 sm:p-5 space-y-3">
                            <?php foreach ($visibleItems as $item): ?>
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-14 rounded-lg bg-slate-100 overflow-hidden shrink-0 flex items-center justify-center">
                                        <?php $cover = (string) ($item['cover'] ?? ''); ?>
                                        <?php if ($cover !== ''): ?>
                                            <img src="<?= $view->e($cover) ?>" alt=""
                                                 class="w-full h-full object-cover" loading="lazy">
                                        <?php else: ?>
                                            <?= $view->icon('BookOpen', 'w-5 h-5 text-slate-400') ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-slate-900 truncate">
                                            <?= $view->e((string) ($item['name'] ?? '')) ?>
                                        </p>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            x<?= (int) ($item['qty'] ?? 1) ?>
                                            <?php $lineType = (string) ($item['type'] ?? 'buy'); ?>
                                            <?php if ($lineType === 'rent'): ?>
                                                <span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold">Thuê</span>
                                            <?php elseif ($lineType === 'fee'): ?>
                                                <span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold">Phí thuê</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <p class="text-sm font-bold text-slate-900 tabular-nums whitespace-nowrap">
                                        <?= $money((int) ($item['price'] ?? 0)) ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($hiddenCount > 0): ?>
                                <p class="text-xs text-slate-500 pl-[52px]">
                                    +<?= $hiddenCount ?> sản phẩm khác
                                </p>
                            <?php endif; ?>
                        </div>

                        <!-- Totals -->
                        <div class="px-4 sm:px-5 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                            <div class="text-xs text-slate-500 space-y-0.5">
                                <p>Tạm tính: <span class="tabular-nums"><?= $money($subtotal) ?></span></p>
                                <p>Phí vận chuyển: <span class="tabular-nums"><?= $shipping > 0 ? $money($shipping) : 'Miễn phí' ?></span></p>
                                <?php if ($discount > 0): ?>
                                    <p class="text-emerald-600">Giảm giá: <span class="tabular-nums">-<?= $money($discount) ?></span></p>
                                <?php endif; ?>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] text-slate-500 font-medium">Tổng cộng</p>
                                <p class="text-base font-black text-rose-600 tabular-nums"><?= $money($total) ?></p>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($pages > 1): ?>
                <div class="flex items-center justify-center gap-2 pt-2">
                    <?php if ($page > 1): ?>
                        <a href="/orders<?= $status !== 'all' ? '?status=' . $view->e($status) : '' ?><?= $page > 2 ? ($status !== 'all' ? '&' : '?') . 'page=' . ($page - 1) : '' ?>"
                           class="px-3 py-1.5 bg-white border border-slate-200 rounded-full text-xs font-medium text-slate-600 hover:border-blue-300 transition-colors inline-flex items-center gap-1">
                            <?= $view->icon('ChevronLeft', 'w-3.5 h-3.5') ?>
                            Trước
                        </a>
                    <?php endif; ?>
                    <span class="text-xs text-slate-500 font-medium px-2 tabular-nums">
                        Trang <?= $page ?> / <?= $pages ?>
                    </span>
                    <?php if ($page < $pages): ?>
                        <a href="/orders<?= $status !== 'all' ? '?status=' . $view->e($status) : '' ?><?= ($status !== 'all' ? '&' : '?') . 'page=' . ($page + 1) ?>"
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
