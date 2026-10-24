/**
 * BookOwl Social Feed CSR Client
 * Fetches posts from the GraphQL endpoint (/graphql) and hydrates #csr-app.
 *
 * Falls back gracefully: if GraphQL is unavailable, the SSR-rendered
 * content (from FeedDataProvider) remains visible.
 */
(function () {
    'use strict';

    var GRAPHQL_ENDPOINT = '/graphql';
    var CSR_APP_ID = 'csr-app';
    var FEED_LIMIT = 10;

    var appEl = document.getElementById(CSR_APP_ID);
    if (!appEl) {
        return;
    }

    // If the server already rendered posts into #csr-app, don't hydrate.
    if (appEl.children.length > 0) {
        return;
    }

    function showLoading() {
        appEl.innerHTML = [
            '<div class="flex flex-col items-center justify-center py-12 text-slate-500">',
            '<div class="w-8 h-8 border-3 border-slate-200 border-t-slate-900 rounded-full animate-spin mb-3"></div>',
            '<p class="text-sm font-medium">Đang tải tin tức...</p>',
            '</div>',
        ].join('');
    }

    function showError(message) {
        appEl.innerHTML = [
            '<div class="flex flex-col items-center justify-center py-12 text-slate-500">',
            '<p class="text-sm font-medium mb-2">' + escapeHtml(message) + '</p>',
            '<button id="feed-retry" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm hover:bg-blue-700 transition-colors">Thử lại</button>',
            '</div>',
        ].join('');
        document.getElementById('feed-retry')?.addEventListener('click', loadFeed);
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatTimeAgo(dateStr) {
        if (!dateStr) return 'Vừa mới đăng';
        var ts = new Date(dateStr).getTime();
        if (isNaN(ts)) return 'Vừa mới đăng';
        var now = Date.now();
        var diff = Math.floor((now - ts) / 1000);
        if (diff < 60) return 'Vừa xong';
        if (diff < 3600) return Math.floor(diff / 60) + ' phút trước';
        if (diff < 86400) return Math.floor(diff / 3600) + ' giờ trước';
        return Math.floor(diff / 86400) + ' ngày trước';
    }

    function renderPost(post) {
        var author = post.author || {};
        var stats = post.stats || {};
        var bookCard = post.bookCard;
        var content = post.content || '';
        var timeAgo = post.timeAgo || '';

        var html = [
            '<article class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 shadow-2xs mb-4">',
            '<div class="flex items-start space-x-3">',
            '<img src="' + escapeAttr(author.avatar || '') + '" alt="' + escapeHtml(author.name || '') + '" class="w-10 h-10 rounded-full object-cover flex-shrink-0">',
            '<div class="flex-1 min-w-0">',
            '<div class="flex items-center space-x-2 mb-1">',
            '<h4 class="font-bold text-xs text-slate-900 truncate">' + escapeHtml(author.name || 'Độc giả') + '</h4>',
            author.verified ? '<span class="text-[10px] bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded">Đã xác thực</span>' : '',
            '</div>',
            '<p class="text-xs text-slate-500 mb-3 leading-relaxed break-words">' + escapeHtml(content) + '</p>',
        ];

        if (bookCard) {
            html.push(
                '<div class="flex items-center space-x-2.5 pt-2 border-t border-slate-50">',
                '<img src="' + escapeAttr(bookCard.image || '') + '" alt="' + escapeHtml(bookCard.title || '') + '" class="w-12 h-16 object-cover rounded-lg flex-shrink-0">',
                '<div class="flex-1 min-w-0">',
                '<h4 class="font-bold text-xs text-slate-900 truncate leading-tight">' + escapeHtml(bookCard.title || '') + '</h4>',
                '<p class="text-[10px] text-slate-500 truncate">' + escapeHtml(bookCard.author || '') + '</p>',
                '<p class="text-xs font-bold text-blue-600 mt-0.5">' + new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(bookCard.price || 0) + '</p>',
                '</div>',
                '</div>'
            );
        }

        html.push(
            '<div class="flex items-center space-x-4 pt-3 border-t border-slate-50">',
            '<button type="button" data-island="like" class="flex items-center space-x-1.5 text-xs text-slate-600 hover:text-blue-600 transition-colors cursor-pointer" title="Thích">',
            '<span class="w-3.5 h-3.5 inline-flex">❤</span>',
            '<span>' + (stats.likes || 0) + '</span>',
            '</button>',
            '<button type="button" data-island="comment" class="flex items-center space-x-1.5 text-xs text-slate-600 hover:text-blue-600 transition-colors cursor-pointer" title="Bình luận">',
            '<span class="w-3.5 h-3.5 inline-flex">💬</span>',
            '<span>' + (stats.commentsCount || 0) + '</span>',
            '</button>',
            '<button type="button" data-island="save" class="flex items-center space-x-1.5 text-xs text-slate-600 hover:text-blue-600 transition-colors cursor-pointer" title="Lưu">',
            '<span class="w-3.5 h-3.5 inline-flex">🔖</span>',
            '<span>' + (stats.shares || 0) + '</span>',
            '</button>',
            '<span class="ml-auto text-[10px] text-slate-400">' + timeAgo + '</span>',
            '</div>',
            '</div>',
            '</div>',
            '</article>'
        );

        return html.join('');
    }

    function renderFeed(posts) {
        if (!posts || posts.length === 0) {
            appEl.innerHTML = '<div class="text-center py-12 text-slate-500 text-sm">Chưa có bài viết nào.</div>';
            return;
        }

        appEl.innerHTML = posts.map(renderPost).join('');
    }

    function loadFeed() {
        showLoading();

        var query = 'query { feed(limit: ' + FEED_LIMIT + ') { id content author { name avatar verified badge } stats { likes commentsCount shares isLiked isSaved } bookCard { title author price image } timeAgo } }';

        fetch(GRAPHQL_ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ query: query }),
            credentials: 'same-origin',
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                if (data.errors) {
                    throw new Error(data.errors[0]?.message || 'GraphQL error');
                }
                var posts = data.data?.feed || [];
                renderFeed(posts);
            })
            .catch(function (err) {
                console.error('Social feed error:', err);
                showError('Không thể tải tin tức: ' + err.message);
            });
    }

    loadFeed();
})();

function escapeAttr(value) {
    return String(value).replace(/"/g, '&quot;');
}
