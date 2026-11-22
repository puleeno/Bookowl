<?php
/**
 * Messages page — /messages.
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var list<array<string, mixed>> $conversations
 * @var array<string, mixed> $currentUser
 * @var bool $isAdvancedLayout
 * @var string $userRole
 * @var array<string, mixed> $home
 * @var string|null $activeConversationId
 */
$activeConversationId = $activeConversationId ?? ($conversations[0]['id'] ?? '');
$activeConversation = null;
foreach ($conversations as $conv) {
    if (($conv['id'] ?? '') === $activeConversationId) {
        $activeConversation = $conv;
        break;
    }
}
if (!$activeConversation && $conversations) {
    $activeConversation = $conversations[0];
    $activeConversationId = $activeConversation['id'] ?? '';
}

$money = static fn (int $v): string => number_format($v, 0, ',', '.') . 'đ';

$channelColors = [
    'facebook' => 'bg-blue-50 text-blue-700 border-blue-200',
    'instagram' => 'bg-pink-50 text-pink-700 border-pink-200',
    'tiktok' => 'bg-slate-900 text-white border-slate-700',
    'zalo' => 'bg-sky-50 text-sky-700 border-sky-200',
    'shopee' => 'bg-orange-50 text-orange-700 border-orange-200',
    'bookpress' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'web' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'bookhub' => 'bg-blue-50 text-blue-700 border-blue-200',
];

$channelLabels = [
    'facebook' => 'Facebook',
    'instagram' => 'Instagram',
    'tiktok' => 'TikTok Shop',
    'zalo' => 'Zalo OA',
    'shopee' => 'Shopee',
    'bookpress' => 'BookPress',
    'web' => 'BookPress',
    'bookhub' => 'BookHub',
];

$statusColors = [
    'Chờ xử lý' => 'bg-amber-100 text-amber-800 border-amber-200',
    'Nháp' => 'bg-amber-100 text-amber-800 border-amber-200',
    'Giữ đơn' => 'bg-purple-100 text-purple-800 border-purple-200',
    'Đang giữ đơn' => 'bg-purple-100 text-purple-800 border-purple-200',
    'Đang giao' => 'bg-blue-100 text-blue-800 border-blue-200',
    'Đã giao' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
    'Đã hoàn thành' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
    'Đã hủy' => 'bg-rose-100 text-rose-800 border-rose-200',
    'Chờ thanh toán' => 'bg-amber-100 text-amber-800 border-amber-200',
];
?>
<div class="w-full bg-slate-50/50 min-h-screen text-slate-800">
    <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 py-4 pb-24 space-y-4">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium flex-wrap">
            <a href="/" class="hover:text-blue-600 transition-colors">Trang chủ</a>
            <span class="text-slate-400">/</span>
            <span class="text-slate-700 font-bold">Tin nhắn</span>
        </nav>

        <!-- Page header -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-1">
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                <?= $isAdvancedLayout ? 'Tin nhắn & Đơn đa kênh SNS' : 'Đoạn chat' ?>
            </h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                <?= $isAdvancedLayout
                    ? 'Quản lý tin nhắn và đơn hàng từ 6 kênh SNS: Facebook, Instagram, TikTok Shop, Zalo OA, Shopee, BookPress'
                    : 'Nhắn tin với bạn bè, cửa hàng sách và câu lạc bộ đọc sách trên BookOwl.'
                ?>
            </p>
        </div>

        <?php if ($isAdvancedLayout): ?>
            <!-- ============================================================
                 ADVANCED LAYOUT — Chat Order Center (Sellers / Admins)
                 ============================================================ -->

            <!-- Channel filter chips -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-3 shadow-2xs">
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                    <?php
                    $channelCounts = ['all' => count($conversations)];
                    foreach (['facebook', 'instagram', 'tiktok', 'zalo', 'shopee', 'bookpress', 'web', 'bookhub'] as $ch) {
                        $channelCounts[$ch] = 0;
                    }
                    foreach ($conversations as $c) {
                        $ch = $c['channel'] ?? 'web';
                        if (isset($channelCounts[$ch])) {
                            $channelCounts[$ch]++;
                        }
                    }
                    $filterTabs = [
                        ['id' => 'all', 'label' => 'Tất cả', 'count' => $channelCounts['all']],
                        ['id' => 'facebook', 'label' => 'Facebook', 'count' => $channelCounts['facebook']],
                        ['id' => 'instagram', 'label' => 'Instagram', 'count' => $channelCounts['instagram']],
                        ['id' => 'tiktok', 'label' => 'TikTok', 'count' => $channelCounts['tiktok']],
                        ['id' => 'zalo', 'label' => 'Zalo OA', 'count' => $channelCounts['zalo']],
                        ['id' => 'shopee', 'label' => 'Shopee', 'count' => $channelCounts['shopee']],
                        ['id' => 'bookpress', 'label' => 'BookPress', 'count' => $channelCounts['bookpress'] + $channelCounts['web']],
                    ];
                    foreach ($filterTabs as $tab): ?>
                        <button type="button" class="msg-channel-btn px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-colors cursor-pointer <?= $tab['id'] === 'all' ? 'bg-blue-600 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' ?>" data-channel="<?= $view->e($tab['id']) ?>">
                            <?= $view->e($tab['label']) ?>
                            <span class="ml-1 text-[10px] px-1.5 py-0.2 rounded-full font-bold <?= $tab['id'] === 'all' ? 'bg-white/20 text-white' : 'bg-white text-slate-700' ?>"><?= (int) $tab['count'] ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2-column chat layout: list + conversation -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

                <!-- Conversation list (left) -->
                <div class="md:col-span-4 lg:col-span-3 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <!-- Search -->
                    <div class="p-3 border-b border-slate-100">
                        <div class="relative">
                            <?= $view->icon('Search', 'w-4 h-4 text-slate-400 absolute left-3 top-2.5') ?>
                            <input type="text" id="msg-search" placeholder="Tìm khách hàng, mã đơn..." class="w-full bg-slate-100 text-xs pl-9 pr-3 py-2 rounded-full placeholder-slate-400 text-slate-800 focus:outline-hidden focus:bg-white focus:ring-2 focus:ring-blue-500/20 transition-all" />
                        </div>
                    </div>

                    <!-- Conversation items -->
                    <div class="max-h-[600px] overflow-y-auto divide-y divide-slate-100" id="msg-conv-list">
                        <?php if ($conversations === []): ?>
                            <div class="p-6 text-center text-slate-400 text-xs">Không có tin nhắn nào</div>
                        <?php else: ?>
                            <?php foreach ($conversations as $item):
                                $isActive = ($item['id'] ?? '') === $activeConversationId;
                                $ch = $item['channel'] ?? 'web';
                                $badgeInfo = $channelColors[$ch] ?? $channelColors['web'];
                                $channelLabel = $channelLabels[$ch] ?? 'BookPress';
                                $order = $item['order'] ?? [];
                                $orderId = $order['id'] ?? '';
                                $orderStatus = $order['status'] ?? '';
                                $statusClass = $statusColors[$orderStatus] ?? $statusColors['Chờ xử lý'];
                            ?>
                                <a href="/messages/<?= $view->e($item['id']) ?>" class="msg-conv-item block p-3 hover:bg-blue-50/40 cursor-pointer transition-colors <?= $isActive ? 'bg-blue-50/70 border-l-4 border-blue-600' : '' ?>" data-channel="<?= $view->e($ch) ?>" data-search="<?= $view->e(mb_strtolower(($item['customer']['name'] ?? '') . ' ' . $orderId . ' ' . ($order['bookTitle'] ?? ''))) ?>">
                                    <div class="flex items-start gap-2.5">
                                        <img src="<?= $view->e($item['customer']['avatar'] ?? '') ?>" alt="" class="w-10 h-10 rounded-full object-cover border border-slate-200 flex-shrink-0" />
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-1">
                                                <h4 class="text-xs font-bold text-slate-900 truncate"><?= $view->e($item['customer']['name'] ?? 'Khách hàng') ?></h4>
                                                <span class="text-[10px] text-slate-400 whitespace-nowrap"><?= $view->e($item['lastMessageTime'] ?? '') ?></span>
                                            </div>
                                            <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md border inline-block mt-0.5 <?= $view->e($badgeInfo) ?>"><?= $view->e($channelLabel) ?></span>
                                            <p class="text-[11px] text-slate-600 truncate mt-1"><?= $view->e($item['lastMessage'] ?? '') ?></p>
                                            <?php if ($orderId): ?>
                                                <div class="flex items-center justify-between gap-1 mt-1.5 pt-1 border-t border-slate-100">
                                                    <span class="text-[10px] text-slate-500 font-mono truncate"><?= $view->e($orderId) ?></span>
                                                    <span class="px-1.5 py-0.2 rounded-md font-bold text-[9px] flex-shrink-0 <?= $view->e($statusClass) ?>"><?= $view->e($orderStatus) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (($item['unreadCount'] ?? 0) > 0): ?>
                                            <span class="w-5 h-5 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center flex-shrink-0"><?= (int) $item['unreadCount'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Active conversation (right) -->
                <div class="md:col-span-8 lg:col-span-9 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col" style="min-height: 600px;">
                    <?php if ($activeConversation):
                        $customer = $activeConversation['customer'] ?? [];
                        $order = $activeConversation['order'] ?? [];
                        $messages = $activeConversation['messages'] ?? [];
                        $ch = $activeConversation['channel'] ?? 'web';
                        $badgeInfo = $channelColors[$ch] ?? $channelColors['web'];
                        $channelLabel = $channelLabels[$ch] ?? 'BookPress';
                        $orderId = $order['id'] ?? '';
                        $bookTitle = $order['bookTitle'] ?? '';
                        $orderStatus = $order['status'] ?? '';
                        $statusClass = $statusColors[$orderStatus] ?? $statusColors['Chờ xử lý'];
                    ?>
                        <!-- Chat header -->
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 flex-shrink-0">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="<?= $view->e($customer['avatar'] ?? '') ?>" alt="" class="w-9 h-9 rounded-full object-cover border border-slate-200 flex-shrink-0" />
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="font-bold text-sm text-slate-900 truncate"><?= $view->e($customer['name'] ?? 'Khách hàng') ?></h3>
                                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md border flex-shrink-0 <?= $view->e($badgeInfo) ?>"><?= $view->e($channelLabel) ?></span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 truncate"><?= $view->e($customer['phone'] ?? $customer['socialHandle'] ?? '') ?></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                <button type="button" id="msg-draft-btn" class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 rounded-xl text-xs font-bold cursor-pointer transition-colors" title="Soạn draft đơn hàng">
                                    <?= $view->icon('Sparkles', 'w-3.5 h-3.5') ?><span class="hidden sm:inline">Soạn Đơn</span>
                                </button>
                                <button type="button" id="msg-hold-btn" class="px-2.5 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-900 border border-purple-200 rounded-xl text-xs font-bold cursor-pointer transition-colors" title="Giữ đơn">
                                    <?= $view->icon('Bookmark', 'w-3.5 h-3.5') ?><span class="hidden sm:inline">Giữ Đơn</span>
                                </button>
                                <button type="button" id="msg-confirm-btn" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold cursor-pointer transition-colors" title="Chốt đơn">
                                    <?= $view->icon('Check', 'w-3.5 h-3.5') ?><span class="hidden sm:inline">Chốt Đơn</span>
                                </button>
                            </div>
                        </div>

                        <!-- Order banner -->
                        <?php if ($orderId): ?>
                            <div class="px-4 py-2 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-blue-100 flex items-center justify-between gap-2 flex-shrink-0">
                                <div class="flex items-center gap-2 min-w-0">
                                    <?php if (!empty($order['bookImage'])): ?>
                                        <img src="<?= $view->e($order['bookImage']) ?>" alt="" class="w-8 h-11 object-cover rounded-md border border-blue-200 flex-shrink-0" />
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-mono font-bold text-blue-800 text-xs"><?= $view->e($orderId) ?></span>
                                            <span class="text-[10px] px-1.5 py-0.2 rounded-md border font-bold flex-shrink-0 <?= $view->e($statusClass) ?>"><?= $view->e($orderStatus) ?></span>
                                        </div>
                                        <p class="text-[11px] font-bold text-slate-900 truncate"><?= $view->e($bookTitle) ?></p>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <span class="font-extrabold text-rose-600 text-xs tabular-nums"><?= $money((int) ($order['price'] ?? 0)) ?></span>
                                    <span class="block text-[10px] text-slate-500">SL: <?= (int) ($order['quantity'] ?? 1) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Messages area -->
                        <div class="flex-1 overflow-y-auto p-4 space-y-3" id="msg-messages" style="max-height: 400px;">
                            <?php if ($messages === []): ?>
                                <div class="text-center text-slate-400 text-xs py-8">Chưa có tin nhắn nào.</div>
                            <?php else: ?>
                                <?php foreach ($messages as $msg):
                                    $isSeller = ($msg['sender'] ?? '') === 'seller';
                                    $isSystem = ($msg['sender'] ?? '') === 'system';
                                    $orderActionType = $msg['orderActionType'] ?? '';
                                ?>
                                    <?php if ($orderActionType === 'draft_created'): ?>
                                        <div class="flex justify-center">
                                            <div class="bg-amber-50 border border-amber-200 text-amber-950 p-3 rounded-xl max-w-md text-xs space-y-1.5">
                                                <p class="font-extrabold text-amber-900 flex items-center gap-1.5"><?= $view->icon('Sparkles', 'w-4 h-4') ?> BookOwl AI: Đơn Nháp</p>
                                                <p class="whitespace-pre-wrap font-medium"><?= $view->e($msg['text'] ?? '') ?></p>
                                                <button type="button" class="confirm-draft-btn px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold cursor-pointer">Xác Nhận Chốt Đơn</button>
                                            </div>
                                        </div>
                                    <?php elseif ($orderActionType === 'order_confirmed'): ?>
                                        <div class="flex justify-center">
                                            <div class="bg-emerald-50 border border-emerald-200 text-emerald-950 p-3 rounded-xl max-w-md text-xs space-y-1.5">
                                                <p class="font-extrabold text-emerald-900 flex items-center gap-1.5"><?= $view->icon('CheckCircle2', 'w-4 h-4') ?> Đã Chốt Đơn</p>
                                                <p class="whitespace-pre-wrap font-medium"><?= $view->e($msg['text'] ?? '') ?></p>
                                            </div>
                                        </div>
                                    <?php elseif ($orderActionType === 'order_held'): ?>
                                        <div class="flex justify-center">
                                            <div class="bg-purple-50 border border-purple-200 text-purple-950 p-3 rounded-xl max-w-md text-xs space-y-1.5">
                                                <p class="font-extrabold text-purple-900 flex items-center gap-1.5"><?= $view->icon('Bookmark', 'w-4 h-4') ?> Đã Giữ Đơn</p>
                                                <p class="whitespace-pre-wrap font-medium"><?= $view->e($msg['text'] ?? '') ?></p>
                                            </div>
                                        </div>
                                    <?php elseif ($isSystem): ?>
                                        <div class="flex justify-center">
                                            <span class="bg-slate-100 text-slate-600 text-[10px] font-semibold px-3 py-1 rounded-full max-w-sm text-center"><?= $view->e($msg['text'] ?? '') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="flex items-end gap-2 <?= $isSeller ? 'justify-end' : 'justify-start' ?>">
                                            <?php if (!$isSeller): ?>
                                                <img src="<?= $view->e($customer['avatar'] ?? '') ?>" alt="" class="w-7 h-7 rounded-full object-cover border border-slate-200 flex-shrink-0" />
                                            <?php endif; ?>
                                            <div class="max-w-[75%] p-2.5 rounded-2xl text-xs leading-relaxed font-medium <?= $isSeller ? 'bg-blue-600 text-white rounded-br-sm' : 'bg-slate-100 text-slate-800 rounded-bl-sm' ?>">
                                                <p class="whitespace-pre-wrap"><?= $view->e($msg['text'] ?? '') ?></p>
                                                <span class="block text-[9px] mt-1 text-right opacity-60"><?= $view->e($msg['timestamp'] ?? '') ?></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Quick replies + input -->
                        <div class="border-t border-slate-100 flex-shrink-0">
                            <div class="px-3 py-1.5 bg-slate-50 border-b border-slate-100 flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                                <span class="text-[10px] font-bold text-slate-400 uppercase flex-shrink-0">Mẫu:</span>
                                <?php
                                $quickReplies = [
                                    'Dạ cuốn này shop còn sẵn hàng ạ!',
                                    'Shop gói kỹ 3 lớp chống sốc nha.',
                                    'Đơn từ 200k được FREESHIP ạ.',
                                    'Bạn gửi SĐT & địa chỉ để lên đơn nhé!',
                                ];
                                foreach ($quickReplies as $reply): ?>
                                    <button type="button" class="msg-quick-reply px-2.5 py-1 bg-white border border-slate-200 hover:border-blue-300 hover:text-blue-700 text-slate-600 text-[10px] font-semibold rounded-full whitespace-nowrap transition-colors flex-shrink-0 cursor-pointer" data-text="<?= $view->e($reply) ?>"><?= $view->e($reply) ?></button>
                                <?php endforeach; ?>
                            </div>
                            <div class="p-2.5 flex items-center gap-2">
                                <input type="text" id="msg-input" placeholder="Nhắn tin..." class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/20" />
                                <button type="button" id="msg-send-btn" class="p-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white transition-colors cursor-pointer flex-shrink-0" title="Gửi">
                                    <?= $view->icon('Send', 'w-4 h-4') ?>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex-1 flex items-center justify-center p-8 text-slate-400 text-sm">Chọn một cuộc hội thoại để bắt đầu nhắn tin.</div>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <!-- ============================================================
                 SIMPLE LAYOUT — Messenger (Buyers / Readers)
                 ============================================================ -->

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

                <!-- Conversation list (left) -->
                <div class="md:col-span-4 lg:col-span-3 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="p-3 border-b border-slate-100">
                        <div class="relative">
                            <?= $view->icon('Search', 'w-4 h-4 text-slate-400 absolute left-3 top-2.5') ?>
                            <input type="text" id="user-msg-search" placeholder="Tìm kiếm..." class="w-full bg-slate-100 text-xs pl-9 pr-3 py-2 rounded-full placeholder-slate-400 text-slate-800 focus:outline-hidden focus:bg-white focus:ring-2 focus:ring-blue-500/20 transition-all" />
                        </div>
                    </div>
                    <div class="max-h-[600px] overflow-y-auto divide-y divide-slate-100">
                        <?php if ($conversations === []): ?>
                            <div class="p-6 text-center text-slate-400 text-xs">Không có đoạn chat nào</div>
                        <?php else: ?>
                            <?php foreach ($conversations as $contact):
                                $isSelected = ($contact['id'] ?? '') === $activeConversationId;
                                $isStore = in_array($contact['channel'] ?? '', ['bookpress', 'web', 'facebook', 'instagram', 'tiktok', 'zalo', 'shopee'], true);
                            ?>
                                <a href="/messages/<?= $view->e($contact['id']) ?>" class="msg-user-conv-item block p-3 cursor-pointer transition-colors <?= $isSelected ? 'bg-blue-50/80 border-l-4 border-blue-600' : 'hover:bg-slate-50' ?>" data-search="<?= $view->e(mb_strtolower($contact['customer']['name'] ?? '')) ?>">
                                    <div class="flex items-center gap-2.5">
                                        <div class="relative flex-shrink-0">
                                            <img src="<?= $view->e($contact['customer']['avatar'] ?? '') ?>" alt="" class="w-11 h-11 rounded-full object-cover" />
                                            <?php if (($contact['unreadCount'] ?? 0) > 0): ?>
                                                <span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full" />
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-1">
                                                <h4 class="text-xs font-bold text-slate-900 truncate"><?= $view->e($contact['customer']['name'] ?? '') ?></h4>
                                                <span class="text-[10px] text-slate-400 flex-shrink-0"><?= $view->e($contact['lastMessageTime'] ?? '') ?></span>
                                            </div>
                                            <p class="text-xs text-slate-500 truncate mt-0.5"><?= $view->e($contact['lastMessage'] ?? '') ?></p>
                                        </div>
                                        <?php if (($contact['unreadCount'] ?? 0) > 0): ?>
                                            <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center flex-shrink-0"><?= (int) $contact['unreadCount'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Active chat (right) -->
                <div class="md:col-span-8 lg:col-span-9 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden flex flex-col" style="min-height: 600px;">
                    <?php if ($activeConversation):
                        $customer = $activeConversation['customer'] ?? [];
                        $messages = $activeConversation['messages'] ?? [];
                        $order = $activeConversation['order'] ?? [];
                        $isStore = in_array($activeConversation['channel'] ?? '', ['bookpress', 'web', 'facebook', 'instagram', 'tiktok', 'zalo', 'shopee'], true);
                    ?>
                        <!-- Chat header -->
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 flex-shrink-0">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="relative flex-shrink-0">
                                    <img src="<?= $view->e($customer['avatar'] ?? '') ?>" alt="" class="w-9 h-9 rounded-full object-cover" />
                                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 border-2 border-white rounded-full" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="font-bold text-sm text-slate-900 truncate"><?= $view->e($customer['name'] ?? '') ?></h3>
                                        <?php if ($isStore): ?>
                                            <span class="w-4 h-4 bg-blue-600 text-white rounded-full flex items-center justify-center flex-shrink-0"><?= $view->icon('Check', 'w-3 h-3') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-[10px] text-slate-500 flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block" />
                                        Đang hoạt động
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 flex-shrink-0">
                                <button type="button" class="p-2 rounded-full text-blue-600 hover:bg-blue-50 transition-colors cursor-pointer" title="Gọi thoại"><?= $view->icon('Phone', 'w-4 h-4') ?></button>
                                <button type="button" class="p-2 rounded-full text-blue-600 hover:bg-blue-50 transition-colors cursor-pointer" title="Gọi video"><?= $view->icon('Video', 'w-4 h-4') ?></button>
                            </div>
                        </div>

                        <!-- Messages -->
                        <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50/30" id="user-msg-messages" style="max-height: 450px;">
                            <!-- Profile intro -->
                            <div class="text-center py-4 border-b border-slate-100/80 mb-2">
                                <img src="<?= $view->e($customer['avatar'] ?? '') ?>" alt="" class="w-16 h-16 rounded-full object-cover mx-auto shadow-md ring-4 ring-slate-100" />
                                <h4 class="font-extrabold text-sm text-slate-900 mt-2"><?= $view->e($customer['name'] ?? '') ?></h4>
                                <p class="text-[11px] text-slate-500 max-w-sm mx-auto mt-1">
                                    <?= $isStore ? 'Gian hàng chính thức trên BookOwl' : 'Bạn bè BookOwl' ?>
                                </p>
                            </div>

                            <div class="flex justify-center">
                                <span class="text-[10px] font-semibold text-slate-400 bg-slate-100 px-3 py-1 rounded-full">Hôm nay</span>
                            </div>

                            <?php if ($messages === []): ?>
                                <div class="text-center text-slate-400 text-xs py-6">Chưa có tin nhắn. Hãy bắt đầu trò chuyện!</div>
                            <?php else: ?>
                                <?php foreach ($messages as $msg):
                                    $isMe = in_array($msg['sender'] ?? '', ['me', 'seller'], true);
                                    $isSystem = ($msg['sender'] ?? '') === 'system';
                                ?>
                                    <?php if ($isSystem): ?>
                                        <div class="flex justify-center">
                                            <span class="bg-slate-100 text-slate-600 text-[10px] font-semibold px-3 py-1 rounded-full text-center max-w-sm"><?= $view->e($msg['text'] ?? '') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="flex flex-col <?= $isMe ? 'items-end' : 'items-start' ?> space-y-1">
                                            <div class="flex items-end gap-2 max-w-[75%] <?= $isMe ? 'flex-row-reverse' : '' ?>">
                                                <?php if (!$isMe): ?>
                                                    <img src="<?= $view->e($customer['avatar'] ?? '') ?>" alt="" class="w-7 h-7 rounded-full object-cover flex-shrink-0" />
                                                <?php endif; ?>
                                                <div class="p-2.5 text-xs leading-relaxed <?= $isMe ? 'bg-blue-600 text-white rounded-2xl rounded-br-sm' : 'bg-slate-100 text-slate-800 rounded-2xl rounded-bl-sm' ?>">
                                                    <p class="whitespace-pre-wrap"><?= $view->e($msg['text'] ?? '') ?></p>
                                                    <?php if (!empty($msg['attachedBook'])):
                                                        $bk = $msg['attachedBook'];
                                                    ?>
                                                        <div class="mt-2 p-2 bg-white text-slate-900 rounded-lg border border-slate-200 flex items-center gap-2">
                                                            <img src="<?= $view->e($bk['coverImage'] ?? '') ?>" alt="" class="w-10 h-14 object-cover rounded flex-shrink-0" />
                                                            <div class="min-w-0">
                                                                <p class="font-bold text-xs truncate"><?= $view->e($bk['title'] ?? '') ?></p>
                                                                <p class="text-[10px] text-slate-500"><?= $view->e($bk['author'] ?? '') ?></p>
                                                                <p class="text-xs font-black text-blue-600"><?= $money((int) ($bk['price'] ?? 0)) ?></p>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <span class="text-[9px] text-slate-400 px-1"><?= $view->e($msg['timestamp'] ?? '') ?></span>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Input -->
                        <div class="p-2.5 border-t border-slate-100 flex items-center gap-2 flex-shrink-0">
                            <button type="button" class="p-2 rounded-full text-blue-600 hover:bg-blue-50 transition-colors cursor-pointer flex-shrink-0" title="Chia sẻ sách"><?= $view->icon('BookOpen', 'w-5 h-5') ?></button>
                            <input type="text" id="user-msg-input" placeholder="Nhắn tin..." class="flex-1 px-3.5 py-2 rounded-full border border-slate-200 bg-slate-50 text-xs text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/20" />
                            <button type="button" id="user-msg-send-btn" class="p-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white transition-colors cursor-pointer flex-shrink-0" title="Gửi">
                                <?= $view->icon('Send', 'w-4 h-4') ?>
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="flex-1 flex items-center justify-center p-8 text-slate-400 text-sm">Chọn một đoạn chat để bắt đầu.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<script>
(function() {
    'use strict';

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function showToast(message) {
        let toast = document.getElementById('bookowl-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'bookowl-toast';
            toast.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 text-white font-bold text-xs px-4 py-2.5 rounded-full shadow-2xl items-center gap-2 border border-slate-700';
            document.body.appendChild(toast);
        }
        toast.innerHTML = '<span>' + escapeHtml(message) + '</span>';
        toast.style.display = 'flex';
        setTimeout(function() { toast.style.display = 'none'; }, 3000);
    }

    function scrollMessagesToBottom(containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    }

    // Advanced layout
    const msgChannelBtns = document.querySelectorAll('.msg-channel-btn');
    const msgConvItems = document.querySelectorAll('.msg-conv-item');
    const msgSearch = document.getElementById('msg-search');
    const msgInput = document.getElementById('msg-input');
    const msgSendBtn = document.getElementById('msg-send-btn');
    const msgMessages = document.getElementById('msg-messages');
    const msgQuickReplies = document.querySelectorAll('.msg-quick-reply');
    const msgDraftBtn = document.getElementById('msg-draft-btn');
    const msgHoldBtn = document.getElementById('msg-hold-btn');
    const msgConfirmBtn = document.getElementById('msg-confirm-btn');
    const confirmDraftBtns = document.querySelectorAll('.confirm-draft-btn');

    let selectedChannel = 'all';

    msgChannelBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            selectedChannel = btn.dataset.channel;
            msgChannelBtns.forEach(function(b) {
                const active = b.dataset.channel === selectedChannel;
                b.classList.toggle('bg-blue-600', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('bg-slate-100', !active);
                b.classList.toggle('text-slate-600', !active);
            });
            filterConversations();
        });
    });

    if (msgSearch) {
        msgSearch.addEventListener('input', filterConversations);
    }

    function filterConversations() {
        const query = (msgSearch ? msgSearch.value : '').toLowerCase();
        msgConvItems.forEach(function(item) {
            const channel = item.dataset.channel || '';
            const search = item.dataset.search || '';
            const matchesChannel = selectedChannel === 'all' || channel === selectedChannel;
            const matchesSearch = query === '' || search.indexOf(query) !== -1;
            item.style.display = (matchesChannel && matchesSearch) ? 'block' : 'none';
        });
    }

    function sendAdvancedMessage() {
        if (!msgInput || !msgMessages) return;
        const text = msgInput.value.trim();
        if (!text) return;
        msgInput.value = '';

        const time = new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
        const customerAvatar = document.querySelector('#msg-messages')?.closest('.md\\:col-span-8')?.querySelector('.w-9.h-9')?.src || '';

        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-end gap-2 justify-end';

        const bubble = document.createElement('div');
        bubble.className = 'max-w-[75%] p-2.5 rounded-2xl text-xs leading-relaxed font-medium bg-blue-600 text-white rounded-br-sm';
        bubble.innerHTML = '<p class="whitespace-pre-wrap">' + escapeHtml(text) + '</p><span class="block text-[9px] mt-1 text-right opacity-60">' + time + '</span>';

        wrapper.appendChild(bubble);
        msgMessages.appendChild(wrapper);
        scrollMessagesToBottom('msg-messages');

        // Simulated reply
        setTimeout(function() {
            const replyWrapper = document.createElement('div');
            replyWrapper.className = 'flex items-end gap-2 justify-start';
            if (customerAvatar) {
                const avatar = document.createElement('img');
                avatar.src = customerAvatar;
                avatar.className = 'w-7 h-7 rounded-full object-cover border border-slate-200 flex-shrink-0';
                replyWrapper.appendChild(avatar);
            }
            const replyBubble = document.createElement('div');
            replyBubble.className = 'max-w-[75%] p-2.5 rounded-2xl text-xs leading-relaxed font-medium bg-slate-100 text-slate-800 rounded-bl-sm';
            replyBubble.innerHTML = '<p class="whitespace-pre-wrap">Dạ shop đã ghi nhận tin nhắn của bạn ạ! Nhân viên sẽ phản hồi sớm nhé ạ ❤️</p><span class="block text-[9px] mt-1 text-right opacity-40">' + time + '</span>';
            replyWrapper.appendChild(replyBubble);
            msgMessages.appendChild(replyWrapper);
            scrollMessagesToBottom('msg-messages');
        }, 1500);
    }

    if (msgSendBtn) {
        msgSendBtn.addEventListener('click', sendAdvancedMessage);
    }
    if (msgInput) {
        msgInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendAdvancedMessage();
            }
        });
    }

    msgQuickReplies.forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (msgInput) {
                msgInput.value = btn.dataset.text || '';
                sendAdvancedMessage();
            }
        });
    });

    if (msgDraftBtn) {
        msgDraftBtn.addEventListener('click', function() {
            showToast('⚡ Đang soạn draft đơn hàng...');
            setTimeout(function() { showToast('⚡ Đã soạn draft đơn hàng thành công!'); }, 1000);
        });
    }

    if (msgHoldBtn) {
        msgHoldBtn.addEventListener('click', function() {
            showToast('Đã giữ đơn cho khách.');
        });
    }

    if (msgConfirmBtn) {
        msgConfirmBtn.addEventListener('click', function() {
            showToast('✅ Đã chốt đơn thành công!');
        });
    }

    confirmDraftBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            showToast('✅ Đã chốt đơn từ draft!');
        });
    });

    // Simple layout
    const userSearch = document.getElementById('user-msg-search');
    const userConvItems = document.querySelectorAll('.msg-user-conv-item');
    const userInput = document.getElementById('user-msg-input');
    const userSendBtn = document.getElementById('user-msg-send-btn');
    const userMessages = document.getElementById('user-msg-messages');

    if (userSearch) {
        userSearch.addEventListener('input', function() {
            const query = userSearch.value.toLowerCase();
            userConvItems.forEach(function(item) {
                const search = item.dataset.search || '';
                item.style.display = (query === '' || search.indexOf(query) !== -1) ? 'block' : 'none';
            });
        });
    }

    function sendUserMessage() {
        if (!userInput || !userMessages) return;
        const text = userInput.value.trim();
        if (!text) return;
        userInput.value = '';

        const time = new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });

        const wrapper = document.createElement('div');
        wrapper.className = 'flex flex-col items-end space-y-1';

        const inner = document.createElement('div');
        inner.className = 'flex items-end gap-2 max-w-[75%] flex-row-reverse';

        const bubble = document.createElement('div');
        bubble.className = 'p-2.5 text-xs leading-relaxed bg-blue-600 text-white rounded-2xl rounded-br-sm';
        bubble.innerHTML = '<p class="whitespace-pre-wrap">' + escapeHtml(text) + '</p>';

        inner.appendChild(bubble);
        wrapper.appendChild(inner);

        const timeEl = document.createElement('span');
        timeEl.className = 'text-[9px] text-slate-400 px-1';
        timeEl.textContent = time;
        wrapper.appendChild(timeEl);

        userMessages.appendChild(wrapper);
        scrollMessagesToBottom('user-msg-messages');

        // Simulated reply
        setTimeout(function() {
            const replyWrapper = document.createElement('div');
            replyWrapper.className = 'flex flex-col items-start space-y-1';

            const replyInner = document.createElement('div');
            replyInner.className = 'flex items-end gap-2 max-w-[75%]';

            const avatar = document.createElement('img');
            const convImg = document.querySelector('.msg-user-conv-item.bg-blue-50\\/80 img, .msg-user-conv-item img');
            avatar.src = convImg ? convImg.src : '';
            avatar.className = 'w-7 h-7 rounded-full object-cover flex-shrink-0';
            replyInner.appendChild(avatar);

            const replyBubble = document.createElement('div');
            replyBubble.className = 'p-2.5 text-xs leading-relaxed bg-slate-100 text-slate-800 rounded-2xl rounded-bl-sm';
            replyBubble.innerHTML = '<p class="whitespace-pre-wrap">Cảm ơn bạn đã nhắn tin! Mình sẽ phản hồi sớm nhé 😊</p>';

            replyInner.appendChild(replyBubble);
            replyWrapper.appendChild(replyInner);

            const replyTime = document.createElement('span');
            replyTime.className = 'text-[9px] text-slate-400 px-1 pl-9';
            replyTime.textContent = time;
            replyWrapper.appendChild(replyTime);

            userMessages.appendChild(replyWrapper);
            scrollMessagesToBottom('user-msg-messages');
        }, 1500);
    }

    if (userSendBtn) {
        userSendBtn.addEventListener('click', sendUserMessage);
    }
    if (userInput) {
        userInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendUserMessage();
            }
        });
    }

    // Initial scroll
    scrollMessagesToBottom('msg-messages');
    scrollMessagesToBottom('user-msg-messages');
})();
</script>