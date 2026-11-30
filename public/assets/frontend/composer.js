/**
 * BookOwl Composer CSR island — lazy-loaded on first composer click.
 * SSR (partials/composer.php) renders the buttons; this script renders the
 * modal, submits to POST /api/feed/posts and prepends the new post to the
 * SSR feed list (#feed-list), keeping CSR pagination offset in sync.
 *
 * Exposes window.BookOwlComposer.open(mode) where mode is one of:
 * status | image | quote | review | book
 */
(function () {
    'use strict';

    var API_ENDPOINT = '/api/feed/posts';
    var MAX_CONTENT = 5000;
    var MAX_IMAGES = 4;
    var TOAST_ID = 'bookowl-toast';

    var MODES = [
        { id: 'status', label: 'Trạng thái' },
        { id: 'image', label: 'Ảnh' },
        { id: 'quote', label: 'Quote' },
        { id: 'review', label: 'Review' },
        { id: 'book', label: 'Link sách' },
    ];

    var state = {
        mode: 'status',
        images: [''],
        author: { name: 'Bạn', avatar: '' },
    };

    var els = {};

    /* ---------- helpers ---------- */

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function showToast(message) {
        var toast = document.getElementById(TOAST_ID);
        if (!toast) {
            toast = document.createElement('div');
            toast.id = TOAST_ID;
            toast.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 text-white font-bold text-xs px-4 py-2.5 rounded-full shadow-2xl items-center gap-2 border border-slate-700';
            document.body.appendChild(toast);
        }
        toast.innerHTML = '<span>' + escapeHtml(message) + '</span>';
        toast.style.display = 'flex';
        clearTimeout(toast._hideTimer);
        toast._hideTimer = setTimeout(function () { toast.style.display = 'none'; }, 3000);
    }

    function formatPrice(n) {
        return Number(n || 0).toLocaleString('vi-VN') + 'đ';
    }

    function starRow(rating) {
        var stars = [];
        for (var i = 0; i < 5; i++) {
            stars.push('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="' +
                (i < rating ? 'currentColor' : 'none') +
                '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-star w-4 h-4 ' +
                (i < rating ? 'fill-amber-400 text-amber-400' : 'text-slate-300') +
                '" aria-hidden="true"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"></path></svg>');
        }
        return stars.join('');
    }

    function readAuthor() {
        var trigger = document.querySelector('[data-compose]');
        var box = trigger ? trigger.closest('.bg-white') : null;
        var img = box ? box.querySelector('img') : null;
        if (img) {
            state.author.name = img.getAttribute('alt') || 'Bạn';
            state.author.avatar = img.getAttribute('src') || '';
        }
    }

    /* ---------- modal ---------- */

    function buildModal() {
        var overlay = document.createElement('div');
        overlay.id = 'bookowl-composer';
        overlay.className = 'hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-sm';
        overlay.innerHTML = [
            '<div class="absolute inset-0" data-composer-close></div>',
            '<div class="absolute inset-x-0 bottom-0 sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2 sm:left-1/2 sm:-translate-x-1/2 sm:max-w-lg w-full bg-white rounded-t-3xl sm:rounded-2xl border border-slate-200 shadow-2xl max-h-[92vh] flex flex-col">',
            '  <div class="flex items-center justify-between px-4 py-3 border-b border-slate-100">',
            '    <div class="flex items-center gap-2.5 min-w-0">',
            '      <img data-composer-avatar src="" alt="" class="w-8 h-8 rounded-full object-cover border border-slate-200">',
            '      <div class="min-w-0">',
            '        <p data-composer-name class="font-bold text-sm text-slate-900 truncate"></p>',
            '        <p class="text-[11px] text-slate-400">Đăng bài viết mới</p>',
            '      </div>',
            '    </div>',
            '    <button type="button" data-composer-close class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg transition-colors cursor-pointer" aria-label="Đóng">',
            '      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>',
            '    </button>',
            '  </div>',
            '  <div class="flex gap-1.5 px-4 pt-3 overflow-x-auto">',
            '    <div data-composer-tabs class="flex gap-1.5"></div>',
            '  </div>',
            '  <div class="p-4 space-y-3 overflow-y-auto">',
            '    <textarea data-composer-input rows="4" maxlength="' + MAX_CONTENT + '" placeholder="Bạn đang đọc gì hôm nay?" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-100 resize-none"></textarea>',
            '    <div data-composer-quote class="hidden">',
            '      <input type="text" data-composer-quote-author maxlength="255" placeholder="Tác giả câu quote (không bắt buộc)" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-100">',
            '    </div>',
            '    <div data-composer-review class="hidden">',
            '      <div data-composer-stars class="flex gap-1"></div>',
            '    </div>',
            '    <div data-composer-book class="hidden space-y-2">',
            '      <input type="text" data-composer-book-title maxlength="255" placeholder="Tên sách *" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-100">',
            '      <div class="grid grid-cols-2 gap-2">',
            '        <input type="text" data-composer-book-author maxlength="255" placeholder="Tác giả" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-100">',
            '        <input type="number" data-composer-book-price min="0" step="1000" placeholder="Giá (đ)" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-100">',
            '      </div>',
            '      <input type="url" data-composer-book-image maxlength="2000" placeholder="Link ảnh bìa (không bắt buộc)" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-100">',
            '    </div>',
            '    <div data-composer-images class="hidden space-y-2">',
            '      <div data-composer-image-list class="space-y-2"></div>',
            '      <button type="button" data-composer-add-image class="text-xs font-semibold text-blue-600 hover:text-blue-700 cursor-pointer transition-colors">+ Thêm ảnh</button>',
            '    </div>',
            '  </div>',
            '  <div class="flex items-center justify-between gap-3 px-4 py-3 border-t border-slate-100">',
            '    <span data-composer-count class="text-[11px] text-slate-400 tabular-nums">0/' + MAX_CONTENT + '</span>',
            '    <button type="button" data-composer-submit class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">Đăng bài</button>',
            '  </div>',
            '</div>'
        ].join('');
        document.body.appendChild(overlay);

        els.overlay = overlay;
        els.input = overlay.querySelector('[data-composer-input]');
        els.count = overlay.querySelector('[data-composer-count]');
        els.submit = overlay.querySelector('[data-composer-submit]');
        els.quotePanel = overlay.querySelector('[data-composer-quote]');
        els.quoteAuthor = overlay.querySelector('[data-composer-quote-author]');
        els.reviewPanel = overlay.querySelector('[data-composer-review]');
        els.stars = overlay.querySelector('[data-composer-stars]');
        els.bookPanel = overlay.querySelector('[data-composer-book]');
        els.bookTitle = overlay.querySelector('[data-composer-book-title]');
        els.bookAuthor = overlay.querySelector('[data-composer-book-author]');
        els.bookPrice = overlay.querySelector('[data-composer-book-price]');
        els.bookImage = overlay.querySelector('[data-composer-book-image]');
        els.imagesPanel = overlay.querySelector('[data-composer-images]');
        els.imageList = overlay.querySelector('[data-composer-image-list]');
        els.addImage = overlay.querySelector('[data-composer-add-image]');
        els.tabs = overlay.querySelector('[data-composer-tabs]');
        els.avatar = overlay.querySelector('[data-composer-avatar]');
        els.name = overlay.querySelector('[data-composer-name]');

        overlay.querySelectorAll('[data-composer-close]').forEach(function (el) {
            el.addEventListener('click', close);
        });
        els.input.addEventListener('input', updateCount);
        els.input.addEventListener('input', updateSubmitState);
        els.bookTitle.addEventListener('input', updateSubmitState);
        els.addImage.addEventListener('click', function () { addImageField(''); });
        els.submit.addEventListener('click', submit);
        els.stars.addEventListener('click', function (event) {
            var star = event.target.closest('[data-star]');
            if (!star) return;
            setRating(parseInt(star.getAttribute('data-star'), 10) || 0);
        });

        document.addEventListener('keydown', function (event) {
            if (els.overlay.classList.contains('hidden')) return;
            if (event.key === 'Escape') close();
            if ((event.metaKey || event.ctrlKey) && event.key === 'Enter') submit();
        });

        buildTabs();
    }

    function buildTabs() {
        MODES.forEach(function (mode) {
            var tab = document.createElement('button');
            tab.type = 'button';
            tab.setAttribute('data-mode-tab', mode.id);
            tab.className = 'mode-tab px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer';
            tab.textContent = mode.label;
            tab.addEventListener('click', function () { setMode(mode.id); });
            els.tabs.appendChild(tab);
        });
    }

    function setMode(mode) {
        state.mode = MODES.some(function (m) { return m.id === mode; }) ? mode : 'status';
        els.quotePanel.classList.toggle('hidden', state.mode !== 'quote');
        els.reviewPanel.classList.toggle('hidden', state.mode !== 'review');
        els.bookPanel.classList.toggle('hidden', state.mode !== 'book');
        els.imagesPanel.classList.toggle('hidden', state.mode !== 'image');
        els.tabs.querySelectorAll('[data-mode-tab]').forEach(function (tab) {
            var active = tab.getAttribute('data-mode-tab') === state.mode;
            tab.className = 'mode-tab px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer ' +
                (active ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200');
        });
        updateSubmitState();
    }

    function addImageField(value) {
        if (state.images.length >= MAX_IMAGES) return;
        state.images.push(value || '');
        renderImageFields();
    }

    function renderImageFields() {
        els.imageList.innerHTML = '';
        state.images.forEach(function (value, index) {
            var row = document.createElement('div');
            row.className = 'flex items-center gap-2';
            row.innerHTML = [
                '<div class="w-12 h-12 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden flex-shrink-0 flex items-center justify-center">',
                value ? '<img src="' + escapeHtml(value) + '" alt="" class="w-full h-full object-cover">' : '',
                '</div>',
                '<input type="url" data-image-input maxlength="2000" placeholder="Link ảnh (https://...)" class="flex-1 min-w-0 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-100">',
                state.images.length > 1
                    ? '<button type="button" data-image-remove class="text-slate-400 hover:text-rose-500 p-1.5 cursor-pointer transition-colors" aria-label="Xóa ảnh"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg></button>'
                    : '',
            ].join('');
            row.querySelector('[data-image-input]').value = value;
            row.querySelector('[data-image-input]').addEventListener('input', function (event) {
                state.images[index] = event.target.value;
                updateSubmitState();
            });
            var remove = row.querySelector('[data-image-remove]');
            if (remove) {
                remove.addEventListener('click', function () {
                    state.images.splice(index, 1);
                    renderImageFields();
                    updateSubmitState();
                });
            }
            els.imageList.appendChild(row);
        });
    }

    function setRating(rating) {
        state.rating = rating;
        renderStars();
        updateSubmitState();
    }

    function renderStars() {
        els.stars.innerHTML = '';
        for (var i = 1; i <= 5; i++) {
            var star = document.createElement('button');
            star.type = 'button';
            star.setAttribute('data-star', String(i));
            star.className = 'p-0.5 cursor-pointer transition-transform hover:scale-110';
            star.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="' +
                (i <= (state.rating || 0) ? 'currentColor' : 'none') +
                '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 ' +
                (i <= (state.rating || 0) ? 'fill-amber-400 text-amber-400' : 'text-slate-300') +
                '" aria-hidden="true"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a.123.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"></path></svg>';
            els.stars.appendChild(star);
        }
    }

    function updateCount() {
        els.count.textContent = els.input.value.length + '/' + MAX_CONTENT;
    }

    function collectImages() {
        return state.images
            .map(function (url) { return String(url || '').trim(); })
            .filter(function (url) { return url !== ''; });
    }

    function updateSubmitState() {
        var hasContent = els.input.value.trim() !== '';
        var hasImages = collectImages().length > 0;
        var hasBook = els.bookTitle.value.trim() !== '';
        var ok = state.mode === 'image' ? hasImages
            : state.mode === 'book' ? hasBook
            : state.mode === 'quote' ? (hasContent || hasBook)
            : state.mode === 'review' ? hasContent
            : (hasContent || hasImages || hasBook);
        els.submit.disabled = !ok || els.submit.getAttribute('data-posting') === '1';
    }

    function open(mode) {
        if (!els.overlay) {
            readAuthor();
            buildModal();
            els.avatar.src = state.author.avatar;
            els.avatar.alt = state.author.name;
            els.name.textContent = state.author.name;
        }
        setMode(mode || 'status');
        updateCount();
        updateSubmitState();
        els.overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(function () { els.input.focus(); }, 50);
    }

    function close() {
        if (!els.overlay || els.overlay.classList.contains('hidden')) return;
        if (els.submit.getAttribute('data-posting') === '1') return;
        els.overlay.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function reset() {
        els.input.value = '';
        els.quoteAuthor.value = '';
        els.bookTitle.value = '';
        els.bookAuthor.value = '';
        els.bookPrice.value = '';
        els.bookImage.value = '';
        state.rating = 0;
        state.images = [''];
        renderStars();
        renderImageFields();
        updateCount();
    }

    function buildPayload() {
        return {
            type: state.mode,
            content: els.input.value.trim(),
            images: collectImages(),
            quote_author: state.mode === 'quote' ? els.quoteAuthor.value.trim() : '',
            rating: state.mode === 'review' ? (state.rating || 0) : 0,
            book_title: state.mode === 'book' ? els.bookTitle.value.trim() : '',
            book_author: state.mode === 'book' ? els.bookAuthor.value.trim() : '',
            book_price: state.mode === 'book' ? parseInt(els.bookPrice.value, 10) || 0 : 0,
            book_image: state.mode === 'book' ? els.bookImage.value.trim() : '',
        };
    }

    function submit() {
        if (els.submit.disabled) return;
        els.submit.setAttribute('data-posting', '1');
        els.submit.textContent = 'Đang đăng...';
        updateSubmitState();

        fetch(API_ENDPOINT, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(buildPayload()),
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok || !data.ok) {
                        throw new Error(data.error || 'HTTP ' + response.status);
                    }
                    return data;
                });
            })
            .then(function (data) {
                els.submit.removeAttribute('data-posting');
                els.submit.textContent = 'Đăng bài';
                close();
                reset();
                if (data.post) {
                    prependPost(data.post);
                }
                showToast('Đăng bài thành công!');
            })
            .catch(function (err) {
                els.submit.removeAttribute('data-posting');
                els.submit.textContent = 'Đăng bài';
                updateSubmitState();
                showToast(err && err.message ? err.message : 'Không thể đăng bài. Vui lòng thử lại.');
            });
    }

    /* ---------- post card (mirror of partials/post-card.php, simplified) ---------- */

    function prependPost(post) {
        var list = document.getElementById('feed-list');
        if (!list) {
            window.location.reload();
            return;
        }
        var author = post.author || {};
        var payload = post.payload || {};
        var images = Array.isArray(post.images) ? post.images : [];
        var book = post.bookCard || null;
        var rating = parseInt(payload.rating, 10) || 0;

        var article = document.createElement('article');
        article.className = 'bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs space-y-4';
        article.innerHTML = [
            '<div class="flex items-center justify-between">',
            '  <a href="/status/' + escapeHtml(post.id || '') + '" class="flex items-center space-x-3 group min-w-0">',
            '    <img src="' + escapeHtml(author.avatar || '') + '" alt="' + escapeHtml(author.name || '') + '" loading="lazy" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">',
            '    <div class="min-w-0">',
            '      <h4 class="font-bold text-sm text-slate-900 leading-tight group-hover:text-blue-600 transition-colors truncate">' + escapeHtml(author.name || 'Độc giả BookOwl') + '</h4>',
            '      <p class="text-[11px] text-slate-400 mt-0.5">Vừa xong</p>',
            '    </div>',
            '  </a>',
            '  <button type="button" data-island="save" data-saved="false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer transition-colors" aria-label="Lưu bài viết">',
            '    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"></path></svg>',
            '  </button>',
            '</div>',
            post.content ? '<p class="text-sm text-slate-800 leading-relaxed font-normal whitespace-pre-line">' + escapeHtml(post.content) + '</p>' : '',
            rating ? '<div class="flex text-amber-400 text-sm">' + starRow(rating) + '</div>' : '',
            images.length
                ? '<div class="grid grid-cols-2 gap-2">' + images.slice(0, 4).map(function (src) {
                    return '<img src="' + escapeHtml(src) + '" alt="" loading="lazy" class="w-full aspect-[4/3] object-cover rounded-xl border border-slate-200">';
                }).join('') + '</div>'
                : '',
            book && (book.title || book.image)
                ? '<div class="bg-slate-50/80 rounded-2xl border border-slate-100 p-3.5 flex items-center space-x-4">'
                    + '<img src="' + escapeHtml(book.image || '') + '" alt="' + escapeHtml(book.title || '') + '" loading="lazy" class="w-16 h-20 object-cover rounded-xl border border-slate-200 shadow-2xs flex-shrink-0">'
                    + '<div class="space-y-1 flex-1 min-w-0">'
                    + '<h5 class="font-bold text-sm text-slate-900 leading-snug truncate">' + escapeHtml(book.title || '') + '</h5>'
                    + '<p class="text-xs text-slate-500 font-medium">' + escapeHtml(book.author || '') + '</p>'
                    + (Number(book.price) > 0 ? '<p class="text-xs font-bold text-rose-600">' + formatPrice(book.price) + '</p>' : '')
                    + '<button type="button" data-island="toast" data-toast="Mua ngay: ' + escapeHtml(book.title || '') + '" class="mt-1 px-3 py-1 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-lg transition-all cursor-pointer">Mua ngay</button>'
                    + '</div></div>'
                : '',
            '<div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-semibold">',
            '  <div class="flex items-center space-x-6">',
            '    <button type="button" data-island="like" data-liked="false" data-count="0" class="flex items-center space-x-1.5 cursor-pointer transition-colors hover:text-rose-500" aria-label="Thích">',
            '      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>',
            '      <span>0</span>',
            '    </button>',
            '    <a href="/status/' + escapeHtml(post.id || '') + '" class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors" title="Xem bình luận">',
            '      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path></svg>',
            '      <span>0</span>',
            '    </a>',
            '    <button type="button" data-island="share" data-toast="Đã sao chép liên kết bài viết!" class="flex items-center space-x-1.5 hover:text-blue-600 cursor-pointer transition-colors">',
            '      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="m8.6 13.5 6.8 4"></path><path d="m15.4 6.5-6.8 4"></path></svg>',
            '      <span>0</span>',
            '    </button>',
            '  </div>',
            '  <button type="button" data-island="save" data-saved="false" data-with-label="1" class="flex items-center space-x-1.5 cursor-pointer transition-colors hover:text-blue-600">',
            '    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"></path></svg>',
            '    <span>Lưu</span>',
            '  </button>',
            '</div>'
        ].join('');

        list.insertBefore(article, list.firstChild);

        // The new post shifts the global feed by one raw post — keep the CSR
        // pagination cursor aligned so load-more doesn't repeat or skip.
        var csrApp = document.getElementById('csr-app');
        if (csrApp) {
            var offset = parseInt(csrApp.getAttribute('data-feed-offset') || '0', 10) || 0;
            csrApp.setAttribute('data-feed-offset', String(offset + 1));
        }
        document.dispatchEvent(new CustomEvent('bookowl:post-created'));
    }

    window.BookOwlComposer = { open: open };
})();