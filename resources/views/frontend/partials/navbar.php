<?php
/**
 * Header ported from bookowl-nest Navbar.tsx (sapphire theme default).
 * Theme switching = CSR island (data-island="header-theme").
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var int $notificationCount
 * @var int $cartCount
 * @var array<string, mixed> $currentUser
 */
$notificationCount = (int) ($notificationCount ?? 0);
$cartCount = (int) ($cartCount ?? 0);
$isLoggedIn = !empty($currentUser['id']) || !empty($currentUser['name']);
$currentUserName = trim((string) ($currentUser['name'] ?? ''));
if ($currentUserName === '') {
    $currentUserName = $isLoggedIn ? 'Thành viên BookOwl' : 'Khách ghé thăm';
}
$currentUserAvatar = trim((string) ($currentUser['avatar'] ?? ''));
if ($currentUserAvatar === '') {
    $currentUserAvatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120';
}
?>
<header data-island="header-theme" data-theme-state="sapphire" data-theme-part="wrapper"
        class="sticky top-0 z-30 bg-gradient-to-r from-slate-950 via-slate-900 to-blue-950 border-b border-blue-500/25 px-3 sm:px-6 lg:px-8 py-2.5 sm:py-3.5 flex items-center justify-between shadow-xl shadow-black/10 gap-2 sm:gap-3 relative transition-all duration-300 overflow-visible">
    <!-- Top Ambient Radiant Light Blur -->
    <div data-theme-part="ambientGlow"
         class="absolute -top-12 left-1/4 w-[450px] h-32 bg-blue-500/15 blur-3xl pointer-events-none rounded-full transition-colors duration-500"></div>

    <!-- Bottom Glowing Accent Line -->
    <div data-theme-part="bottomLine"
         class="absolute bottom-0 left-0 right-0 h-[1.5px] bg-gradient-to-r from-transparent via-blue-400/60 to-transparent pointer-events-none"></div>

    <!-- Brand Title: Gradient Book Logo + BookOwl + Sparkling Slogan -->
    <a href="/" class="flex items-center space-x-2 sm:space-x-3 cursor-pointer flex-shrink-0 group z-10" title="Về Trang chủ BookOwl">
        <div class="flex items-center space-x-2 sm:space-x-2.5">
            <div data-theme-part="logoBg"
                 class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-gradient-to-tr from-blue-600 via-indigo-500 to-cyan-400 text-white shadow-blue-500/30 flex items-center justify-center shadow-lg ring-1 ring-white/20 group-hover:scale-105 transition-all duration-300 relative overflow-hidden">
                <?= $view->icon('BookOpen', 'w-4 h-4 sm:w-5 sm:h-5 text-white') ?>
                <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-amber-400 rounded-full border border-slate-900" title="BookOwl Vision"></span>
            </div>
            <div class="flex items-baseline">
                <span class="text-lg sm:text-xl font-black text-white tracking-tight leading-none">Book</span>
                <span data-theme-part="owlText"
                      class="text-lg sm:text-xl font-black bg-gradient-to-r from-cyan-300 via-sky-200 to-blue-200 bg-clip-text text-transparent tracking-tight leading-none ml-0.5">Owl</span>
            </div>
        </div>

        <!-- Slogan with soft separator & Sparkle -->
        <div class="hidden xl:flex items-center space-x-1.5 pl-3 border-l border-white/15 text-xs text-blue-200/80 font-medium">
            <?= $view->icon('Sparkles', 'w-3.5 h-3.5 text-cyan-300 animate-pulse flex-shrink-0') ?>
            <span>Khám phá tri thức qua từng trang sách</span>
        </div>
    </a>

    <!-- Center: Frosted Glass Capsule Search (native GET form → /search) -->
    <div class="flex-1 max-w-xl mx-1 sm:mx-4 md:mx-6 z-10 min-w-0">
        <form data-island="search" data-theme-part="searchInput" action="/search" method="get" role="search"
              class="relative flex items-center rounded-full bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border-white/15 text-white placeholder-blue-200/70 focus-within:ring-cyan-400/50 backdrop-blur-md px-3 sm:px-4 py-1.5 sm:py-2 border shadow-inner ring-1 ring-white/10 transition-all cursor-pointer group">
            <span data-theme-part="searchIcon" class="text-cyan-300 flex-shrink-0 transition-transform group-hover:scale-110 inline-flex mr-2">
                <?= $view->icon('Search', 'w-3.5 h-3.5 sm:w-4 sm:h-4') ?>
            </span>
            <input type="search" name="q" value="<?= $view->e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>"
                   placeholder="Tìm sách, tác giả, ISBN..."
                   class="w-full bg-transparent text-xs text-white placeholder-blue-200/70 focus:outline-hidden truncate"
                   aria-label="Tìm kiếm">
            <div class="hidden sm:flex items-center gap-1 flex-shrink-0 ml-1">
                <span data-theme-part="shortcutBadge"
                      class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-md bg-white/15 text-blue-200 shadow-2xs">⌘K</span>
            </div>
        </form>
    </div>

<!-- Right: Actions -->
        <div class="flex items-center space-x-1 sm:space-x-2 flex-shrink-0 z-10">

        <!-- Notifications Icon with crimson red badge -->
        <button type="button" data-toast="Bạn có <?= $notificationCount ?> thông báo mới"
                data-theme-part="actionBtn"
                class="p-2 sm:p-2.5 rounded-full bg-white/10 hover:bg-white/20 border-white/15 text-blue-100 hover:text-white backdrop-blur-md transition-all hover:scale-105 active:scale-95 relative cursor-pointer"
                title="Thông báo" aria-label="Thông báo">
            <?= $view->icon('Bell', 'w-4 h-4') ?>
            <?php if ($notificationCount > 0): ?>
            <span class="absolute -top-0.5 -right-0.5 bg-rose-500 text-white text-[9px] font-black w-4 h-4 rounded-full flex items-center justify-center ring-2 ring-slate-950 shadow-md shadow-rose-500/50"><?= $notificationCount ?></span>
            <?php endif; ?>
        </button>

        <!-- Shopping Cart Icon with crimson red badge -->
        <button type="button" data-toast="Giỏ hàng của bạn có <?= $cartCount ?> sản phẩm"
                data-theme-part="actionBtn"
                class="p-2 sm:p-2.5 rounded-full bg-white/10 hover:bg-white/20 border-white/15 text-blue-100 hover:text-white backdrop-blur-md transition-all hover:scale-105 active:scale-95 relative cursor-pointer"
                title="Giỏ hàng" aria-label="Giỏ hàng">
            <?= $view->icon('ShoppingCart', 'w-4 h-4') ?>
            <?php if ($cartCount > 0): ?>
            <span class="absolute -top-0.5 -right-0.5 bg-rose-500 text-white text-[9px] font-black w-4 h-4 rounded-full flex items-center justify-center ring-2 ring-slate-950 shadow-md shadow-rose-500/50"><?= $cartCount ?></span>
            <?php endif; ?>
        </button>

        <!-- User Profile Avatar with dropdown -->
        <details class="relative ml-1" id="userDropdownDetails">
            <summary class="list-none cursor-pointer relative flex items-center justify-center rounded-full p-0.5 transition-all hover:scale-105 select-none focus:outline-none"
                     style="list-style: none; outline: none; box-shadow: 0 0 0 2px #38bdf8, 0 4px 12px rgba(6, 182, 212, 0.35);">
                <img src="<?= $view->e($currentUserAvatar) ?>"
                     alt="<?= $view->e($currentUserName) ?>" width="32" height="32"
                     class="w-7 h-7 sm:w-8 sm:h-8 rounded-full object-cover bg-slate-800"
                     onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=<?= urlencode($currentUserName) ?>&background=0284c7&color=fff';">
                <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 rounded-full"
                      style="border: 2px solid #0f172a;" title="Online"></span>
            </summary>

            <div class="user-menu-dropdown absolute right-0 mt-2.5 w-64 bg-white rounded-2xl py-2 z-50 text-slate-700"
                 style="box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2), 0 8px 10px -6px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; min-width: 250px;">
                
                <!-- User Header Info -->
                <div class="px-4 py-3 mx-2 mb-1 rounded-xl bg-gradient-to-br from-slate-50 to-blue-50/60 border border-slate-100 flex items-center gap-3">
                    <img src="<?= $view->e($currentUserAvatar) ?>"
                         alt="<?= $view->e($currentUserName) ?>"
                         class="w-10 h-10 rounded-full object-cover ring-2 ring-blue-400/40 shadow-xs flex-shrink-0"
                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=<?= urlencode($currentUserName) ?>&background=0284c7&color=fff';">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-sm text-slate-900 truncate leading-tight"><?= $view->e($currentUserName) ?></div>
                        <div class="text-[11px] font-medium text-emerald-600 flex items-center gap-1.5 mt-0.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span>
                            <span><?= $isLoggedIn ? 'Thành viên BookOwl' : 'Khách ghé thăm' ?></span>
                        </div>
                    </div>
                </div>

                <!-- Navigation List -->
                <div class="px-2 py-1 space-y-0.5">
                    <a href="/profile" class="user-menu-item flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-blue-600 hover:bg-blue-50/80 transition-all">
                        <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                            <?= $view->icon('User', 'w-3.5 h-3.5') ?>
                        </span>
                        <span>Thông tin cá nhân</span>
                    </a>
                    <a href="/addresses" class="user-menu-item flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-blue-600 hover:bg-blue-50/80 transition-all">
                        <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                            <?= $view->icon('MapPin', 'w-3.5 h-3.5') ?>
                        </span>
                        <span>Sổ địa chỉ</span>
                    </a>
                </div>

                <div class="my-1.5 border-t border-slate-100 mx-3"></div>

                <div class="px-2 py-1 space-y-0.5">
                    <a href="/bookshelf" class="user-menu-item flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-blue-600 hover:bg-blue-50/80 transition-all">
                        <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
                            <?= $view->icon('Library', 'w-3.5 h-3.5') ?>
                        </span>
                        <span>Tủ sách của tôi</span>
                    </a>
                    <a href="/orders" class="user-menu-item flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-blue-600 hover:bg-blue-50/80 transition-all">
                        <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                            <?= $view->icon('Package', 'w-3.5 h-3.5') ?>
                        </span>
                        <span>Đơn hàng đã đặt</span>
                    </a>
                </div>

                <div class="my-1.5 border-t border-slate-100 mx-3"></div>

                <div class="px-2 py-1 space-y-0.5">
                    <a href="/settings" class="user-menu-item flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-blue-600 hover:bg-blue-50/80 transition-all">
                        <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                            <?= $view->icon('Settings', 'w-3.5 h-3.5') ?>
                        </span>
                        <span>Cài đặt tài khoản</span>
                    </a>
                    <a href="/logout" class="user-menu-item flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-50/80 transition-all">
                        <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                            <?= $view->icon('LogOut', 'w-3.5 h-3.5') ?>
                        </span>
                        <span>Đăng xuất</span>
                    </a>
                </div>
            </div>
        </details>

        <style>
            #userDropdownDetails summary::-webkit-details-marker { display: none; }
            #userDropdownDetails summary::marker { display: none; }
            .user-menu-item:hover svg { transform: scale(1.1); transition: transform 0.15s ease; }
        </style>
        <script>
            (function() {
                const details = document.getElementById('userDropdownDetails');
                if (!details) return;
                document.addEventListener('click', function(e) {
                    if (details.open && !details.contains(e.target)) {
                        details.removeAttribute('open');
                    }
                });
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && details.open) {
                        details.removeAttribute('open');
                    }
                });
            })();
        </script>
    </div>
</header>
