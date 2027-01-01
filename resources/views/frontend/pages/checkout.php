<?php
/**
 * Checkout page — /gio-hang/checkout.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var list<array{sku: string, type: string, masterId: int, title: string, cover: string, price: int, quantity: int}> $items
 * @var int $count      Total units
 * @var int $subtotal   Sum(price * quantity) across cart lines
 * @var int $rentCount  Rented books (drives the 45-day fee)
 * @var int $rentFee    Rental fee per book (VND / 45 days)
 * @var int $refundTotal Refund on return: rent deposits minus rental fees
 * @var int $total      Amount collected now: sum(price * quantity)
 * @var string $flash
 * @var string $flashTone
 * @var array<string, mixed> $home
 */
$money = static fn (int $v): string => number_format($v, 0, ',', '.') . 'đ';
$rentTotal = (int) $rentCount * (int) $rentFee;
$prefillName = (string) ($home['currentUser']['name'] ?? '');
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-5xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-4">

        <!-- Flash banner -->
        <?php if ($flash !== ''): ?>
            <div class="px-4 py-3 rounded-2xl border text-sm font-bold <?= $flashTone === 'error' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' ?>">
                <?= $view->icon($flashTone === 'error' ? 'Info' : 'CheckCircle2', 'w-4 h-4 shrink-0') ?>
                <span><?= $view->e($flash) ?></span>
            </div>
        <?php endif; ?>

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium flex-wrap">
            <a href="/" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <a href="/gio-hang" class="hover:text-blue-600 transition-colors">Giỏ hàng</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-bold">Thanh toán</span>
        </nav>

        <div class="flex items-center justify-between gap-3">
            <h1 class="text-lg sm:text-xl font-black text-slate-900">Thanh toán đơn hàng</h1>
            <a href="/gio-hang" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-blue-600 transition-colors">
                <?= $view->icon('ArrowLeft', 'w-3.5 h-3.5') ?>
                <span>Quay lại giỏ hàng</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-4 items-start">

            <!-- Left: order lines + customer info -->
            <div class="space-y-3">
                <!-- Items -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
                    <h2 class="text-base font-black text-slate-900">Sách trong đơn hàng</h2>
                    <?php foreach ($items as $item): ?>
                        <div class="flex items-center gap-3 pb-3 border-b border-slate-100 last:border-0 last:pb-0">
                            <div class="w-12 h-16 rounded-lg overflow-hidden bg-slate-100 shrink-0 ring-1 ring-slate-200/60">
                                <?php $cover = (string) $item['cover']; ?>
                                <?php if ($cover !== ''): ?>
                                    <img src="<?= $view->e($cover) ?>" alt="<?= $view->e($item['title']) ?>"
                                         class="w-full h-full object-cover" loading="lazy">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center">
                                        <?= $view->icon('BookOpen', 'w-5 h-5 text-slate-400') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-slate-900 leading-snug line-clamp-2">
                                    <?= $view->e($item['title'] !== '' ? $item['title'] : 'Sách') ?>
                                </p>
                                <div class="flex items-center gap-2 mt-1">
                                    <?php if ($item['type'] === 'rent'): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold">Thuê 45 ngày · cọc</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full bg-slate-50 text-slate-600 border border-slate-200 text-[10px] font-bold">Mua sở hữu</span>
                                    <?php endif; ?>
                                    <span class="text-[11px] text-slate-400 font-mono truncate">x<?= (int) $item['quantity'] ?></span>
                                </div>
                            </div>
                            <p class="text-sm font-black text-slate-900 tabular-nums whitespace-nowrap">
                                <?= $money((int) $item['price'] * (int) $item['quantity']) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($rentCount > 0): ?>
                        <div class="flex items-center justify-between gap-3 pt-3 border-t border-dashed border-slate-200">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-900">Phí thuê 45 ngày</p>
                                <p class="text-[11px] text-slate-500"><?= (int) $rentCount ?> cuốn × <?= $money((int) $rentFee) ?> · trừ vào tiền cọc khi trả sách</p>
                            </div>
                            <p class="text-sm font-black text-slate-900 tabular-nums whitespace-nowrap"><?= $money($rentTotal) ?></p>
                        </div>
                        <div class="flex items-center justify-between gap-3 text-emerald-700">
                            <div class="min-w-0">
                                <p class="text-sm font-bold">Hoàn lại khi trả sách (dự kiến)</p>
                                <p class="text-[11px]">Tiền cọc trừ phí thuê 45 ngày</p>
                            </div>
                            <p class="text-sm font-black tabular-nums whitespace-nowrap"><?= $money((int) ($refundTotal ?? 0)) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Customer info -->
                <form action="/gio-hang/checkout" method="post" id="checkout-form"
                      class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
                    <h2 class="text-base font-black text-slate-900">Thông tin nhận hàng</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="block space-y-1">
                            <span class="text-xs font-bold text-slate-600">Họ tên <span class="text-rose-500">*</span></span>
                            <input type="text" name="name" required maxlength="255" value="<?= $view->e($prefillName) ?>"
                                   placeholder="Nguyễn Văn A"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-400/50 focus:border-blue-300">
                        </label>
                        <label class="block space-y-1">
                            <span class="text-xs font-bold text-slate-600">Số điện thoại <span class="text-rose-500">*</span></span>
                            <input type="tel" name="phone" required inputmode="tel" maxlength="20"
                                   pattern="[0-9+().\- ]{8,20}" placeholder="0901 234 567"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-400/50 focus:border-blue-300">
                        </label>
                    </div>
                    <label class="block space-y-1">
                        <span class="text-xs font-bold text-slate-600">Địa chỉ nhận sách</span>
                        <input type="text" name="address" maxlength="500" placeholder="Số nhà, đường, quận/huyện, tỉnh/thành"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-400/50 focus:border-blue-300">
                    </label>
                    <label class="block space-y-1">
                        <span class="text-xs font-bold text-slate-600">Ghi chú</span>
                        <textarea name="note" rows="2" maxlength="500" placeholder="Giờ nhận hàng, yêu cầu đóng gói..."
                                  class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-400/50 focus:border-blue-300 resize-none"></textarea>
                    </label>
                </form>
            </div>

            <!-- Right: summary + submit -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3 lg:sticky lg:top-24">
                <h2 class="text-base font-black text-slate-900">Tóm tắt đơn hàng</h2>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Tạm tính (<?= (int) $count ?> cuốn)</span>
                        <span class="font-bold tabular-nums"><?= $money((int) $subtotal) ?></span>
                    </div>
                    <?php if ($rentCount > 0): ?>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Phí thuê 45 ngày (<?= (int) $rentCount ?> × <?= $money((int) $rentFee) ?>, trừ vào cọc)</span>
                            <span class="font-bold tabular-nums"><?= $money($rentTotal) ?></span>
                        </div>
                        <div class="flex items-center justify-between text-emerald-700">
                            <span>Hoàn lại khi trả sách (dự kiến)</span>
                            <span class="font-bold tabular-nums"><?= $money((int) ($refundTotal ?? 0)) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Phí vận chuyển</span>
                        <span class="font-bold text-emerald-600">Miễn phí</span>
                    </div>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-sm font-bold text-slate-900">Tổng cộng</span>
                    <span class="text-lg font-black text-rose-600 tabular-nums"><?= $money((int) $total) ?></span>
                </div>
                <button type="submit" form="checkout-form"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full text-sm font-bold bg-rose-600 text-white hover:bg-rose-700 transition-colors">
                    <?= $view->icon('CreditCard', 'w-4 h-4') ?>
                    <span>Xác nhận đặt hàng</span>
                </button>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                    Đơn hàng được xác nhận trong vòng 2 giờ. Tiền cọc thuê sách hoàn lại 100% trong 24h
                    kể từ khi kho nhận lại sách nguyên vẹn.
                </p>
                <p class="text-[11px] text-slate-400">Bằng việc đặt hàng, bạn đồng ý với điều khoản mua / thuê sách của BookOwl.</p>
            </div>
        </div>
    </div>
</div>
