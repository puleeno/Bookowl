<?php
/**
 * Explore / discovery page — /explore.
 * Linked from the "Khám phá" sidebar item.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$hotBooks = (array) ($home['hotBooks'] ?? []);
$featuredBooks = (array) ($home['featuredBooks'] ?? []);
$categories = (array) ($home['categories'] ?? []);
$hashtags = (array) ($home['hashtags'] ?? []);
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-6">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium flex-wrap">
            <a href="/" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-bold">Khám phá</span>
        </nav>

        <!-- Page header -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-1">
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Khám phá</h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                Duyệt qua những cuốn sách mới nhất, xu hướng và thể loại phổ biến trong cộng đồng BookOwl.
            </p>
        </div>

        <!-- Sách nổi bật -->
        <?php if ($featuredBooks !== []): ?>
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-slate-900 mb-3 px-4">Nổi bật</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 px-1">
                    <?php foreach ($featuredBooks as $book): ?>
                        <?php
                        $title = (string) ($book['title'] ?? '');
                        $author = (string) ($book['author'] ?? '');
                        $price = (int) ($book['price'] ?? 0);
                        $image = (string) ($book['image'] ?? '');
                        $slug = (string) ($book['slug'] ?? '');
                        $href = $slug !== '' ? '/books/' . $slug : '#';
                        ?>
                        <a href="<?= $view->e($href) ?>"
                           class="block bg-white rounded-xl border border-slate-200/80 shadow-2xs p-3 flex flex-col h-full transition-colors hover:border-blue-300">
                            <div class="w-full h-32 rounded-lg bg-slate-100 overflow-hidden shrink-0 flex items-center justify-center mb-3">
                                <?php if ($image !== ''): ?>
                                    <img src="<?= $view->e($image) ?>" alt="<?= $view->e($title) ?>"
                                         class="w-full h-full object-cover" loading="lazy">
                                <?php else: ?>
                                    <?= $view->icon('BookOpen', 'w-8 h-8 text-slate-400') ?>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm font-bold text-slate-900 line-clamp-2 mb-1"><?= $view->e($title) ?></p>
                            <p class="text-xs text-slate-500 line-clamp-1 mb-2"><?= $view->e($author !== '' ? $author : 'Đang cập nhật') ?></p>
                            <span class="text-sm font-black text-slate-900 tabular-nums"><?= number_format($price, 0, ',', '.') ?> đ</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Sách nóng -->
        <?php if ($hotBooks !== []): ?>
            <div class="space-y-1">
                <h3 class="text-sm font-bold text-slate-900 mb-3 px-4">Sách nóng</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 px-1">
                    <?php foreach ($hotBooks as $book): ?>
                        <?php
                        $title = (string) ($book['title'] ?? '');
                        $author = (string) ($book['author'] ?? '');
                        $price = (int) ($book['price'] ?? 0);
                        $image = (string) ($book['image'] ?? '');
                        $id = (string) ($book['id'] ?? '');
                        $href = '/books/' . $id;
                        ?>
                        <a href="<?= $view->e($href) ?>"
                           class="block bg-white rounded-xl border border-slate-200/80 shadow-2xs p-3 flex flex-col h-full transition-colors hover:border-blue-300">
                            <div class="w-full h-32 rounded-lg bg-slate-100 overflow-hidden shrink-0 flex items-center justify-center mb-3 relative">
                                <?php if ($image !== ''): ?>
                                    <img src="<?= $view->e($image) ?>" alt="<?= $view->e($title) ?>"
                                         class="w-full h-full object-cover" loading="lazy">
                                <?php else: ?>
                                    <?= $view->icon('BookOpen', 'w-8 h-8 text-slate-400') ?>
                                <?php endif; ?>
                                <span class="absolute top-2 left-2 bg-blue-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">HOT</span>
                            </div>
                            <p class="text-sm font-bold text-slate-900 line-clamp-2 mb-1"><?= $view->e($title) ?></p>
                            <p class="text-xs text-slate-500 line-clamp-1 mb-2"><?= $view->e($author !== '' ? $author : 'Đang cập nhật') ?></p>
                            <span class="text-sm font-black text-slate-900 tabular-nums"><?= number_format($price, 0, ',', '.') ?> đ</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Thể loại phổ biến -->
        <?php if ($categories !== []): ?>
            <div class="space-y-1 px-1">
                <h3 class="text-sm font-bold text-slate-900 mb-3 px-4">Thể loại phổ biến</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2">
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $catLabel = is_array($cat) ? (string) ($cat['label'] ?? '') : (string) $cat;
                        $catUrl = is_array($cat) ? (string) ($cat['url'] ?? '#') : '#';
                        ?>
                        <a href="<?= $view->e($catUrl) ?>"
                           class="block text-center px-3 py-2 rounded-lg bg-white border border-slate-200/80 text-sm font-medium text-slate-600 hover:bg-blue-50 hover:text-blue-600 hover:border-blue-300 transition-colors whitespace-nowrap overflow-hidden text-ellipsis">
                            <?= $view->e($catLabel) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Hashtag đang nhatro -->
        <?php if ($hashtags !== []): ?>
            <div class="space-y-1 px-1">
                <h3 class="text-sm font-bold text-slate-900 mb-3 px-4">Hashtag đang nhatro</h3>
                <div class="flex flex-wrap gap-2 px-1">
                    <?php foreach ($hashtags as $tag): ?>
                        <?php $tagLabel = is_array($tag) ? (string) ($tag['label'] ?? $tag) : (string) $tag; ?>
                        <a href="/search?q=<?= $view->e(urlencode($tagLabel)) ?>"
                           class="px-3 py-1.5 rounded-lg bg-white border border-slate-200/80 text-xs font-medium text-slate-600 hover:bg-blue-50 hover:text-blue-600 transition-colors whitespace-nowrap">
                            #<?= $view->e(ltrim($tagLabel, '#')) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($hotBooks === [] && $featuredBooks === [] && $categories === [] && $hashtags === []): ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center shadow-2xs">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <?= $view->icon('Compass', 'w-8 h-8') ?>
                </div>
                <h2 class="text-xl font-black text-slate-900">Chưa có nội dung khám phá</h2>
                <p class="text-sm text-slate-500 max-w-md mx-auto mt-2">
                    Hãy quay lại sau hoặc truy cập Trang chủ để xem bài viết mới nhất.
                </p>
                <a href="/" class="inline-flex items-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-xs transition-colors mt-4">
                    <?= $view->icon('Home', 'w-4 h-4 mr-2') ?>
                    Trang chủ
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>
