<?php
/**
 * Author profile page — /author/{id}.
 *
 * Facebook-style profile header (cover, overlapping avatar, name, counts,
 * follow/message actions) above the same 3-column layout and SSR feed as
 * the home page, restricted to this author's posts. The CSR continuation
 * mounts at #author-feed-csr and pages through GET /api/feed?author={id}
 * (assets/frontend/social-feed.js).
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var array<string, mixed> $profile
 * @var array<string, mixed> $author Alias of $profile (kept for older includes).
 * @var array<string, mixed> $home
 */
$authorName = (string) ($profile['name'] ?? 'Độc giả');
$authorAvatar = (string) ($profile['avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150');
$authorId = (string) ($profile['id'] ?? '');
$authorBadge = (string) ($profile['badge'] ?? '');
$authorVerified = !empty($profile['verified']);
$authorCover = (string) ($profile['cover'] ?? '');
$authorBio = (string) ($profile['bio'] ?? '');
$joinedLabel = (string) ($profile['joinedLabel'] ?? '');
$postCount = (int) ($profile['postCount'] ?? 0);
$followerCount = (int) ($profile['followerCount'] ?? 0);
$followingCount = (int) ($profile['followingCount'] ?? 0);
$isFollowing = !empty($profile['isFollowing']);
$isSelf = !empty($profile['isSelf']);
$posts = is_array($profile['posts'] ?? null) ? $profile['posts'] : [];
$fmt = static fn (int $n): string => number_format($n, 0, ',', '.');
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800 relative">
    <!-- PROFILE HEADER (Facebook-style) -->
    <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 pt-3 sm:pt-6">
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <?php if ($authorCover !== ''): ?>
                <div class="relative h-44 sm:h-56 lg:h-64 bg-slate-200">
                    <img src="<?= $view->e($authorCover) ?>"
                         alt="Ảnh bìa của <?= $view->e($authorName) ?>"
                         loading="lazy"
                         class="absolute inset-0 w-full h-full object-cover">
                    <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-black/35 to-transparent"></div>
                </div>
            <?php endif; ?>

            <div class="px-4 sm:px-6 pb-5">
                <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <div class="relative z-10 shrink-0 -mt-16 sm:-mt-20">
                        <img src="<?= $view->e($authorAvatar) ?>"
                             alt="<?= $view->e($authorName) ?>"
                             loading="lazy"
                             class="w-32 h-32 sm:w-40 sm:h-40 rounded-full object-cover border-4 border-white shadow-md bg-white">
                    </div>

                    <div class="flex-1 min-w-0 sm:pb-1">
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight truncate">
                            <?= $view->e($authorName) ?>
                            <?php if ($authorVerified): ?>
                                <span class="inline-flex text-blue-600 align-middle ml-1" title="Tài khoản đã xác thực">
                                    <?= $view->icon('CheckCircle2', 'w-6 h-6 fill-blue-100 text-blue-600') ?>
                                </span>
                            <?php endif; ?>
                        </h1>

                        <?php if ($authorBadge !== ''): ?>
                            <span class="inline-flex items-center gap-1.5 mt-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200">
                                <?= $view->icon('BadgeCheck', 'w-3.5 h-3.5') ?>
                                <?= $view->e($authorBadge) ?>
                            </span>
                        <?php endif; ?>

                        <?php if ($authorBio !== ''): ?>
                            <p class="mt-1.5 text-sm text-slate-600 leading-relaxed"><?= $view->e($authorBio) ?></p>
                        <?php endif; ?>

                        <p class="mt-1.5 text-sm text-slate-500 font-medium">
                            <span class="font-bold text-slate-800 tabular-nums"><?= $fmt($postCount) ?></span> bài viết
                            <span class="mx-1 text-slate-300">•</span>
                            <span class="font-bold text-slate-800 tabular-nums" data-follower-count><?= $fmt($followerCount) ?></span> người theo dõi
                            <span class="mx-1 text-slate-300">•</span>
                            <span class="font-bold text-slate-800 tabular-nums"><?= $fmt($followingCount) ?></span> đang theo dõi
                        </p>

                        <?php if ($joinedLabel !== ''): ?>
                            <p class="mt-1 text-xs text-slate-400 font-medium flex items-center gap-1.5">
                                <?= $view->icon('Calendar', 'w-3.5 h-3.5') ?>
                                <?= $view->e($joinedLabel) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="flex gap-2 w-full sm:w-auto shrink-0 sm:pb-2">
                        <?php if ($isSelf): ?>
                            <button type="button" data-island="toast" data-toast="Tính năng chỉnh sửa trang cá nhân đang phát triển"
                                    class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-xs transition-colors cursor-pointer">
                                <?= $view->icon('Pencil', 'w-4 h-4') ?>
                                Chỉnh sửa trang cá nhân
                            </button>
                        <?php else: ?>
                            <button type="button" data-follow-author="<?= $view->e($authorId) ?>"
                                    data-following="<?= $isFollowing ? 'true' : 'false' ?>"
                                    class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-sm font-bold shadow-xs transition-colors cursor-pointer <?= $isFollowing ? 'bg-slate-100 hover:bg-slate-200 text-slate-800' : 'bg-blue-600 hover:bg-blue-700 text-white' ?>">
                                <span data-follow-icon-on class="inline-flex<?= $isFollowing ? '' : ' hidden' ?>"><?= $view->icon('Check', 'w-4 h-4') ?></span>
                                <span data-follow-icon-off class="inline-flex<?= $isFollowing ? ' hidden' : '' ?>"><?= $view->icon('Plus', 'w-4 h-4') ?></span>
                                <span data-follow-label><?= $isFollowing ? 'Đang theo dõi' : 'Theo dõi' ?></span>
                            </button>
                            <a href="/messages"
                               class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-bold shadow-xs transition-colors">
                                <?= $view->icon('MessageCircle', 'w-4 h-4') ?>
                                Nhắn tin
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- 3-COLUMN DESKTOP LAYOUT (same shell as the home feed) -->
    <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 py-3 sm:py-6 pb-24 md:pb-6 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-5 items-start">

        <!-- LEFT COLUMN -->
        <?= $view->partial('sidebar-left', ['home' => $home]) ?>

        <!-- MIDDLE COLUMN -->
        <main class="col-span-1 lg:col-span-6 xl:col-span-6 space-y-4">
            <?php if ($isSelf): ?>
                <?= $view->partial('composer', ['currentUser' => $home['currentUser']]) ?>
            <?php endif; ?>

            <!-- SSR Author Feed — same post partials and dispatch as home.php. -->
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
                        <?= $view->icon('BookOpen', 'w-6 h-6') ?>
                    </div>
                    <?php if ($isSelf): ?>
                        <p class="font-bold text-sm text-slate-900">Bạn chưa có bài viết nào</p>
                        <p class="text-xs text-slate-500">Hãy chia sẻ bài viết đầu tiên của bạn với cộng đồng BookOwl.</p>
                    <?php else: ?>
                        <p class="font-bold text-sm text-slate-900">Chưa có bài viết nào</p>
                        <p class="text-xs text-slate-500"><?= $view->e($authorName) ?> chưa chia sẻ bài viết nào.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- CSR mount point — SSR renders the author's first feed page;
                 assets/frontend/social-feed.js continues from
                 data-feed-offset via GET /api/feed?author={id}. -->
            <div id="author-feed-csr" data-feed-offset="<?= (int) ($profile['feedOffset'] ?? count($posts)) ?>" data-feed-limit="8" data-author="<?= $view->e($authorId) ?>" class="space-y-4"></div>
        </main>

        <!-- RIGHT COLUMN -->
        <?= $view->partial('sidebar-right', ['home' => $home]) ?>

    </div>
</div>

<?php if (!$isSelf): ?>
<script>
/**
 * Follow toggle — POST /api/follow/{authorId} toggles bow_user_follows and
 * returns the new state; update the header button + follower count in place.
 */
(function () {
    'use strict';

    var button = document.querySelector('[data-follow-author]');
    if (!button) {
        return;
    }

    var authorId = button.getAttribute('data-follow-author') || '';
    var label = button.querySelector('[data-follow-label]');
    var iconOn = button.querySelector('[data-follow-icon-on]');
    var iconOff = button.querySelector('[data-follow-icon-off]');
    var countEl = document.querySelector('[data-follower-count]');
    var toastTimer = null;

    function showToast(message) {
        var toast = document.getElementById('bookowl-toast');
        if (!toast) {
            window.alert(message);
            return;
        }
        toast.textContent = message;
        toast.classList.remove('hidden');
        if (toastTimer) {
            clearTimeout(toastTimer);
        }
        toastTimer = setTimeout(function () {
            toast.classList.add('hidden');
        }, 2600);
    }

    function applyState(following, followers) {
        button.setAttribute('data-following', following ? 'true' : 'false');
        if (label) {
            label.textContent = following ? 'Đang theo dõi' : 'Theo dõi';
        }
        if (iconOn) {
            iconOn.classList.toggle('hidden', !following);
        }
        if (iconOff) {
            iconOff.classList.toggle('hidden', following);
        }
        button.classList.remove('bg-blue-600', 'hover:bg-blue-700', 'text-white', 'bg-slate-100', 'hover:bg-slate-200', 'text-slate-800');
        if (following) {
            button.classList.add('bg-slate-100', 'hover:bg-slate-200', 'text-slate-800');
        } else {
            button.classList.add('bg-blue-600', 'hover:bg-blue-700', 'text-white');
        }
        if (countEl && typeof followers === 'number') {
            countEl.textContent = followers.toLocaleString('vi-VN');
        }
    }

    button.addEventListener('click', function () {
        if (button.disabled) {
            return;
        }
        button.disabled = true;
        fetch('/api/follow/' + encodeURIComponent(authorId), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data || {} };
                });
            })
            .then(function (result) {
                if (result.ok && result.data.ok) {
                    applyState(!!result.data.following, result.data.followers);
                    showToast(result.data.following ? 'Đã theo dõi tác giả.' : 'Đã hủy theo dõi tác giả.');
                } else {
                    showToast(result.data.error || 'Không cập nhật được trạng thái theo dõi.');
                }
            })
            .catch(function () {
                showToast('Không cập nhật được trạng thái theo dõi. Vui lòng thử lại.');
            })
            .finally(function () {
                button.disabled = false;
            });
    });
})();
</script>
<?php endif; ?>
