/**
 * BookOwl Social Feed CSR Client
 * SSR renders initial posts for SEO; this script appends additional posts via /graphql.
 */
(function () {
    'use strict';

    var GRAPHQL_ENDPOINT = '/graphql';
    var CSR_APP_ID = 'csr-app';
    var DEFAULT_LIMIT = 8;

    var appEl = document.getElementById(CSR_APP_ID);
    if (!appEl) {
        return;
    }

    var offset = parseInt(appEl.getAttribute('data-feed-offset') || '0', 10) || 0;
    var limit = parseInt(appEl.getAttribute('data-feed-limit') || String(DEFAULT_LIMIT), 10) || DEFAULT_LIMIT;
    var loading = false;
    var done = false;

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function escapeAttr(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function renderPost(post) {
        var author = post.author || {};
        var stats = post.stats || {};
        var bookCard = post.bookCard;
        var content = post.content || '';
        var timeAgo = post.timeAgo || '';
        var verified = author.verified ? '<span class="text-[10px] bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded">Đã xác thực</span>' : '';

        var html = [
            '<article class="bg-white rounded-2xl border border-slate-200/80 p-3 sm:p-4 shadow-2xs">',
            '<div class="flex items-start space-x-3">',
            '<img src="' + escapeAttr(author.avatar || '') + '" alt="' + escapeHtml(author.name || '') + '" class="w-10 h-10 rounded-full object-cover flex-shrink-0" loading="lazy">',
            '<div class="flex-1 min-w-0">',
            '<div class="flex items-center space-x-2 mb-1">',
            '<h4 class="font-bold text-xs text-slate-900 truncate">' + escapeHtml(author.name || 'Độc giả') + '</h4>',
            verified,
            '</div>',
            '<p class="text-xs text-slate-500 mb-3 leading-relaxed break-words whitespace-pre-line">' + escapeHtml(content) + '</p>'
        ];

        if (bookCard && (bookCard.title || bookCard.image)) {
            var price = Number(bookCard.price || 0);
            var priceText = price > 0 ? new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(price) : '';
            html.push(
                '<div class="flex items-center space-x-2.5 pt-2 border-t border-slate-50 mb-3">',
                '<img src="' + escapeAttr(bookCard.image || '') + '" alt="' + escapeHtml(bookCard.title || '') + '" class="w-12 h-16 object-cover rounded-lg flex-shrink-0" loading="lazy">',
                '<div class="flex-1 min-w-0">',
                '<h4 class="font-bold text-xs text-slate-900 truncate leading-tight">' + escapeHtml(bookCard.title || '') + '</h4>',
                '<p class="text-[10px] text-slate-500 truncate">' + escapeHtml(bookCard.author || '') + '</p>',
                priceText ? '<p class="text-xs font-bold text-blue-600 mt-0.5">' + priceText + '</p>' : '',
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
            '<span class="ml-auto text-[10px] text-slate-400">' + escapeHtml(timeAgo) + '</span>',
            '</div>',
            '</div>',
            '</div>',
            '</article>'
        );

        return html.join('');
    }

    function setStatus(state, message) {
        var el = document.getElementById('csr-feed-status');
        if (!el) return;
        if (state === 'loading') {
            el.innerHTML = '<div class="flex flex-col items-center justify-center py-4 text-slate-500"><div class="w-6 h-6 border-2 border-slate-200 border-t-slate-900 rounded-full animate-spin mb-2"></div><p class="text-xs font-medium">Đang tải thêm...</p></div>';
            return;
        }
        if (state === 'error') {
            el.innerHTML = '<div class="flex flex-col items-center justify-center py-4 text-slate-500"><p class="text-xs font-medium mb-2">' + escapeHtml(message || 'Không thể tải thêm bài viết.') + '</p><button id="csr-feed-retry" type="button" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs hover:bg-blue-700 transition-colors">Thử lại</button></div>';
            var btn = document.getElementById('csr-feed-retry');
            if (btn) btn.addEventListener('click', function () { loadMore(); });
            return;
        }
        if (state === 'done') {
            el.innerHTML = '<div class="text-center py-3 text-[11px] text-slate-400">Đã hiển thị tất cả bài viết.</div>';
            return;
        }
        el.innerHTML = '';
    }

    function appendPosts(posts) {
        var list = document.getElementById('csr-feed-list');
        if (!list) return;
        var html = posts.map(renderPost).join('');
        list.insertAdjacentHTML('beforeend', html);
    }

    function loadMore() {
        if (loading || done) return;
        loading = true;
        setStatus('loading');

        var query = 'query($limit:Int,$offset:Int){ feed(limit:$limit, offset:$offset) { id content author { name avatar verified badge } stats { likes commentsCount shares isLiked isSaved } bookCard { title author price image } timeAgo } }';
        fetch(GRAPHQL_ENDPOINT, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ query: query, variables: { limit: limit, offset: offset } }),
            credentials: 'same-origin'
        })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (data) {
                if (data && data.errors && data.errors.length) {
                    throw new Error((data.errors[0] && data.errors[0].message) || 'GraphQL error');
                }
                var posts = (data && data.data && data.data.feed) || [];
                if (!posts.length) {
                    done = true;
                    setStatus(offset > 0 ? 'done' : 'idle');
                    return;
                }
                appendPosts(posts);
                offset += posts.length;
                if (posts.length < limit) {
                    done = true;
                    setStatus('done');
                } else {
                    setStatus('idle');
                    // auto-load next batch for smooth CSR hydration/append
                    loadMore();
                }
            })
            .catch(function (err) {
                console.error('Social feed CSR error:', err);
                setStatus('error', err && err.message ? err.message : 'Lỗi tải dữ liệu');
            })
            .finally(function () {
                loading = false;
            });
    }

    // Mount CSR append area without touching SSR-rendered posts above
    appEl.innerHTML = '<div id="csr-feed-list" class="space-y-4"></div><div id="csr-feed-status"></div>';
    loadMore();
})();
