<?php
/**
 * Post creation box from HomeView.tsx.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $currentUser
 */
$currentUser = $currentUser ?? ['id' => '', 'name' => 'Bạn', 'avatar' => ''];
$composerAvatar = (string) ($currentUser['avatar'] ?? '');
if ($composerAvatar === '') {
    $composerAvatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120';
}
$composerName = (string) ($currentUser['name'] ?? 'Bạn');
$actions = [
    ['icon' => 'Plus', 'label' => 'Thêm ảnh', 'iconClass' => 'text-blue-600', 'mode' => 'image'],
    ['icon' => 'Quote', 'label' => 'Quote', 'iconClass' => 'text-amber-500', 'mode' => 'quote'],
    ['icon' => 'Star', 'label' => 'Review', 'iconClass' => 'text-amber-500', 'mode' => 'review'],
    ['icon' => 'BookOpen', 'label' => 'Link sách', 'iconClass' => 'text-blue-600', 'mode' => 'book'],
];
?>
<div class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 shadow-2xs space-y-2.5 sm:space-y-3">
    <div class="flex items-center space-x-2.5 sm:space-x-3">
        <img src="<?= $view->e($composerAvatar) ?>"
             alt="<?= $view->e($composerName) ?>"
             class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover flex-shrink-0">
        <button type="button" data-compose="status"
                class="flex-1 text-left px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full bg-slate-100/80 hover:bg-slate-200/70 text-xs text-slate-400 font-medium transition-colors cursor-pointer truncate">
            Bạn đang đọc gì hôm nay?
        </button>
    </div>

    <div class="pt-2 border-t border-slate-100 grid grid-cols-4 gap-1 text-[11px] sm:text-xs text-slate-600 font-semibold text-center">
        <?php foreach ($actions as $action): ?>
            <button type="button" data-compose="<?= $view->e($action['mode']) ?>"
                    class="flex items-center justify-center gap-1 hover:text-blue-600 py-1.5 px-1 rounded-lg transition-colors cursor-pointer">
                <span class="inline-flex flex-shrink-0"><?= $view->icon($action['icon'], 'w-3.5 h-3.5 sm:w-4 sm:h-4 ' . $action['iconClass']) ?></span>
                <span class="truncate"><?= $view->e($action['label']) ?></span>
            </button>
        <?php endforeach; ?>
    </div>
</div>
<script>
/**
 * Composer CSR bootstrap — SSR renders the buttons; the composer island
 * (assets/frontend/composer.js) is injected lazily on the first click.
 */
(function () {
    'use strict';

    function openComposer(mode) {
        if (window.BookOwlComposer) {
            window.BookOwlComposer.open(mode);
            return;
        }
        var script = document.createElement('script');
        script.src = '/assets/frontend/composer.js';
        script.onload = function () {
            if (window.BookOwlComposer) {
                window.BookOwlComposer.open(mode);
            }
        };
        script.onerror = function () {
            window.alert('Không tải được trình soạn bài. Vui lòng thử lại.');
        };
        document.head.appendChild(script);
    }

    function boot() {
        document.querySelectorAll('[data-compose]').forEach(function (button) {
            button.addEventListener('click', function () {
                openComposer(button.getAttribute('data-compose') || 'status');
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
