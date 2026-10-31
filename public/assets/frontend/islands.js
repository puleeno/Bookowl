/**
 * BookOwl CSR islands (vanilla JS, loaded with defer).
 *
 * Progressive enhancement: every interactive element degrades to a
 * server-rendered static page (search = native GET form, nav = <a>).
 *
 * Islands (data-island="..."):
 *   group-toggle / group-toggle-child — exclusive active state within data-group
 *   header-theme + theme-menu-toggle  — header palette switcher (localStorage)
 *   toast                              — global toast notifications
 *   like / save / share                — post interaction buttons
 *   pomodoro                           — countdown timer widget
 *   audio-player                       — simulated audio playback progress
 *   subscribe                          — video channel subscribe toggle
 *   search                             — empty-query guard on GET form
 *   status-comments / status-detail    — status comments & details via GraphQL (/graphql)
 */
(function () {
    'use strict';

    var THEME_STORAGE_KEY = 'bookowl.headerTheme';

    var THEMES = {
        sapphire: {
            wrapper: 'bg-gradient-to-r from-slate-950 via-slate-900 to-blue-950 border-b border-blue-500/25',
            ambientGlow: 'bg-blue-500/15',
            bottomLine: 'bg-gradient-to-r from-transparent via-blue-400/60 to-transparent',
            logoBg: 'bg-gradient-to-tr from-blue-600 via-indigo-500 to-cyan-400 text-white shadow-blue-500/30',
            owlText: 'bg-gradient-to-r from-cyan-300 via-sky-200 to-blue-200 bg-clip-text text-transparent',
            searchInput: 'bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border-white/15 text-white placeholder-blue-200/70 focus-within:ring-cyan-400/50',
            searchIcon: 'text-cyan-300',
            shortcutBadge: 'bg-white/15 text-blue-200',
            btnSeller: 'bg-gradient-to-r from-blue-600 via-indigo-600 to-cyan-600 hover:from-blue-500 hover:to-cyan-500 text-white font-bold shadow-blue-600/30',
            actionBtn: 'bg-white/10 hover:bg-white/20 border-white/15 text-blue-100 hover:text-white',
            avatarRing: 'ring-cyan-400 shadow-cyan-500/25'
        },
        midnight: {
            wrapper: 'bg-gradient-to-r from-neutral-950 via-stone-900 to-neutral-950 border-b border-amber-500/20',
            ambientGlow: 'bg-amber-500/10',
            bottomLine: 'bg-gradient-to-r from-transparent via-amber-400/50 to-transparent',
            logoBg: 'bg-gradient-to-tr from-amber-600 to-yellow-400 text-stone-950 shadow-amber-500/20',
            owlText: 'bg-gradient-to-r from-amber-300 to-yellow-200 bg-clip-text text-transparent',
            searchInput: 'bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border-white/15 text-white placeholder-stone-300 focus-within:ring-amber-400/50',
            searchIcon: 'text-amber-400',
            shortcutBadge: 'bg-white/15 text-amber-200',
            btnSeller: 'bg-gradient-to-r from-amber-600 via-amber-500 to-yellow-500 hover:from-amber-500 hover:to-yellow-400 text-stone-950 font-black shadow-amber-500/20',
            actionBtn: 'bg-white/10 hover:bg-white/20 border-white/15 text-stone-200 hover:text-white',
            avatarRing: 'ring-amber-400 shadow-amber-500/20'
        },
        royal_gradient: {
            wrapper: 'bg-gradient-to-r from-blue-900 via-indigo-900 to-purple-950 border-b border-cyan-400/20',
            ambientGlow: 'bg-cyan-500/15',
            bottomLine: 'bg-gradient-to-r from-transparent via-cyan-400/60 to-transparent',
            logoBg: 'bg-gradient-to-tr from-cyan-500 via-blue-600 to-purple-600 text-white shadow-cyan-500/30',
            owlText: 'bg-gradient-to-r from-cyan-300 via-teal-200 to-white bg-clip-text text-transparent',
            searchInput: 'bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border-white/15 text-white placeholder-blue-200 focus-within:ring-cyan-400/50',
            searchIcon: 'text-cyan-300',
            shortcutBadge: 'bg-white/15 text-cyan-200',
            btnSeller: 'bg-gradient-to-r from-cyan-500 via-blue-600 to-indigo-600 hover:from-cyan-400 hover:to-blue-500 text-white font-black shadow-cyan-500/30',
            actionBtn: 'bg-white/10 hover:bg-white/20 border-white/15 text-blue-100 hover:text-white',
            avatarRing: 'ring-cyan-300 shadow-cyan-500/30'
        }
    };

    /* ---------------------------------------------------------------- utils */

    function classesOf(el, attr) {
        var value = el.getAttribute(attr);
        return value ? value.split(/\s+/) : [];
    }

    function swapClasses(el, onClasses, offClasses, turnOn) {
        var remove = turnOn ? offClasses : onClasses;
        var add = turnOn ? onClasses : offClasses;
        var i;
        for (i = 0; i < remove.length; i++) {
            if (remove[i]) el.classList.remove(remove[i]);
        }
        for (i = 0; i < add.length; i++) {
            if (add[i]) el.classList.add(add[i]);
        }
    }

    function formatCount(n, useK) {
        if (!useK) return String(n);
        if (n >= 1000) {
            var k = n / 1000;
            var text = (Math.round(k * 10) / 10).toFixed(1);
            if (text.slice(-2) === '.0') text = text.slice(0, -2);
            return text + 'K';
        }
        return String(n);
    }

    function pad2(n) {
        return (n < 10 ? '0' : '') + n;
    }

    function escapeHtml(text) {
        if (!text) return '';
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function escapeAttr(text) {
        if (!text) return '';
        return String(text).replace(/"/g, '&quot;');
    }

    /* ---------------------------------------------------------------- toast */

    var toastTimer = null;

    function showToast(message) {
        var toast = document.getElementById('bookowl-toast');
        if (!toast || !message) return;

        window.clearTimeout(toastTimer);
        toast.textContent = message;
        toast.classList.remove('hidden');
        toast.classList.add('flex');

        // Restart entry animation
        toast.classList.remove('animate-in', 'slide-in-from-top-2');
        void toast.offsetWidth;
        toast.classList.add('animate-in', 'slide-in-from-top-2');

        toastTimer = window.setTimeout(function () {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 2600);
    }

    window.bookowlToast = showToast;

    /* ---------------------------------------------------------- header theme */

    function applyHeaderTheme(name) {
        var header = document.querySelector('[data-island="header-theme"]');
        if (!header) return;
        var map = THEMES[name] || THEMES.sapphire;
        if (!THEMES[name]) name = 'sapphire';

        // Union of every theme's classes per part → remove all, add target set.
        var union = {};
        Object.keys(THEMES).forEach(function (themeName) {
            var theme = THEMES[themeName];
            Object.keys(theme).forEach(function (part) {
                if (!union[part]) union[part] = {};
                theme[part].split(/\s+/).forEach(function (c) {
                    if (c) union[part][c] = true;
                });
            });
        });

        header.querySelectorAll('[data-theme-part]').forEach(function (el) {
            var part = el.getAttribute('data-theme-part');
            if (!map[part] || !union[part]) return;
            Object.keys(union[part]).forEach(function (c) {
                el.classList.remove(c);
            });
            map[part].split(/\s+/).forEach(function (c) {
                if (c) el.classList.add(c);
            });
        });

        header.setAttribute('data-theme-state', name);
        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, name);
        } catch (e) {
            /* private mode etc. */
        }
    }

    function syncThemeChoices(name) {
        document.querySelectorAll('[data-theme-choice]').forEach(function (btn) {
            var on = btn.getAttribute('data-theme-choice') === name;
            swapClasses(btn, classesOf(btn, 'data-on'), classesOf(btn, 'data-off'), on);
            btn.setAttribute('data-state', on ? 'on' : 'off');
            var check = btn.querySelector('[data-check]');
            if (check) check.classList.toggle('hidden', !on);
        });
    }

    function initHeaderTheme() {
        var saved = null;
        try {
            saved = window.localStorage.getItem(THEME_STORAGE_KEY);
        } catch (e) {
            /* ignore */
        }
        if (!saved || !THEMES[saved]) saved = 'sapphire';
        applyHeaderTheme(saved);
        syncThemeChoices(saved);

        var toggleBtn = document.querySelector('[data-island="theme-menu-toggle"]');
        var menu = document.querySelector('[data-island="theme-menu"]');
        if (toggleBtn && menu) {
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                menu.classList.toggle('hidden');
            });
            document.addEventListener('click', function (e) {
                if (!menu.classList.contains('hidden') && !menu.contains(e.target) && e.target !== toggleBtn) {
                    menu.classList.add('hidden');
                }
            });
        }

        document.querySelectorAll('[data-theme-choice]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var name = btn.getAttribute('data-theme-choice');
                if (!name || !THEMES[name]) return;
                applyHeaderTheme(name);
                syncThemeChoices(name);
            });
        });
    }

    /* ---------------------------------------------------------- group toggle */

    function setToggleState(el, on) {
        el.setAttribute('data-state', on ? 'on' : 'off');
        swapClasses(el, classesOf(el, 'data-on'), classesOf(el, 'data-off'), on);
        var check = el.querySelector('[data-check]');
        if (check) check.classList.toggle('hidden', !on);
        el.querySelectorAll('[data-island="group-toggle-child"]').forEach(function (child) {
            swapClasses(child, classesOf(child, 'data-on'), classesOf(child, 'data-off'), on);
        });
    }

    function initGroupToggles() {
        document.querySelectorAll('[data-island="group-toggle"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var group = btn.getAttribute('data-group');
                var scope = group
                    ? document.querySelectorAll('[data-island="group-toggle"][data-group="' + group + '"]')
                    : [btn];
                scope.forEach(function (el) {
                    setToggleState(el, el === btn);
                });
            });
        });
    }

    /* ----------------------------------------------------------------- like */

    function formatLikeCount(btn, count) {
        var label = btn.querySelector('[data-like-count]');
        if (label) {
            label.textContent = formatCount(count, btn.hasAttribute('data-format-k'));
        }
    }

    function setLikeIcon(btn, liked) {
        var svg = btn.querySelector('svg');
        if (svg) svg.classList.toggle('fill-rose-600', liked);
    }

    function initLikes() {
        document.querySelectorAll('[data-island="like"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var liked = btn.getAttribute('data-liked') === 'true';
                var count = parseInt(btn.getAttribute('data-count') || '0', 10);
                liked = !liked;
                count += liked ? 1 : -1;
                btn.setAttribute('data-liked', liked ? 'true' : 'false');
                btn.setAttribute('data-count', String(count));
                swapClasses(btn, classesOf(btn, 'data-on'), classesOf(btn, 'data-off'), liked);
                formatLikeCount(btn, count);
                setLikeIcon(btn, liked);
            });
        });
    }

    /* ----------------------------------------------------------------- save */

    function setSaveIcon(btn, saved) {
        var svg = btn.querySelector('svg');
        if (!svg) return;
        svg.classList.toggle('fill-blue-600', saved);
        svg.classList.toggle('text-blue-600', saved);
    }

    function initSaves() {
        document.querySelectorAll('[data-island="save"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var saved = btn.getAttribute('data-saved') === 'true';
                saved = !saved;
                btn.setAttribute('data-saved', saved ? 'true' : 'false');
                swapClasses(btn, classesOf(btn, 'data-on'), classesOf(btn, 'data-off'), saved);
                setSaveIcon(btn, saved);
                var label = btn.querySelector('[data-save-label]');
                if (label) label.textContent = saved ? 'Đã lưu' : 'Lưu';
            });
        });
    }

    /* ---------------------------------------------------------------- share */

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy failed'));
            } catch (e) {
                reject(e);
            } finally {
                document.body.removeChild(ta);
            }
        });
    }

    function initShares() {
        document.querySelectorAll('[data-island="share"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var message = btn.getAttribute('data-toast') || 'Đã sao chép liên kết!';
                copyText(window.location.href).then(function () {
                    showToast(message);
                }).catch(function () {
                    showToast('Không thể sao chép liên kết');
                });
            });
        });
    }

    /* -------------------------------------------------------------- pomodoro */

    function renderPomodoro(island) {
        var remaining = parseInt(island.getAttribute('data-remaining') || island.getAttribute('data-seconds') || '1500', 10);
        var display = island.querySelector('[data-pomodoro-display]');
        if (display) {
            display.textContent = pad2(Math.floor(remaining / 60)) + ':' + pad2(remaining % 60);
        }
    }

    function initPomodoros() {
        document.querySelectorAll('[data-island="pomodoro"]').forEach(function (island) {
            var timerId = null;

            function stop() {
                if (timerId !== null) {
                    window.clearInterval(timerId);
                    timerId = null;
                }
                island.setAttribute('data-running', 'false');
            }

            function start() {
                if (timerId !== null) return;
                island.setAttribute('data-running', 'true');
                timerId = window.setInterval(function () {
                    var remaining = parseInt(island.getAttribute('data-remaining') || island.getAttribute('data-seconds') || '1500', 10) - 1;
                    if (remaining <= 0) {
                        stop();
                        island.setAttribute('data-remaining', '0');
                        renderPomodoro(island);
                        showToast('Hết giờ Pomodoro! Giải lao đi nào.');
                        return;
                    }
                    island.setAttribute('data-remaining', String(remaining));
                    renderPomodoro(island);
                }, 1000);
            }

            function reset() {
                stop();
                island.setAttribute('data-remaining', island.getAttribute('data-seconds') || '1500');
                renderPomodoro(island);
            }

            island.addEventListener('click', function (e) {
                var target = e.target.closest('[data-pomodoro-action]');
                if (!target || !island.contains(target)) return;
                var action = target.getAttribute('data-pomodoro-action');
                if (action === 'start') start();
                else if (action === 'pause') stop();
                else if (action === 'reset') reset();
            });

            renderPomodoro(island);
        });
    }

    /* --------------------------------------------------------- audio player */

    function initAudioPlayers() {
        var TOTAL_SECONDS = 45 * 60;

        function fmt(seconds) {
            seconds = Math.max(0, Math.min(TOTAL_SECONDS, Math.round(seconds)));
            return pad2(Math.floor(seconds / 60)) + ':' + pad2(seconds % 60);
        }

        function render(island, progress) {
            island.setAttribute('data-progress', String(progress));
            var bar = island.querySelector('[data-audio-progress]');
            if (bar) bar.style.width = progress + '%';
            var time = island.querySelector('[data-audio-time]');
            if (time) time.textContent = fmt((progress / 100) * TOTAL_SECONDS) + ' / 45:00';
        }

        function setPlayingIcons(island, playing) {
            var play = island.querySelector('[data-audio-icon-play]');
            var pause = island.querySelector('[data-audio-icon-pause]');
            if (play) {
                play.classList.toggle('hidden', playing);
                play.classList.toggle('inline-flex', !playing);
            }
            if (pause) {
                pause.classList.toggle('hidden', !playing);
                pause.classList.toggle('inline-flex', playing);
            }
        }

        document.querySelectorAll('[data-island="audio-player"]').forEach(function (island) {
            var timerId = null;
            var progress = parseFloat(island.getAttribute('data-progress') || '0');

            function stop() {
                if (timerId !== null) {
                    window.clearInterval(timerId);
                    timerId = null;
                }
                island.setAttribute('data-playing', 'false');
                setPlayingIcons(island, false);
            }

            function start() {
                if (timerId !== null) return;
                island.setAttribute('data-playing', 'true');
                setPlayingIcons(island, true);
                timerId = window.setInterval(function () {
                    progress = Math.min(100, progress + (100 / TOTAL_SECONDS)); // ~1%/s simulated
                    render(island, progress);
                    if (progress >= 100) stop();
                }, 1000);
            }

            island.addEventListener('click', function (e) {
                var target = e.target.closest('[data-audio-action]');
                if (!target || !island.contains(target)) return;

                var action = target.getAttribute('data-audio-action');
                if (action === 'toggle') {
                    if (island.getAttribute('data-playing') === 'true') stop();
                    else start();
                } else if (action === 'seek') {
                    var rect = target.getBoundingClientRect();
                    if (rect.width <= 0) return;
                    var pct = ((e.clientX - rect.left) / rect.width) * 100;
                    progress = Math.max(0, Math.min(100, pct));
                    render(island, progress);
                }
            });
        });
    }

    /* ------------------------------------------------------------ subscribe */

    function initSubscribes() {
        document.querySelectorAll('[data-island="subscribe"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var subscribed = btn.getAttribute('data-subscribed') === 'true';
                subscribed = !subscribed;
                btn.setAttribute('data-subscribed', subscribed ? 'true' : 'false');
                swapClasses(btn, classesOf(btn, 'data-on'), classesOf(btn, 'data-off'), subscribed);

                var off = btn.querySelector('[data-subscribe-off]');
                var on = btn.querySelector('[data-subscribe-on]');
                if (off) {
                    off.classList.toggle('hidden', subscribed);
                    off.classList.toggle('inline-flex', !subscribed);
                }
                if (on) {
                    on.classList.toggle('hidden', !subscribed);
                    on.classList.toggle('flex', subscribed);
                }
            });
        });
    }

    /* ---------------------------------------------------------------- search */

    function initSearchForms() {
        document.querySelectorAll('form[data-island="search"]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                var input = form.querySelector('input[name="q"]');
                if (input && input.value.trim() === '') {
                    e.preventDefault();
                    showToast('Nhập từ khóa để tìm kiếm');
                    input.focus();
                }
            });
        });

        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
                e.preventDefault();
                var input = document.querySelector('header form[data-island="search"] input[name="q"]');
                if (input) {
                    input.focus();
                    input.select();
                }
            }
        });
    }

    /* ---------------------------------------------------------------- graphql */

    function fetchGraphQL(query, variables) {
        return fetch('/graphql', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                query: query,
                variables: variables || {}
            })
        }).then(function (res) {
            if (!res.ok) {
                throw new Error('Lỗi kết nối GraphQL HTTP ' + res.status);
            }
            return res.json();
        });
    }

    /* -------------------------------------------------------- status-comments */

    function initStatusComments() {
        document.querySelectorAll('[data-island="status-comments"]').forEach(function (container) {
            var statusId = container.getAttribute('data-status-id');
            if (!statusId) return;

            var form = container.querySelector('[data-status-form="comment"]');
            var list = container.querySelector('[data-status-comment-list]');
            var badge = container.querySelector('[data-status-comment-badge]');
            var metricCount = document.querySelector('[data-status-comment-count]');
            var reloadBtn = container.querySelector('[data-status-action="reload"]');

            function updateCommentCount(count) {
                if (badge) badge.textContent = String(count);
                if (metricCount) metricCount.textContent = String(count);
            }

            function renderComments(comments) {
                if (!list) return;
                if (!comments || comments.length === 0) {
                    list.innerHTML = '<div class="text-center py-6 text-slate-400 text-xs sm:text-sm" data-status-empty>Chưa có bình luận nào. Hãy là người đầu tiên chia sẻ cảm nghĩ!</div>';
                    updateCommentCount(0);
                    return;
                }

                var html = comments.map(function (cmt) {
                    var author = cmt.author || {};
                    var name = author.name || 'Bạn đọc';
                    var avatar = author.avatar || 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150';
                    var timeAgo = cmt.timeAgo || 'Vừa xong';
                    var content = cmt.content || '';

                    return [
                        '<div class="flex items-start space-x-3 p-3 rounded-xl bg-slate-50/70 border border-slate-100">',
                        '<img src="' + escapeAttr(avatar) + '" alt="' + escapeHtml(name) + '" class="w-8 h-8 rounded-full object-cover border border-slate-200 flex-shrink-0">',
                        '<div class="flex-1 min-w-0">',
                        '<div class="flex items-center justify-between mb-1">',
                        '<h5 class="font-bold text-xs text-slate-900 truncate">' + escapeHtml(name) + '</h5>',
                        '<span class="text-[10px] text-slate-400">' + escapeHtml(timeAgo) + '</span>',
                        '</div>',
                        '<p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">' + escapeHtml(content) + '</p>',
                        '</div>',
                        '</div>'
                    ].join('');
                }).join('');

                list.innerHTML = html;
                updateCommentCount(comments.length);
            }

            if (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var textarea = form.querySelector('textarea[name="comment"]');
                    if (!textarea) return;
                    var val = textarea.value.trim();
                    if (!val) return;

                    // Resolve current-user avatar & name from the SSR-rendered form img
                    var formImg = form.querySelector('img');
                    var currentUserAvatar = formImg
                        ? formImg.src
                        : 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=150';
                    var currentUserName = formImg ? (formImg.alt || 'Bạn') : 'Bạn';

                    var emptyEl = list.querySelector('[data-status-empty]');
                    if (emptyEl) emptyEl.remove();

                    var newCommentEl = document.createElement('div');
                    newCommentEl.className = 'flex items-start space-x-3 p-3 rounded-xl bg-blue-50/50 border border-blue-100 animate-in fade-in duration-300';
                    newCommentEl.innerHTML = [
                        '<img src="' + escapeAttr(currentUserAvatar) + '" alt="Bạn" class="w-8 h-8 rounded-full object-cover border border-slate-200 flex-shrink-0">',
                        '<div class="flex-1 min-w-0">',
                        '<div class="flex items-center justify-between mb-1">',
                        '<h5 class="font-bold text-xs text-slate-900 truncate">' + escapeHtml(currentUserName) + '</h5>',
                        '<span class="text-[10px] text-slate-400">Vừa xong</span>',
                        '</div>',
                        '<p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">' + escapeHtml(val) + '</p>',
                        '</div>'
                    ].join('');

                    list.insertBefore(newCommentEl, list.firstChild);
                    textarea.value = '';

                    var currentTotal = list.children.length;
                    updateCommentCount(currentTotal);
                    showToast('Đã đăng bình luận thành công!');
                });
            }

            if (reloadBtn) {
                reloadBtn.addEventListener('click', function () {
                    reloadBtn.classList.add('opacity-50', 'pointer-events-none');
                    showToast('Đang tải bình luận qua GraphQL...');

                    fetchGraphQL(
                        'query GetStatusComments($postId: ID!) { comments(postId: $postId) { id content timeAgo createdAt author { name avatar } } }',
                        { postId: statusId }
                    ).then(function (result) {
                        reloadBtn.classList.remove('opacity-50', 'pointer-events-none');
                        if (result && result.data && Array.isArray(result.data.comments)) {
                            renderComments(result.data.comments);
                            showToast('Đã cập nhật bình luận mới nhất!');
                        } else {
                            showToast('Không có dữ liệu phản hồi từ GraphQL.');
                        }
                    }).catch(function (err) {
                        reloadBtn.classList.remove('opacity-50', 'pointer-events-none');
                        showToast('Lỗi khi tải GraphQL: ' + err.message);
                    });
                });
            }
        });
    }

    /* ---------------------------------------------------------- status-detail */

    function initStatusDetail() {
        document.querySelectorAll('[data-island="status-detail"]').forEach(function (container) {
            var statusId = container.getAttribute('data-status-id');
            if (!statusId) return;

            // Global exposure for debugging / scripting
            window.bookowl = window.bookowl || {};
            window.bookowl.fetchGraphQL = fetchGraphQL;
            window.bookowl.reloadStatus = function () {
                return fetchGraphQL(
                    'query GetStatus($id: ID!) { status(id: $id) { id type content stats { likes commentsCount shares } } }',
                    { id: statusId }
                );
            };
        });
    }

    /* ----------------------------------------------------------------- boot */

    document.addEventListener('click', function (e) {
        var toastBtn = e.target.closest('[data-island="toast"]');
        if (toastBtn) {
            showToast(toastBtn.getAttribute('data-toast'));
        }
    });

    initHeaderTheme();
    initGroupToggles();
    initLikes();
    initSaves();
    initShares();
    initPomodoros();
    initAudioPlayers();
    initSubscribes();
    initSearchForms();
    initStatusComments();
    initStatusDetail();
})();
