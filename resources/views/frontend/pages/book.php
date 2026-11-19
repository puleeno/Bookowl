<?php
/**
 * Book (product master) detail page — one title with all of its editions.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $book
 * @var array<string, mixed> $home
 */
$authors = is_array($book['authors'] ?? null) ? $book['authors'] : [];
$authorLine = $authors !== [] ? implode(', ', array_map('strval', $authors)) : 'Đang cập nhật';
$variants = is_array($book['variants'] ?? null) ? $book['variants'] : [];
$templates = is_array($book['contentTemplates'] ?? null) ? $book['contentTemplates'] : [];
$price = (int) ($book['price'] ?? 0);
$isbn = (string) ($book['isbn13'] ?? '');
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-5xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-4">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium flex-wrap">
            <a href="/" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-bold truncate max-w-xs"><?= $view->e($book['title']) ?></span>
        </nav>

        <!-- Cover + summary -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
            <div class="w-40 h-56 rounded-xl overflow-hidden bg-slate-100 mx-auto sm:mx-0">
                <img src="<?= $view->e($book['cover']) ?>" alt="<?= $view->e($book['title']) ?>"
                     class="w-full h-full object-cover">
            </div>

            <div class="space-y-3 min-w-0">
                <div class="space-y-1">
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight leading-tight"><?= $view->e($book['title']) ?></h1>
                    <?php if ($book['subtitle'] !== ''): ?>
                        <p class="text-sm text-slate-500 italic"><?= $view->e($book['subtitle']) ?></p>
                    <?php endif; ?>
                    <p class="text-sm text-slate-600 font-medium"><?= $view->e($authorLine) ?></p>
                </div>

                <div class="flex items-center gap-2 flex-wrap text-xs text-slate-500 font-medium">
                    <?php if ($book['publisher'] !== ''): ?>
                        <span class="bg-slate-100 px-2 py-1 rounded-lg"><?= $view->e($book['publisher']) ?></span>
                    <?php endif; ?>
                    <?php if ($book['publicationYear'] !== null): ?>
                        <span class="bg-slate-100 px-2 py-1 rounded-lg">Năm <?= (int) $book['publicationYear'] ?></span>
                    <?php endif; ?>
                    <?php if ($isbn !== ''): ?>
                        <span class="bg-slate-100 px-2 py-1 rounded-lg">ISBN <?= $view->e($isbn) ?></span>
                    <?php endif; ?>
                    <span class="bg-slate-100 px-2 py-1 rounded-lg"><?= count($variants) ?> phiên bản</span>
                </div>

                <div class="flex items-center justify-between gap-3 pt-3 border-t border-slate-200/80">
                    <span class="text-2xl font-black text-blue-600 tabular-nums">
                        <?= $price > 0 ? number_format($price, 0, ',', '.') . 'đ' : 'Liên hệ' ?>
                    </span>
                    <button type="button" data-island="toast" data-toast="Mua ngay: <?= $view->e($book['title']) ?>"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-sm font-bold rounded-xl shadow-xs transition-all cursor-pointer inline-flex items-center gap-2">
                        <span class="inline-flex"><?= $view->icon('ShoppingCart', 'w-4 h-4') ?></span>
                        <span>Mua Ngay</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Editions -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-4 py-4 border-b border-slate-200/80 flex items-center justify-between gap-3">
                <h2 class="text-lg font-black text-slate-900 tracking-tight">Các phiên bản</h2>
                <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2 py-1 rounded-lg"><?= count($variants) ?></span>
            </div>
            <?php if ($variants === []): ?>
                <p class="px-4 py-4 text-sm text-slate-500">Chưa có thông tin phiên bản — đang cập nhật.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr class="text-xs uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-3 text-left font-bold">Phiên bản</th>
                                <th class="px-4 py-3 text-left font-bold">Nhà xuất bản</th>
                                <th class="px-4 py-3 text-left font-bold">Bìa</th>
                                <th class="px-4 py-3 text-left font-bold">Năm XB</th>
                                <th class="px-4 py-3 text-left font-bold">Tình trạng</th>
                                <th class="px-4 py-3 text-left font-bold">Nhà cung cấp</th>
                                <th class="px-4 py-3 text-right font-bold">Giá</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($variants as $i => $variant): ?>
                                <?php
                                $label = (string) ($variant['editionLabel'] ?? '');
                                if ($label === '') {
                                    $label = 'Phiên bản ' . ($i + 1);
                                }
                                $publisher = (string) ($variant['publisher'] ?? '');
                                $binding = (string) ($variant['binding'] ?? '');
                                $condition = (string) ($variant['condition'] ?? '');
                                $supplier = (string) ($variant['supplier'] ?? '');
                                $variantPrice = (int) ($variant['price'] ?? 0);
                                $variantYear = $variant['publicationYear'] ?? null;
                                ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-bold text-slate-900 whitespace-nowrap">
                                        <?= $view->e($label) ?>
                                        <?php if (($variant['sku'] ?? '') !== ''): ?>
                                            <span class="block text-xs font-medium text-slate-400">SKU: <?= $view->e($variant['sku']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600"><?= $publisher !== '' ? $view->e($publisher) : '—' ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= $binding !== '' ? $view->e($binding) : '—' ?></td>
                                    <td class="px-4 py-3 text-slate-600 tabular-nums"><?= $variantYear !== null && (int) $variantYear > 0 ? $view->e((string) (int) $variantYear) : '—' ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= $condition !== '' ? $view->e($condition) : '—' ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= $supplier !== '' ? $view->e($supplier) : '—' ?></td>
                                    <td class="px-4 py-3 text-right font-bold text-blue-600 tabular-nums whitespace-nowrap">
                                        <?= $variantPrice > 0 ? number_format($variantPrice, 0, ',', '.') . 'đ' : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Description -->
        <?php if ($book['description'] !== ''): ?>
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 space-y-3">
                <h2 class="text-lg font-black text-slate-900 tracking-tight">Mô tả</h2>
                <div class="text-sm text-slate-600 leading-relaxed space-y-3">
                    <?php foreach (preg_split('/\n{2,}/u', $book['description']) ?: [] as $paragraph): ?>
                        <?php if (trim((string) $paragraph) === '') {
                            continue;
                        } ?>
                        <p><?= nl2br($view->e(trim((string) $paragraph))) ?></p>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Content templates (cloned to a BookPress site's bow_products when
             that site imports this master into stock) -->
        <?php if ($templates !== []): ?>
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 space-y-3">
                <h2 class="text-lg font-black text-slate-900 tracking-tight">Nội dung chi tiết</h2>
                <div class="text-sm text-slate-600 leading-relaxed space-y-3">
                    <?php foreach ($templates as $block): ?>
                        <?php
                        if (!is_array($block)) {
                            continue;
                        }
                        $type = (string) ($block['type'] ?? 'paragraph');
                        $text = (string) ($block['text'] ?? $block['content'] ?? '');
                        if (trim($text) === '') {
                            continue;
                        }
                        ?>
                        <?php if ($type === 'heading'): ?>
                            <h3 class="text-lg font-black text-slate-900 tracking-tight"><?= $view->e(trim($text)) ?></h3>
                        <?php elseif ($type === 'html'): ?>
                            <?= strip_tags($text, '<p><br><h2><h3><h4><ul><ol><li><strong><em><blockquote><a>') ?>
                        <?php else: ?>
                            <p><?= nl2br($view->e(trim($text))) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Publishing info -->
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 space-y-3">
            <h2 class="text-lg font-black text-slate-900 tracking-tight">Thông tin xuất bản</h2>
            <?php
            $info = [
                'Tác giả' => $authorLine,
                'Nhà xuất bản' => (string) $book['publisher'],
                'Năm xuất bản' => $book['publicationYear'] !== null ? (string) $book['publicationYear'] : '',
                'ISBN-13' => $isbn,
                'ISBN-10' => (string) ($book['isbn10'] ?? ''),
                'Ngôn ngữ' => (string) ($book['language'] ?? ''),
                'Số trang' => $book['pageCount'] !== null ? (string) $book['pageCount'] : '',
                'Số phiên bản' => (string) count($variants),
            ];
            ?>
            <dl class="text-sm divide-y divide-slate-100">
                <?php foreach ($info as $label => $value): ?>
                    <?php if ($value === '') {
                        continue;
                    } ?>
                    <div class="flex items-start justify-between gap-3 py-2">
                        <dt class="text-slate-500 font-medium"><?= $view->e($label) ?></dt>
                        <dd class="text-slate-800 font-bold text-right min-w-0 break-words"><?= $view->e($value) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>
</div>
