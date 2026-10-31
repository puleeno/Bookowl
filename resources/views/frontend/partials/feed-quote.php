<?php
/**
 * Quote banner from HomeView.tsx.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed>|null $post
 */
$quote = !empty($post['content']) ? $post['content'] : '"Đọc sách hay cũng giống như trò chuyện với những bộ óc tinh túy nhất của những thế kỷ đã trôi qua."';
$author = $post['payload']['quote_author'] ?? ($post['quote_author'] ?? 'Descartes');
?>
<div class="bg-blue-600 rounded-2xl p-6 sm:p-7 text-white shadow-sm space-y-3">
    <p class="text-base sm:text-lg font-medium italic leading-relaxed text-blue-50">
        <?= $view->e($quote) ?>
    </p>
    <p class="text-right text-xs sm:text-sm font-semibold text-blue-200">- <?= $view->e($author) ?></p>
</div>
