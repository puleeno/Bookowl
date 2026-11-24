<?php
/**
 * Collections page — /collections.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var list<array{id: int, name: string, isDefault: bool, itemCount: int}> $collections
 * @var array{id: int, name: string, isDefault: bool, itemCount: int}|null $selected
 * @var list<array{key: string, title: string, author: string, cover: string, missing: bool}> $items
 * @var list<array{key: string, title: string, author: string}> $available
 * @var string $flash
 * @var string $flashTone
 * @var bool $loggedIn
 * @var int $maxNameLength
 * @var string $defaultName
 * @var array<string, mixed> $home
 */
$selectedId = $selected !== null ? (int) $selected['id'] : 0;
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
            <span class="text-slate-700 font-bold">Bộ sưu tập</span>
        </nav>

        <!-- Page header -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-1">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Bộ sưu tập</h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                Gom sách trong tủ của bạn thành từng bộ sưu tập riêng — ví dụ “Sách cho con”, “Sách đã đọc 2026”.
                Mỗi người luôn có một bộ mặc định <span class="font-bold text-slate-700"><?= $view->e($defaultName) ?></span>
                không thể đổi tên hay xoá.
            </p>
        </div>

        <?php if (!$loggedIn): ?>
            <!-- Signed out: collections belong to a reader, so ask for login -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-8 sm:p-10 text-center space-y-4 shadow-2xs">
                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                    <?= $view->icon('FolderHeart', 'w-8 h-8') ?>
                </div>
                <div class="space-y-2">
                    <h2 class="text-xl font-black text-slate-900 tracking-tight">Đăng nhập để xem bộ sưu tập</h2>
                    <p class="text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                        Bộ sưu tập được lưu theo tài khoản của bạn, nên BookOwl cần biết bạn là ai trước khi hiển thị.
                    </p>
                </div>
                <a href="/login?redirect=<?= urlencode('/collections') ?>"
                   class="inline-flex items-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-xs transition-colors">
                    <?= $view->icon('User', 'w-4 h-4 mr-2') ?>
                    Đăng nhập
                </a>
            </div>
        <?php else: ?>

            <!-- Create a collection -->
            <form method="post" action="/collections/create"
                  class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-2">
                <label for="collection-name" class="block text-sm font-bold text-slate-900">
                    <span class="inline-flex align-[-2px] mr-1 text-blue-600"><?= $view->icon('Plus', 'w-4 h-4') ?></span>
                    Tạo bộ sưu tập mới
                </label>
                <div class="flex items-center gap-2">
                    <input id="collection-name" type="text" name="name" required
                           maxlength="<?= (int) $maxNameLength ?>"
                           placeholder="Ví dụ: Sách cho con"
                           class="w-full min-w-0 px-3.5 py-2 border border-slate-200 rounded-full text-sm font-medium text-slate-900 bg-white">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-full shadow-xs transition-colors cursor-pointer active:scale-95 shrink-0">
                        <?= $view->icon('Plus', 'w-4 h-4') ?>
                        Tạo
                    </button>
                </div>
            </form>

            <!-- Collection cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($collections as $collection): ?>
                    <?php
                    $id = (int) $collection['id'];
                    $isDefault = (bool) $collection['isDefault'];
                    $isCurrent = $selectedId === $id;
                    ?>
                    <div class="bg-white rounded-2xl border p-4 space-y-3 shadow-2xs <?= $isCurrent ? 'border-blue-300 ring-1 ring-blue-200' : 'border-slate-200/80' ?>">
                        <a href="/collections?collection=<?= $id ?>" class="flex items-start gap-3 group">
                            <div class="w-9 h-9 rounded-xl <?= $isCurrent ? 'bg-blue-100 text-blue-600' : 'bg-slate-100 text-slate-500' ?> flex items-center justify-center shrink-0">
                                <?= $view->icon('FolderHeart', 'w-4 h-4') ?>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-slate-900 truncate group-hover:text-blue-600 transition-colors">
                                    <?= $view->e($collection['name']) ?>
                                </p>
                                <p class="text-xs text-slate-500 font-medium mt-0.5">
                                    <?= (int) $collection['itemCount'] ?> cuốn
                                </p>
                            </div>
                            <?php if ($isDefault): ?>
                                <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full border border-amber-200 bg-amber-50 text-amber-700 text-[10px] font-bold">
                                    <span class="inline-flex"><?= $view->icon('Lock', 'w-3 h-3') ?></span>
                                    Mặc định
                                </span>
                            <?php endif; ?>
                        </a>

                        <?php if ($isDefault): ?>
                            <!-- Protected default: no rename, no delete -->
                            <p class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 leading-relaxed">
                                Bộ sưu tập mặc định luôn tồn tại — bạn không thể đổi tên hay xoá.
                            </p>
                        <?php else: ?>
                            <div class="pt-2 border-t border-slate-100 flex items-start gap-2">
                                <form method="post" action="/collections/rename" class="flex items-center gap-1.5 flex-1 min-w-0">
                                    <input type="hidden" name="collection" value="<?= $id ?>">
                                    <input type="hidden" name="redirect" value="<?= $selectedId ?>">
                                    <input type="text" name="name" required maxlength="<?= (int) $maxNameLength ?>"
                                           value="<?= $view->e($collection['name']) ?>"
                                           aria-label="Tên bộ sưu tập"
                                           class="w-full min-w-0 px-3 py-1.5 border border-slate-200 rounded-full text-xs font-bold text-slate-900 bg-white">
                                    <button type="submit" title="Lưu tên"
                                            class="p-1.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white transition-colors cursor-pointer shrink-0">
                                        <?= $view->icon('Check', 'w-3.5 h-3.5') ?>
                                    </button>
                                </form>
                                <form method="post" action="/collections/delete">
                                    <input type="hidden" name="collection" value="<?= $id ?>">
                                    <input type="hidden" name="redirect" value="<?= $selectedId ?>">
                                    <button type="submit" title="Xoá bộ sưu tập"
                                            class="p-1.5 rounded-full bg-white border border-slate-200 text-slate-500 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer">
                                        <?= $view->icon('X', 'w-3.5 h-3.5') ?>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Selected collection detail -->
            <?php if ($selected !== null): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div class="min-w-0">
                            <h2 class="text-lg font-black text-slate-900 tracking-tight truncate">
                                <?= $view->e($selected['name']) ?>
                            </h2>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">
                                <?= (int) $selected['itemCount'] ?> cuốn trong bộ sưu tập này
                            </p>
                        </div>
                        <a href="/bookshelf"
                           class="px-3 py-1.5 bg-white border border-slate-200 text-slate-600 text-xs font-bold rounded-full hover:border-blue-300 transition-colors inline-flex items-center gap-1.5">
                            <span class="inline-flex"><?= $view->icon('Library', 'w-3.5 h-3.5') ?></span>
                            Tủ sách của tôi
                        </a>
                    </div>

                    <!-- Add a shelf book -->
                    <?php if ($available !== []): ?>
                        <form method="post" action="/collections/item/add"
                              class="flex items-end gap-2 flex-wrap p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <input type="hidden" name="collection" value="<?= $selectedId ?>">
                            <input type="hidden" name="redirect" value="<?= $selectedId ?>">
                            <label for="book-key" class="flex-1 min-w-[200px] text-xs font-bold text-slate-600">
                                Thêm sách từ tủ
                                <select id="book-key" name="book_key" required
                                        class="mt-1 w-full px-3 py-1.5 border border-slate-200 rounded-full text-xs font-medium text-slate-900 bg-white">
                                    <option value="">— Chọn một cuốn —</option>
                                    <?php foreach ($available as $option): ?>
                                        <option value="<?= $view->e($option['key']) ?>">
                                            <?= $view->e($option['title'] !== '' ? $option['title'] : $option['key']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-full shadow-xs transition-colors cursor-pointer active:scale-95">
                                <span class="inline-flex"><?= $view->icon('Plus', 'w-3.5 h-3.5') ?></span>
                                Thêm vào bộ sưu tập
                            </button>
                        </form>
                    <?php elseif ($items === []): ?>
                        <!-- Shelf empty, or every shelf book is already collected -->
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Chưa có sách nào để thêm.
                            <a href="/bookshelf" class="font-bold text-blue-600 hover:underline">Xem tủ sách của tôi</a>
                        </p>
                    <?php endif; ?>

                    <!-- Books -->
                    <?php if ($items === []): ?>
                        <div class="text-center py-8 space-y-1.5">
                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                                <?= $view->icon('BookOpen', 'w-6 h-6') ?>
                            </div>
                            <p class="text-sm font-bold text-slate-900">Bộ sưu tập còn trống</p>
                            <p class="text-xs text-slate-500">Thêm sách từ tủ sách của bạn để bắt đầu.</p>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <?php foreach ($items as $item): ?>
                                <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-200/80 bg-white">
                                    <div class="w-12 h-16 rounded-lg bg-slate-100 overflow-hidden shrink-0 flex items-center justify-center">
                                        <?php if ($item['cover'] !== ''): ?>
                                            <img src="<?= $view->e($item['cover']) ?>" alt="<?= $view->e($item['title'] !== '' ? $item['title'] : $item['key']) ?>"
                                                 class="w-full h-full object-cover" loading="lazy">
                                        <?php else: ?>
                                            <?= $view->icon('BookOpen', 'w-5 h-5 text-slate-400') ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <?php if ($item['missing']): ?>
                                            <p class="text-sm font-bold text-slate-500 truncate">Sách không còn trong tủ</p>
                                            <p class="text-[11px] text-slate-400 font-mono truncate"><?= $view->e($item['key']) ?></p>
                                        <?php else: ?>
                                            <p class="text-sm font-bold text-slate-900 truncate">
                                                <?= $view->e($item['title'] !== '' ? $item['title'] : $item['key']) ?>
                                            </p>
                                            <?php if ($item['author'] !== ''): ?>
                                                <p class="text-xs text-slate-500 font-medium truncate"><?= $view->e($item['author']) ?></p>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    <form method="post" action="/collections/item/remove" class="shrink-0">
                                        <input type="hidden" name="collection" value="<?= $selectedId ?>">
                                        <input type="hidden" name="redirect" value="<?= $selectedId ?>">
                                        <input type="hidden" name="book_key" value="<?= $view->e($item['key']) ?>">
                                        <button type="submit" title="Bỏ khỏi bộ sưu tập"
                                                class="p-1.5 rounded-full border border-slate-200 text-slate-500 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer">
                                            <?= $view->icon('X', 'w-3.5 h-3.5') ?>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>