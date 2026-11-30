<?php
/**
 * Home feeds page — assembled from HomeView.tsx 3-column layout.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$stats = $home['stats'];
$posts = $home['posts'];
$isFollowing = (string) ($home['feed'] ?? 'all') === 'following';
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <!-- 3-COLUMN DESKTOP LAYOUT -->
    <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">

        <!-- LEFT COLUMN -->
        <?= $view->partial('sidebar-left', ['home' => $home]) ?>

        <!-- MIDDLE COLUMN -->
        <main class="col-span-1 lg:col-span-6 xl:col-span-6 space-y-4">
            <!-- Greeting Title -->
            <div>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    <?= $view->e($home['greeting']) ?>
                </h1>
            </div>

            <!-- 4 Quick Stat Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
                <?php
                // Only render a stat card as a real link when its target route
                // exists; the DB-driven stats also carry future hrefs
                // (/reviews, /reading) that would 404 today.
                $linkableStats = ['/orders', '/bookshelf'];
                ?>
                <?php foreach ($stats as $stat): ?>
                    <?php $statHref = in_array((string) ($stat['href'] ?? ''), $linkableStats, true) ? (string) $stat['href'] : ''; ?>
                    <?php if ($statHref !== ''): ?>
                        <a href="<?= $view->e($statHref) ?>"
                           class="block bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98 text-left">
                    <?php else: ?>
                        <button type="button" data-island="toast" data-toast="<?= $view->e($stat['label']) ?>: <?= $view->e($stat['value']) ?>"
                                class="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98 text-left">
                    <?php endif; ?>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                            <?= $view->icon($stat['icon'], 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
                        </div>
                        <div>
                            <p class="text-[11px] sm:text-xs text-slate-500 font-medium"><?= $view->e($stat['label']) ?></p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5"><?= $view->e($stat['value']) ?></p>
                        </div>
                    <?php if ($statHref !== '' && $statHref !== '#'): ?>
                        </a>
                    <?php else: ?>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <!-- Mobile Quick Category & Trending Chips -->
            <?= $view->partial('mobile-chips', ['home' => $home]) ?>

            <!-- Active Users / Stories Row -->
            <?= $view->partial('stories', ['home' => $home]) ?>

            <!-- Post Creation Box (SSR) -->
            <?= $view->partial('composer', ['currentUser' => $home['currentUser']]) ?>

            <!-- SSR Feed Posts — real data from FeedDataProvider, with
                 "Sách Mới & Nổi Bật" book blocks interleaved after every
                 4th post (same cadence as the CSR /api/feed pages). -->
            <div id="feed-list" class="space-y-4">
            <?php foreach ($posts as $post):
                $postType = (string) ($post['type'] ?? 'status');
                $hasMediaUrl = !empty($post['media_url']);
                $hasEmbedUrl = !empty($post['embed_url']);
                $isAudio = $postType === 'audio' || !empty($post['payload']['audio_title']) || ($hasMediaUrl && !$hasEmbedUrl);
                $isVideo = $postType === 'video' || !empty($post['payload']['subtitle']) || $hasEmbedUrl;
                $isQuote = $postType === 'quote' || !empty($post['payload']['quote_author']);
                $isAd    = $postType === 'ad' || !empty($post['payload']['is_ad']);
            ?>
                <?php if ($postType === 'books_block'): ?>
                    <?= $view->partial('feed-books', [
                        'post' => $post,
                        'books' => $post['books'] ?? [],
                        'title' => $post['title'] ?? 'Sách Mới & Nổi Bật',
                        'home' => $home,
                    ]) ?>
                <?php elseif ($postType === 'passing_block'): ?>
                    <?= $view->partial('feed-passing', [
                        'post' => $post,
                        'books' => $post['books'] ?? [],
                        'title' => $post['title'] ?? 'Sách bán lại',
                        'home' => $home,
                    ]) ?>
                <?php elseif ($isAudio): ?>
                    <?= $view->partial('feed-audio', ['post' => $post]) ?>
                <?php elseif ($isVideo): ?>
                    <?= $view->partial('feed-video', ['post' => $post]) ?>
                <?php elseif ($isQuote): ?>
                    <?= $view->partial('feed-quote', ['post' => $post]) ?>
                <?php elseif ($isAd): ?>
                    <?= $view->partial('feed-ad', ['post' => $post]) ?>
                <?php else: ?>
                    <?= $view->partial('post-card', ['post' => $post]) ?>
                <?php endif; ?>
            <?php endforeach; ?>
            </div>

            <?php if (empty($posts)): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-8 shadow-2xs text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                        <?= $view->icon($isFollowing ? 'Users' : 'BookOpen', 'w-6 h-6') ?>
                    </div>
                    <?php if ($isFollowing): ?>
                        <p class="font-bold text-sm text-slate-900">Bạn chưa theo dõi ai</p>
                        <p class="text-xs text-slate-500">Theo dõi độc giả khác để xem bài viết của họ tại đây.</p>
                        <a href="/" class="inline-block px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition-colors">Khám phá cộng đồng</a>
                    <?php else: ?>
                        <p class="font-bold text-sm text-slate-900">Chưa có bài viết nào</p>
                        <p class="text-xs text-slate-500">Hãy là người đầu tiên chia sẻ bài viết trong cộng đồng!</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- CSR mount point — SSR renders the first feed page for SEO,
                 the SolidJS app continues from data-feed-offset via GET
                 /api/feed (same block cadence, appended below). -->
            <div id="csr-app" data-feed-offset="<?= (int) ($home['feedOffset'] ?? count($posts)) ?>" data-feed-limit="8" data-feed="<?= $view->e($isFollowing ? 'following' : 'all') ?>" class="space-y-4"></div>
        </main>

        <!-- RIGHT COLUMN -->
        <?= $view->partial('sidebar-right', ['home' => $home]) ?>

    </div>
</div>
