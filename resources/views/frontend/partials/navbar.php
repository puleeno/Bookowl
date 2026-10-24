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
$currentUserName = (string) ($currentUser['name'] ?? '');
$currentUserAvatar = (string) ($currentUser['avatar'] ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120');
?>
<header data-island="header-theme" data-theme-state="sapphire" data-theme-part="wrapper"
        class="sticky top-0 z-30 bg-gradient-to-r from-slate-950 via-slate-900 to-blue-950 border-b border-blue-500/25 px-3 sm:px-6 lg:px-8 py-2.5 sm:py-3.5 flex items-center justify-between shadow-xl shadow-black/10 gap-2 sm:gap-3 relative transition-all duration-300 overflow-hidden">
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

    <!-- Right: Actions (Theme Selector, BookPress, Kênh Shop, Notification, Cart, Avatar) -->
    <div class="flex items-center space-x-1 sm:space-x-2 flex-shrink-0 z-10">
        <!-- Header Theme Switcher Palette Dropdown -->
        <div class="relative hidden sm:block">
            <button type="button" data-island="theme-menu-toggle"
                    data-theme-part="actionBtn"
                    class="p-2.5 rounded-full bg-white/10 hover:bg-white/20 border-white/15 text-blue-100 hover:text-white backdrop-blur-md transition-all hover:scale-105 active:scale-95 cursor-pointer"
                    title="Đổi màu giao diện Header" aria-label="Đổi màu giao diện Header">
                <?= $view->icon('Palette', 'w-4 h-4') ?>
            </button>

            <div data-island="theme-menu"
                 class="hidden absolute right-0 mt-2 w-52 rounded-2xl bg-slate-900/95 border border-white/15 backdrop-blur-xl shadow-2xl p-2 z-50 animate-in fade-in zoom-in-95 space-y-1 text-xs font-semibold text-white">
                <p class="px-2.5 py-1 text-[10px] uppercase font-bold text-slate-400 tracking-wider">Màu sắc Header:</p>
                <button type="button" data-theme-choice="sapphire" data-state="on"
                        data-group="header-theme-choice" data-island="group-toggle"
                        data-on="bg-blue-600 text-white" data-off="hover:bg-white/10 text-slate-200"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl cursor-pointer transition-colors bg-blue-600 text-white">
                    <span class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-blue-500 shadow-xs"></span>
                        <span>Sapphire Navy</span>
                    </span>
                    <span data-check><?= $view->icon('Check', 'w-3.5 h-3.5') ?></span>
                </button>
                <button type="button" data-theme-choice="midnight" data-state="off"
                        data-group="header-theme-choice" data-island="group-toggle"
                        data-on="bg-amber-600 text-stone-950 font-bold" data-off="hover:bg-white/10 text-slate-200"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl cursor-pointer transition-colors hover:bg-white/10 text-slate-200">
                    <span class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-amber-400 shadow-xs"></span>
                        <span>Midnight &amp; Gold</span>
                    </span>
                    <span class="hidden" data-check><?= $view->icon('Check', 'w-3.5 h-3.5') ?></span>
                </button>
                <button type="button" data-theme-choice="royal_gradient" data-state="off"
                        data-group="header-theme-choice" data-island="group-toggle"
                        data-on="bg-indigo-600 text-white" data-off="hover:bg-white/10 text-slate-200"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl cursor-pointer transition-colors hover:bg-white/10 text-slate-200">
                    <span class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-cyan-400 shadow-xs"></span>
                        <span>Royal Indigo Cyan</span>
                    </span>
                    <span class="hidden" data-check><?= $view->icon('Check', 'w-3.5 h-3.5') ?></span>
                </button>
            </div>
        </div>

        <!-- Web BookPress Sub-Site Shortcut -->
        <button type="button" data-toast="Website BookPress sắp ra mắt!"
                class="hidden lg:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-500 hover:to-teal-600 text-white text-xs font-bold transition-all shadow-md active:scale-95 cursor-pointer border border-emerald-400/30"
                title="Mở Website Riêng BookPress">
            <?= $view->icon('Globe', 'w-3.5 h-3.5 flex-shrink-0 text-emerald-200') ?>
            <span>Web BookPress</span>
        </button>

        <!-- Kênh Shop Button -->
        <a href="/dashboard"
           data-theme-part="btnSeller"
           class="hidden md:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-blue-600 via-indigo-600 to-cyan-600 hover:from-blue-500 hover:to-cyan-500 text-white font-bold shadow-blue-600/30 text-xs transition-all shadow-md active:scale-95 cursor-pointer"
           title="Kênh Quản Trị Cửa Hàng BookOwl">
            <?= $view->icon('Store', 'w-3.5 h-3.5 flex-shrink-0') ?>
            <span>Kênh Shop</span>
        </a>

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

        <!-- User Profile Avatar with luminous glowing ring -->
        <button type="button" data-toast="Trang cá nhân <?= $view->e($currentUserName) ?>"
                data-theme-part="avatarRing"
                class="relative focus:outline-hidden ring-2 ring-cyan-400 shadow-cyan-500/25 rounded-full p-0.5 transition-all hover:scale-105 cursor-pointer ml-0.5 shadow-md"
                title="<?= $view->e($currentUserName) ?> - Trang cá nhân" aria-label="Trang cá nhân">
            <img src="<?= $view->e($currentUserAvatar) ?>"
                 alt="<?= $view->e($currentUserName) ?> Avatar" width="32" height="32"
                 class="w-7 h-7 sm:w-8 sm:h-8 rounded-full object-cover">
        </button>
    </div>
</header>
