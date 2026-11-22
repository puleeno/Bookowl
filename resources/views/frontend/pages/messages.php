<?php
/**
 * Messages page — /messages.
 * Personal buyer-to-seller / friend chat (Messenger style).
 *
 * @var \App\Services\Frontend\BookowlView $view
 * @var list<array<string, mixed>> $conversations
 * @var array<string, mixed> $currentUser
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
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Đoạn chat</h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                Nhắn tin với bạn bè, cửa hàng sách và câu lạc bộ đọc sách trên BookOwl.
            </p>
        </div>

        <!-- 2-column chat layout -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">

            <!-- Conversation list (left) -->
            <div class="md:col-span-4 lg:col-span-3 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <!-- Search -->
                <div class="p-3 border-b border-slate-100">
                    <div class="relative">
                        <?= $view->icon('Search', 'w-4 h-4 text-slate-400 absolute left-3 top-2.5') ?>
                        <input type="text" id="msg-search" placeholder="Tìm kiếm..." class="w-full bg-slate-100 text-xs pl-9 pr-3 py-2 rounded-full placeholder-slate-400 text-slate-800 focus:outline-hidden focus:bg-white focus:ring-2 focus:ring-blue-500/20 transition-all" />
                    </div>
                </div>

                <!-- Conversation items -->
                <div class="max-h-[600px] overflow-y-auto divide-y divide-slate-100" id="msg-conv-list">
                    <?php if ($conversations === []): ?>
                        <div class="p-6 text-center text-slate-400 text-xs">Không có đoạn chat nào</div>
                    <?php else: ?>
                        <?php foreach ($conversations as $contact):
                            $isSelected = ($contact['id'] ?? '') === $activeConversationId;
                            $isStore = in_array($contact['channel'] ?? '', ['bookpress', 'web', 'facebook', 'instagram', 'tiktok', 'zalo', 'shopee'], true);
                        ?>
                            <a href="/messages/<?= $view->e($contact['id']) ?>" class="msg-conv-item block p-3 cursor-pointer transition-colors <?= $isSelected ? 'bg-blue-50/80 border-l-4 border-blue-600' : 'hover:bg-slate-50' ?>" data-search="<?= $view->e(mb_strtolower(($contact['customer']['name'] ?? '') . ' ' . ($contact['lastMessage'] ?? ''))) ?>">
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
                    <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50/30" id="msg-messages" style="max-height: 450px;">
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
                        <input type="text" id="msg-input" placeholder="Nhắn tin..." class="flex-1 px-3.5 py-2 rounded-full border border-slate-200 bg-slate-50 text-xs text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-blue-500/20" />
                        <button type="button" id="msg-send-btn" class="p-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white transition-colors cursor-pointer flex-shrink-0" title="Gửi">
                            <?= $view->icon('Send', 'w-4 h-4') ?>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="flex-1 flex items-center justify-center p-8 text-slate-400 text-sm">Chọn một đoạn chat để bắt đầu.</div>
                <?php endif; ?>
            </div>
        </div>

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

    const msgSearch = document.getElementById('msg-search');
    const msgConvItems = document.querySelectorAll('.msg-conv-item');
    const msgInput = document.getElementById('msg-input');
    const msgSendBtn = document.getElementById('msg-send-btn');
    const msgMessages = document.getElementById('msg-messages');

    if (msgSearch) {
        msgSearch.addEventListener('input', function() {
            const query = msgSearch.value.toLowerCase();
            msgConvItems.forEach(function(item) {
                const search = item.dataset.search || '';
                item.style.display = (query === '' || search.indexOf(query) !== -1) ? 'block' : 'none';
            });
        });
    }

    function sendMessage() {
        if (!msgInput || !msgMessages) return;
        const text = msgInput.value.trim();
        if (!text) return;
        msgInput.value = '';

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

        msgMessages.appendChild(wrapper);
        scrollMessagesToBottom('msg-messages');

        // Simulated reply
        setTimeout(function() {
            const replyWrapper = document.createElement('div');
            replyWrapper.className = 'flex flex-col items-start space-y-1';

            const replyInner = document.createElement('div');
            replyInner.className = 'flex items-end gap-2 max-w-[75%]';

            const avatar = document.createElement('img');
            const convImg = document.querySelector('.msg-conv-item.bg-blue-50\\/80 img, .msg-conv-item img');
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

            msgMessages.appendChild(replyWrapper);
            scrollMessagesToBottom('msg-messages');
        }, 1500);
    }

    if (msgSendBtn) {
        msgSendBtn.addEventListener('click', sendMessage);
    }
    if (msgInput) {
        msgInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    }

    scrollMessagesToBottom('msg-messages');
})();
</script>