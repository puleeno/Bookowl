/**
 * BookOwl Social Feed CSR Client
 * SSR renders the first feed page for SEO — including the interleaved
 * "Sách Mới & Nổi Bật" book blocks (one after every 4th post). This script
 * continues appending from GET /api/feed, which repeats the same GLOBAL
 * cadence, so blocks stay evenly spaced no matter where a page boundary
 * falls. Pagination advances by raw post count (postCount); book blocks
 * never move the offset.
 */
(function () {
    'use strict';

    var FEED_ENDPOINT = '/api/feed';
    var CSR_APP_ID = 'csr-app';
    // Author profile pages mount their continuation feed under a distinct
    // id so the compiled islands app (which mounts #csr-app with the
    // global feed) never hijacks an author's own post list.
    var AUTHOR_FEED_ID = 'author-feed-csr';
    var DEFAULT_LIMIT = 8;

    var appEl = document.getElementById(CSR_APP_ID) || document.getElementById(AUTHOR_FEED_ID);
    if (!appEl) {
        return;
    }

    var offset = parseInt(appEl.getAttribute('data-feed-offset') || '0', 10) || 0;
    var limit = parseInt(appEl.getAttribute('data-feed-limit') || String(DEFAULT_LIMIT), 10) || DEFAULT_LIMIT;
    var feed = appEl.getAttribute('data-feed') || 'all';
    var author = appEl.getAttribute('data-author') || '';
    var loading = false;
    var done = false;

    // Composer prepends new posts into the SSR list above (bookowl:post-created),
    // shifting the global feed by one raw post — keep this closure's cursor in
    // sync so load-more doesn't repeat or skip posts at the SSR/CSR boundary.
    document.addEventListener('bookowl:post-created', function () {
        offset += 1;
    });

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

    /**
     * "Sách Mới & Nổi Bật" block — CSR mirror of
     * resources/views/frontend/partials/feed-books.php (FORMAT 3).
     */
    function renderBooksBlock(post) {
        var books = Array.isArray(post.books) ? post.books : [];
        if (!books.length) {
            return '';
        }

        var starSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-star w-3 h-3 fill-amber-400 text-amber-400" aria-hidden="true"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"></path></svg>';
        var stars = '';
        for (var i = 0; i < 5; i++) {
            stars += starSvg;
        }

        var html = [
            '<div class="space-y-3 pt-1">',
            '<h2 class="text-lg font-black text-slate-900 tracking-tight">' + escapeHtml(post.title || 'Sách Mới & Nổi Bật') + '</h2>',
            '<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5">'
        ];

        books.forEach(function (book) {
            var price = Number(book.price || 0);
            var href = book.slug ? '/books/' + book.slug : '';
            var coverClass = 'w-20 h-28 sm:w-full sm:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100 relative flex-shrink-0';
            var coverImg = '<img src="' + escapeAttr(book.image || '') + '" alt="' + escapeHtml(book.title || '') + '" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">';
            var titleHtml = href
                ? '<a href="' + escapeAttr(href) + '" class="hover:text-blue-600 transition-colors">' + escapeHtml(book.title || '') + '</a>'
                : escapeHtml(book.title || '');
            html.push(
                '<div class="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs flex sm:flex-col justify-between gap-3 group hover:border-blue-300 transition-colors">',
                href
                    ? '<a href="' + escapeAttr(href) + '" class="' + coverClass + ' block">' + coverImg + '</a>'
                    : '<div class="' + coverClass + '">' + coverImg + '</div>',
                '<div class="flex-1 flex flex-col justify-between min-w-0">',
                '<div class="space-y-1">',
                '<h4 class="font-bold text-sm text-slate-900 leading-tight truncate">' + titleHtml + '</h4>',
                '<p class="text-xs text-slate-500 font-medium">' + escapeHtml(book.author || '') + '</p>',
                '<div class="flex text-amber-400 text-xs">' + stars + '</div>',
                '</div>',
                '<div class="flex items-center justify-between pt-2">',
                '<span class="font-bold text-blue-600 text-sm tabular-nums">' + (price > 0 ? price.toLocaleString('vi-VN') + 'đ' : '') + '</span>',
                '<button type="button" data-island="toast" data-toast="Mua ngay: ' + escapeAttr(book.title || '') + '" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-xs rounded-xl shadow-xs transition-all cursor-pointer">Mua Ngay</button>',
                '</div>',
                '</div>',
                '</div>'
            );
        });

        html.push('</div>', '</div>');
        return html.join('');
    }

    function renderPost(post) {
        if (post && post.type === 'books_block') {
            return renderBooksBlock(post);
        }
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
        if (html) {
            list.insertAdjacentHTML('beforeend', html);
        }
    }

    function loadMore() {
        if (loading || done) return;
        loading = true;
        setStatus('loading');

        var url = FEED_ENDPOINT + '?limit=' + encodeURIComponent(limit) + '&offset=' + encodeURIComponent(offset);
        if (author) {
            url += '&author=' + encodeURIComponent(author);
        } else if (feed === 'following') {
            url += '&feed=' + encodeURIComponent(feed);
        }
        fetch(url, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(function (data) {
                var posts = (data && data.posts) || [];
                // postCount = raw posts only (book blocks don't paginate).
                var postCount = typeof data.postCount === 'number' ? data.postCount : posts.length;
                if (!posts.length) {
                    done = true;
                    setStatus(offset > 0 ? 'done' : 'idle');
                    return;
                }
                appendPosts(posts);
                offset += postCount;
                if (postCount < limit) {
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
