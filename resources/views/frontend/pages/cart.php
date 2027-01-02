<?php
/**
 * Cart page — /gio-hang.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var list<array{sku: string, masterId: int, title: string, cover: string, price: int, quantity: int}> $items
 * @var int $count    Total units
 * @var int $subtotal Sum(price * quantity)
 * @var string $flash
 * @var string $flashTone
 * @var array<string, mixed> $home
 */
$money = static fn (int $v): string => number_format($v, 0, ',', '.') . 'đ';
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-5xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-4">

        <!-- Flash banner -->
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
            <span class="text-slate-700 font-bold">Giỏ hàng</span>
        </nav>

        <!-- Page header -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs flex items-center justify-between gap-3">
            <div class="space-y-1">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Giỏ hàng của bạn</h1>
                <p class="text-sm text-slate-500 leading-relaxed">
                    <?= (int) $count > 0
                        ? 'Có ' . (int) $count . ' cuốn sách trong giỏ.'
                        : 'Giỏ hàng đang trống.' ?>
                </p>
            </div>
            <?php if ($count > 0): ?>
                <a href="/" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-white text-slate-600 border border-slate-200 hover:border-blue-300 transition-colors">
                    <?= $view->icon('ArrowLeft', 'w-3.5 h-3.5') ?>
                    <span>Tiếp tục mua</span>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($items === []): ?>
            <!-- Empty state -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-8 sm:p-10 text-center space-y-4 shadow-2xs">
                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                    <?= $view->icon('ShoppingCart', 'w-8 h-8') ?>
                </div>
                <div class="space-y-2">
                    <h2 class="text-xl font-black text-slate-900 tracking-tight">Giỏ hàng còn trống</h2>
                    <p class="text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                        Khám phá các cuốn sách hay và thêm vào giỏ để đặt mua nhanh chóng.
                    </p>
                </div>
                <a href="/" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-bold bg-blue-600 text-white hover:bg-blue-700 transition-colors">
                    <?= $view->icon('BookOpen', 'w-4 h-4') ?>
                    <span>Khám phá sách</span>
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-4 items-start">

                <!-- Line items -->
                <div class="space-y-2.5">
                    <?php foreach ($items as $item): ?>
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 shadow-2xs flex gap-3 sm:gap-4">
                            <!-- Cover -->
                            <div class="w-16 h-20 sm:w-20 sm:h-24 rounded-xl overflow-hidden bg-slate-100 shrink-0 ring-1 ring-slate-200/60">
                                <img src="<?= $view->e($item['cover'] !== '' ? $item['cover'] : \App\Services\Frontend\BookDataProvider::FALLBACK_COVER) ?>"
                                     alt="<?= $view->e($item['title']) ?>" width="80" height="96"
                                     class="w-full h-full object-cover"
                                     onerror="this.onerror=null;this.src='<?= $view->e(\App\Services\Frontend\BookDataProvider::FALLBACK_COVER) ?>';">
                            </div>

                            <!-- Details -->
                            <div class="flex-1 min-w-0 flex flex-col gap-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 space-y-1">
                                        <h3 class="text-sm sm:text-base font-black text-slate-900 leading-snug line-clamp-2">
                                            <?= $view->e($item['title'] !== '' ? $item['title'] : 'Sách') ?>
                                        </h3>
                                        <?php if (($item['type'] ?? 'buy') === 'rent'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold w-fit">
                                                Thuê 45 ngày · cọc
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-50 text-slate-600 border border-slate-200 text-[10px] font-bold w-fit">
                                                Mua sở hữu
                                            </span>
                                        <?php endif; ?>
                                        <p class="text-[11px] text-slate-400 font-mono truncate">SKU: <?= $view->e($item['sku']) ?></p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="text-sm sm:text-base font-black text-rose-600 tabular-nums">
                                            <?= $money((int) $item['price']) ?>
                                        </p>
                                    </div>
                                </div>

                                <!-- Quantity + line total -->
                                <div class="flex items-center justify-between gap-2 mt-auto">
                                    <form action="/gio-hang/update" method="post" class="flex items-center gap-1.5">
                                        <input type="hidden" name="sku" value="<?= $view->e($item['sku']) ?>">
                                        <input type="hidden" name="type" value="<?= $view->e($item['type'] ?? 'buy') ?>">
                                        <button type="submit" name="quantity" value="<?= (int) $item['quantity'] - 1 ?>"
                                                class="w-7 h-7 rounded-lg border border-slate-200 text-slate-600 font-black hover:border-blue-300 hover:text-blue-600 transition-colors"
                                                aria-label="Giảm số lượng">−</button>
                                        <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="99"
                                               class="w-12 h-7 rounded-lg border border-slate-200 text-center text-xs font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-blue-400/50"
                                               aria-label="Số lượng">
                                        <button type="submit" name="quantity" value="<?= (int) $item['quantity'] + 1 ?>"
                                                class="w-7 h-7 rounded-lg border border-slate-200 text-slate-600 font-black hover:border-blue-300 hover:text-blue-600 transition-colors"
                                                aria-label="Tăng số lượng">+</button>
                                        <button type="submit"
                                                class="ml-1 h-7 px-2.5 rounded-lg text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-100 hover:bg-blue-100 transition-colors">
                                            Cập nhật
                                        </button>
                                    </form>

                                    <form action="/gio-hang/remove" method="post">
                                        <input type="hidden" name="sku" value="<?= $view->e($item['sku']) ?>">
                                        <input type="hidden" name="type" value="<?= $view->e($item['type'] ?? 'buy') ?>">
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 h-7 px-2.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-600 border border-rose-100 hover:bg-rose-100 transition-colors">
                                            <?= $view->icon('Trash2', 'w-3 h-3') ?>
                                            <span>Xoá</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Summary -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3 lg:sticky lg:top-24">
                    <h2 class="text-base font-black text-slate-900 tracking-tight">Tóm tắt đơn hàng</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Tạm tính (<?= (int) $count ?> cuốn)</span>
                            <span class="font-bold tabular-nums"><?= $money((int) $subtotal) ?></span>
                        </div>
                        <?php
                        $rentCount = 0;
                        $rentalFeeTotal = 0;
                        $rentRefund = 0;
                        foreach ($items as $lineItem) {
                            if (($lineItem['type'] ?? 'buy') === 'rent') {
                                $lineQty = (int) $lineItem['quantity'];
                                $quote = \PrestoWorld\Modules\BookPress\Service\RentalPricing::quote((int) $lineItem['price'], $lineQty);
                                $rentCount += $lineQty;
                                $rentalFeeTotal += $quote['fee'];
                                $rentRefund += $quote['refund'];
                            }
                        }
                        ?>
                        <?php if ($rentCount > 0): ?>
                            <div class="flex items-center justify-between text-slate-600 text-xs">
                                <span>Phí thuê 45 ngày (trừ vào cọc khi trả sách)</span>
                                <span class="font-semibold tabular-nums"><?= $money($rentalFeeTotal) ?></span>
                            </div>
                            <div class="flex items-center justify-between text-emerald-700 text-xs">
                                <span>Hoàn lại khi trả sách (dự kiến)</span>
                                <span class="font-semibold tabular-nums"><?= $money($rentRefund) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Phí vận chuyển</span>
                            <span class="font-bold text-emerald-600">Miễn phí</span>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-900">Tổng cộng</span>
                        <span class="text-lg font-black text-rose-600 tabular-nums"><?= $money((int) $subtotal) ?></span>
                    </div>
                    <a href="/gio-hang/checkout"
                       class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full text-sm font-bold bg-rose-600 text-white hover:bg-rose-700 transition-colors">
                        <?= $view->icon('CreditCard', 'w-4 h-4') ?>
                        <span>Tiến hành đặt hàng</span>
                    </a>
                    <a href="/" class="w-full inline-flex items-center justify-center gap-1.5 text-xs font-bold text-slate-500 hover:text-blue-600 transition-colors">
                        <?= $view->icon('ArrowLeft', 'w-3.5 h-3.5') ?>
                        <span>Tiếp tục mua sắm</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>