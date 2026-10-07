<?php
/** @var array<string,mixed> $posts */
/** @var array<string,mixed> $books */
?>
<!-- Mobile Navbar -->
<header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-gray-200 lg:hidden">
    <div class="flex items-center justify-between px-4 h-14">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-gradient-to-r from-blue-600 to-emerald-600 rounded-lg flex items-center justify-center shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="text-white">
                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                </svg>
            </div>
            <span class="text-lg font-bold tracking-tight bg-gradient-to-r from-blue-600 to-emerald-600 bg-clip-text text-transparent">BookOwl</span>
        </div>
        <div class="flex items-center gap-2">
            <button class="w-9 h-9 flex items-center justify-center rounded-full hover:bg-gray-100 transition-colors" data-action="open-search">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-700">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
            </button>
            <button class="w-9 h-9 flex items-center justify-center rounded-full hover:bg-gray-100 transition-colors relative" data-action="open-notifications">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-700">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                </svg>
                <span class="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 bg-red-500 text-white text-[10px] font-semibold rounded-full flex items-center justify-center shadow-sm">3</span>
            </button>
            <button class="w-9 h-9 flex items-center justify-center rounded-full hover:bg-gray-100 transition-colors" data-action="open-ai">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-700">
                    <path d="M12 8V4H8" />
                    <rect width="16" height="12" x="4" y="8" rx="2" />
                    <path d="M2 14h2" />
                    <path d="M20 14h2" />
                    <path d="M15 13v2" />
                    <path d="M9 13v2" />
                </svg>
            </button>
        </div>
    </div>
</header>

<!-- Main Content -->
<main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-4 pb-20 lg:pb-8">
    <div class="flex gap-6">
        <!-- Left Sidebar (Desktop) -->
        <aside class="hidden lg:flex lg:w-64 xl:w-72 flex-col gap-4 sticky top-20 self-start h-[calc(100vh-5rem)] overflow-y-auto no-scrollbar pr-1">
            <!-- User Card -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full overflow-hidden ring-2 ring-blue-100">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=200" alt="User Avatar" class="w-full h-full object-cover" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-900 truncate">Phan Vn Ho�ng</p>
                        <p class="text-sm text-gray-500 truncate">@phanhoang.bookowl</p>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="p-2 rounded-lg bg-gray-50">
                        <p class="font-semibold text-gray-900">42</p>
                        <p class="text-gray-500">B�i vit</p>
                    </div>
                    <div class="p-2 rounded-lg bg-gray-50">
                        <p class="font-semibold text-gray-900">1.2K</p>
                        <p class="text-gray-500">Ngi theo d�i</p>
                    </div>
                    <div class="p-2 rounded-lg bg-gray-50">
                        <p class="font-semibold text-gray-900">856</p>
                        <p class="text-gray-500">ang theo d�i</p>
                    </div>
                </div>
                <button class="mt-4 w-full inline-flex items-center justify-center gap-2 h-9 px-4 rounded-lg bg-gradient-to-r from-blue-600 to-emerald-600 text-white text-sm font-medium shadow-sm hover:opacity-95 transition-opacity" data-action="open-create-post">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14" />
                        <path d="M12 5v14" />
                    </svg>
                    To b�i vit
                </button>
            </div>
        </aside>

        <!-- Center Feed -->
        <section class="flex-1 min-w-0 max-w-2xl mx-auto lg:mx-0 space-y-4">
            <!-- Stories -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-3 overflow-hidden">
                <div class="flex gap-3 overflow-x-auto no-scrollbar snap-x snap-mandatory">
                    <div class="flex-shrink-0 flex flex-col items-center gap-1.5 w-16 cursor-pointer group">
                        <div class="relative w-14 h-14 rounded-full border-2 border-dashed border-gray-300 flex items-center justify-center group-hover:border-blue-500 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="text-gray-400 group-hover:text-blue-500">
                                <path d="M5 12h14" />
                                <path d="M12 5v14" />
                            </svg>
                        </div>
                        <span class="text-[11px] text-gray-600 truncate w-full text-center">Th�m</span>
                    </div>
                    <?php foreach ([1,2,3,4,5] as $s): ?>
                    <div class="flex-shrink-0 flex flex-col items-center gap-1.5 w-16 cursor-pointer">
                        <div class="w-14 h-14 rounded-full p-0.5 bg-gradient-to-tr from-pink-500 via-red-500 to-yellow-500">
                            <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=200" class="w-full h-full rounded-full object-cover border-2 border-white" />
                        </div>
                        <span class="text-[11px] text-gray-700 truncate w-full text-center">User <?= $s ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Posts -->
            <?php if (!empty($posts)): ?>
                <?php foreach ($posts as $post): ?>
                <?php require __DIR__ . '/../components/post-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Right Sidebar -->
        <aside class="hidden lg:flex lg:w-72 xl:w-80 flex-col gap-4 sticky top-20 self-start h-[calc(100vh-5rem)] overflow-y-auto no-scrollbar">
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4">
                <h3 class="font-semibold text-gray-900 mb-3">S�ch ni bt</h3>
                <div class="space-y-3">
                    <?php if (!empty($books)): ?>
                        <?php foreach (array_slice($books, 0, 3) as $book): ?>
                        <?php require __DIR__ . '/../components/book-card-mini.php'; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</main>

<!-- Bottom Navigation (Mobile) -->
<nav class="fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-gray-200 lg:hidden safe-bottom shadow-[0_-1px_3px_rgba(0,0,0,0.05)]">
    <div class="grid grid-cols-5 h-16">
        <?php
        $navItems = [
            ['id'=>'home','icon'=>'home','label'=>'Trang ch'],
            ['id'=>'reviews','icon'=>'book','label'=>'Review'],
            ['id'=>'store','icon'=>'store','label'=>'Ca h�ng'],
            ['id'=>'auction','icon'=>'gavel','label'=>'u gi�'],
            ['id'=>'profile','icon'=>'user','label'=>'H s'],
        ];
        $activeTab = $activeTab ?? 'home';
        foreach ($navItems as $item):
        $active = ($activeTab === $item['id']);
        ?>
        <button class="flex flex-col items-center justify-center gap-0.5 transition-colors relative <?= $active ? 'text-blue-600' : 'text-gray-500 hover:text-gray-700' ?>" data-tab="<?= $item['id'] ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="<?= $active ? '2.5' : '2' ?>" stroke-linecap="round" stroke-linejoin="round">
                <?php if ($item['icon']==='home'): ?>
                <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                <?php elseif ($item['icon']==='book'): ?>
                <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                <?php elseif ($item['icon']==='store'): ?>
                <path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7" />
                <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8" />
                <path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4" />
                <path d="M2 7h20" />
                <path d="M22 7v3a2 2 0 0 1-2 2v0a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12v0a2 2 0 0 1-2-2V7" />
                <?php elseif ($item['icon']==='gavel'): ?>
                <path d="m14 13-7.5 7.5c-.83.83-2.17.83-3 0 0 0 0 0 0 0a2.12 2.12 0 0 1 0-3L11 10" />
                <path d="m16 16 6-6" />
                <path d="m8 8 6-6" />
                <path d="m9 7 8 8" />
                <path d="m21 11-8-8" />
                <?php elseif ($item['icon']==='user'): ?>
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
                <?php endif; ?>
            </svg>
            <span class="text-[10px] font-medium leading-none"><?= $item['label'] ?></span>
            <?php if ($active): ?><span class="absolute top-1 w-1 h-1 rounded-full bg-blue-600"></span><?php endif; ?>
        </button>
        <?php endforeach; ?>
    </div>
</nav>

<!-- Toast -->
<div id="bookowl-toast" class="fixed top-4 left-1/2 -translate-x-1/2 z-50 px-4 py-2 rounded-full bg-gray-900 text-white text-sm shadow-lg hidden"></div>