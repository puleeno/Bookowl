<?php
/** @var array<string,mixed> $book */
$title = (string)($book['post_title'] ?? $book['title'] ?? '');
$author = (string)($book['author_name'] ?? $book['author'] ?? '');
$price = (int)($book['unit_price'] ?? $book['price'] ?? 0);
$cover = (string)($book['cover'] ?? 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=300');
$rating = (float)($book['rating_avg'] ?? 4.5);
?>
<div class="flex items-start gap-3 p-2 rounded-xl hover:bg-gray-50 transition-colors cursor-pointer">
    <div class="w-12 h-16 rounded-lg overflow-hidden shadow-sm flex-shrink-0">
        <img src="<?= htmlspecialchars($cover, ENT_QUOTES,'UTF-8') ?>" alt="<?= htmlspecialchars($title, ENT_QUOTES,'UTF-8') ?>" class="w-full h-full object-cover">
    </div>
    <div class="flex-1 min-w-0">
        <h4 class="font-medium text-gray-900 text-sm line-clamp-2 leading-tight"><?= htmlspecialchars($title, ENT_QUOTES,'UTF-8') ?></h4>
        <p class="text-xs text-gray-500 mt-0.5 truncate"><?= htmlspecialchars($author, ENT_QUOTES,'UTF-8') ?></p>
        <div class="flex items-center justify-between mt-1">
            <p class="text-sm font-semibold text-blue-600"><?= number_format($price,0,',','.') ?>₫</p>
            <div class="flex items-center gap-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="#f59e0b" stroke="#f59e0b" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <span class="text-xs text-gray-600"><?= number_format($rating,1,',','.') ?></span>
            </div>
        </div>
    </div>
</div>