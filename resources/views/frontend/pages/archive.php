<?php
/**
 * Archive / taxonomy listing page.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed>|null $term
 * @var list<array<string, mixed>> $posts
 * @var array<string, mixed> $home
 */
$termName = '';
if (is_array($term)) {
    $termName = (string) ($term['name'] ?? ($term['slug'] ?? ''));
}
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <div class="max-w-3xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 space-y-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                <?= $termName !== '' ? $view->e($termName) : 'Bài viết mới nhất' ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1"><?= count($posts) ?> bài viết</p>
        </div>

        <div class="space-y-4">
            <?php if ($posts === []): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-8 shadow-2xs text-center space-y-3">
                    <p class="font-bold text-sm text-slate-900">Chưa có bài viết nào</p>
                    <a href="/" class="inline-block px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all">
                        Về trang chủ
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <?= $view->partial('post-card', ['post' => $post]) ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
