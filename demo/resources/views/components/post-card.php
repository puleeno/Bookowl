<?php
/** @var array<string,mixed> $post */
/** @var array<string,mixed>|null $bookInfo */
$bookInfo = $bookInfo ?? ($post['book_info'] ?? null);
$author = (string)($post['author'] ?? 'Người dùng');
$avatar = (string)($post['author_avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=200');
$content = (string)($post['content'] ?? '');
$image = (string)($post['image'] ?? '');
$likes = (int)($post['stats']['likes'] ?? 0);
$commentsCount = (int)($post['stats']['comments_count'] ?? 0);
$timeAgo = (string)($post['time_ago'] ?? 'Vừa xong');
$isLiked = !empty($post['stats']['is_liked']);
$isSaved = !empty($post['stats']['is_saved']);
?>
<article class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="p-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full overflow-hidden ring-2 ring-gray-100">
                <img src="<?= htmlspecialchars($avatar, ENT_QUOTES,'UTF-8') ?>" alt="<?= htmlspecialchars($author, ENT_QUOTES,'UTF-8') ?>" class="w-full h-full object-cover">
            </div>
            <div>
                <p class="font-semibold text-gray-900 text-sm leading-tight"><?= htmlspecialchars($author, ENT_QUOTES,'UTF-8') ?></p>
                <p class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars($timeAgo, ENT_QUOTES,'UTF-8') ?></p>
            </div>
        </div>
        <button class="w-9 h-9 flex items-center justify-center rounded-full hover:bg-gray-100">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
        </button>
    </div>
    <?php if ($content !== ''): ?>
    <div class="px-4 pb-3">
        <p class="text-gray-800 leading-relaxed whitespace-pre-wrap"><?= htmlspecialchars($content, ENT_QUOTES,'UTF-8') ?></p>
    </div>
    <?php endif; ?>
    <?php if ($image !== ''): ?>
    <div class="aspect-video bg-gray-100 overflow-hidden">
        <img src="<?= htmlspecialchars($image, ENT_QUOTES,'UTF-8') ?>" alt="Post image" class="w-full h-full object-cover">
    </div>
    <?php endif; ?>
    <?php if ($bookInfo): ?>
    <div class="mx-4 my-3 p-3 border border-gray-200 rounded-xl bg-gray-50 flex items-center gap-3">
        <div class="w-14 h-20 rounded-lg overflow-hidden shadow-sm flex-shrink-0">
            <img src="<?= htmlspecialchars((string)($bookInfo['cover'] ?? ''), ENT_QUOTES,'UTF-8') ?>" alt="<?= htmlspecialchars((string)($bookInfo['title'] ?? ''), ENT_QUOTES,'UTF-8') ?>" class="w-full h-full object-cover">
        </div>
        <div class="flex-1 min-w-0">
            <h4 class="font-semibold text-gray-900 text-sm line-clamp-2"><?= htmlspecialchars((string)($bookInfo['title'] ?? ''), ENT_QUOTES,'UTF-8') ?></h4>
            <p class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars((string)($bookInfo['author'] ?? ''), ENT_QUOTES,'UTF-8') ?></p>
            <p class="text-sm font-semibold text-blue-600 mt-1"><?= number_format((int)($bookInfo['price'] ?? 0),0,',','.') ?>₫</p>
        </div>
        <button class="h-9 px-3 rounded-lg bg-blue-600 text-white text-sm font-medium shadow-sm hover:bg-blue-700" data-action="buy-book" data-book='<?= json_encode($bookInfo, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) ?>'>Mua ngay</button>
    </div>
    <?php endif; ?>
    <div class="px-4 py-2 flex items-center justify-between border-t border-gray-100">
        <div class="flex items-center gap-1">
            <button class="flex items-center gap-1.5 h-9 px-2 rounded-lg hover:bg-gray-50 transition-colors <?= $isLiked ? 'text-red-600' : 'text-gray-600' ?>" data-action="like" data-post-id="<?= htmlspecialchars((string)($post['id'] ?? ''), ENT_QUOTES,'UTF-8') ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="<?= $isLiked ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                <span class="text-sm"><?= $likes ?></span>
            </button>
            <button class="flex items-center gap-1.5 h-9 px-2 rounded-lg hover:bg-gray-50 transition-colors text-gray-600" data-action="comments" data-post-id="<?= htmlspecialchars((string)($post['id'] ?? ''), ENT_QUOTES,'UTF-8') ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                <span class="text-sm"><?= $commentsCount ?></span>
            </button>
            <button class="flex items-center gap-1.5 h-9 px-2 rounded-lg hover:bg-gray-50 transition-colors text-gray-600">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" x2="12" y1="2" y2="15"/></svg>
            </button>
        </div>
        <button class="w-9 h-9 flex items-center justify-center rounded-lg hover:bg-gray-50 transition-colors <?= $isSaved ? 'text-blue-600' : 'text-gray-600' ?>" data-action="save" data-post-id="<?= htmlspecialchars((string)($post['id'] ?? ''), ENT_QUOTES,'UTF-8') ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="<?= $isSaved ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
        </button>
    </div>
</article>