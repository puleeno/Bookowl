<?php
/**
 * Home feeds page — assembled from HomeView.tsx 3-column layout.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $home
 */
$stats = $home['stats'];
$posts = $home['posts'];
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
                <?php foreach ($stats as $stat): ?>
                    <button type="button" data-island="toast" data-toast="<?= $view->e($stat['label']) ?>: <?= $view->e($stat['value']) ?>"
                            class="bg-slate-50/80 hover:bg-blue-50/50 transition-colors p-3 sm:p-4 rounded-2xl border border-slate-100 cursor-pointer space-y-1.5 sm:space-y-2 active:scale-98 text-left">
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                            <?= $view->icon($stat['icon'], 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
                        </div>
                        <div>
                            <p class="text-[11px] sm:text-xs text-slate-500 font-medium"><?= $view->e($stat['label']) ?></p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5"><?= $view->e($stat['value']) ?></p>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Mobile Quick Category & Trending Chips -->
            <?= $view->partial('mobile-chips', ['home' => $home]) ?>

            <!-- Active Users / Stories Row -->
            <?= $view->partial('stories', ['home' => $home]) ?>

            <!-- Post Creation Box -->
            <?= $view->partial('composer') ?>

            <!-- FEED POST 1: Atomic Habits Review -->
            <?= $view->partial('feed-atomic') ?>

            <!-- QUOTE BANNER -->
            <?= $view->partial('feed-quote') ?>

            <!-- FORMAT 1: AUDIO / PODCAST -->
            <?= $view->partial('feed-audio') ?>

            <!-- FORMAT 2: VIDEO REVIEW -->
            <?= $view->partial('feed-video') ?>

            <!-- FORMAT 3: SÁCH MỚI & NỔI BẬT -->
            <?= $view->partial('feed-books', ['home' => $home]) ?>

            <!-- FORMAT 4: SPONSORED / AD CARD -->
            <?= $view->partial('feed-ad') ?>

            <!-- Additional Community Posts from Data Provider -->
            <?php foreach ($posts as $post): ?>
                <?= $view->partial('post-card', ['post' => $post]) ?>
            <?php endforeach; ?>
        </main>

        <!-- RIGHT COLUMN -->
        <?= $view->partial('sidebar-right', ['home' => $home]) ?>

    </div>
</div>
