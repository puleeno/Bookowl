<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Cycle\Database\DatabaseInterface;

class MessagesController
{
    public function __construct(
        private readonly BookowlView $view,
        private readonly FeedDataProvider $data,
        private readonly ?DatabaseInterface $db = null,
    ) {}

    public function index(Request $request): Response
    {
        $home = $this->data->home();
        $user = $this->getAuthUser();
        $userRole = $user['role'] ?? 'reader';

        $isAdvancedLayout = $this->isAdvancedLayoutRole($userRole);

        $conversations = $this->getConversations($user, $isAdvancedLayout);

        $content = $this->view->render('pages/messages', [
            'home' => $home,
            'conversations' => $conversations,
            'currentUser' => $user,
            'isAdvancedLayout' => $isAdvancedLayout,
            'userRole' => $userRole,
        ]);

        $html = $this->view->render('layout', [
            'title' => $isAdvancedLayout ? 'Tin nhắn & Đơn đa kênh SNS - BookOwl' : 'Đoạn chat - BookOwl',
            'description' => $isAdvancedLayout
                ? 'Quản lý tin nhắn và đơn hàng từ 6 kênh SNS: Facebook, Instagram, TikTok Shop, Zalo OA, Shopee, BookPress'
                : 'Nhắn tin với bạn bè, cửa hàng sách và câu lạc bộ đọc sách trên BookOwl.',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }

    public function show(Request $request, string $conversationId): Response
    {
        $home = $this->data->home();
        $user = $this->getAuthUser();
        $userRole = $user['role'] ?? 'reader';
        $isAdvancedLayout = $this->isAdvancedLayoutRole($userRole);

        $conversation = $this->getConversation($conversationId, $user, $isAdvancedLayout);

        if (!$conversation) {
            return Response::html('', 302, ['Location' => '/messages']);
        }

        $content = $this->view->render('pages/messages', [
            'home' => $home,
            'conversations' => [$conversation],
            'currentUser' => $user,
            'isAdvancedLayout' => $isAdvancedLayout,
            'userRole' => $userRole,
            'activeConversationId' => $conversationId,
        ]);

        $html = $this->view->render('layout', [
            'title' => $isAdvancedLayout ? 'Chi tiết tin nhắn - BookOwl' : 'Tin nhắn - BookOwl',
            'description' => 'Xem chi tiết cuộc trò chuyện',
            'content' => $content,
            'notificationCount' => $home['notificationCount'] ?? 0,
            'cartCount' => $home['cartCount'] ?? 0,
            'currentUser' => $home['currentUser'] ?? ['id' => '', 'name' => '', 'avatar' => ''],
        ]);

        return Response::html($html);
    }

    private function getAuthUser(): array
    {
        $auth = app(AuthContextInterface::class);
        $token = $auth->getToken();

        if ($token !== null) {
            $payload = $token->getPayload();
            if (is_array($payload)) {
                return [
                    'id' => (string) ($payload['user_id'] ?? ''),
                    'name' => (string) ($payload['name'] ?? ''),
                    'email' => (string) ($payload['email'] ?? ''),
                    'role' => (string) ($payload['role'] ?? 'reader'),
                    'avatar' => '',
                ];
            }
        }

        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
        if ($this->db !== null && $this->db->hasTable($prefix . 'users')) {
            try {
                $row = $this->db->select('id', 'display_name', 'username', 'avatar_attachment', 'role')
                    ->from($prefix . 'users')
                    ->where('status', 'active')
                    ->orderBy('created_at', 'DESC')
                    ->limit(1)
                    ->fetch();

                if ($row) {
                    $name = (string) ($row['display_name'] ?? $row['username'] ?? '');
                    $avatar = (string) ($row['avatar_attachment'] ?? '');
                    if ($avatar !== '' && is_numeric($avatar)) {
                        $avatar = '/api/media/' . $avatar;
                    } elseif ($avatar === '') {
                        $avatar = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=120';
                    }

                    return [
                        'id' => (string) ($row['id'] ?? ''),
                        'name' => $name,
                        'email' => '',
                        'role' => (string) ($row['role'] ?? 'reader'),
                        'avatar' => $avatar,
                    ];
                }
            } catch (\Throwable) {
            }
        }

        return ['id' => '', 'name' => '', 'email' => '', 'role' => 'reader', 'avatar' => ''];
    }

    private function isAdvancedLayoutRole(string $role): bool
    {
        $advancedRoles = [
            'administrator',
            'admin',
            'seller',
            'shop_owner',
            'bookpress_owner',
            'bookpress_admin',
            'root',
            'sys_admin',
            'system_admin',
        ];

        return in_array(strtolower($role), array_map('strtolower', $advancedRoles), true);
    }

    private function getConversations(array $user, bool $isAdvancedLayout): array
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';

        if ($this->db === null || !$this->db->hasTable($prefix . 'conversations')) {
            return $this->getDemoConversations($user, $isAdvancedLayout);
        }

        try {
            $userId = $user['id'] ?? '';

            if ($isAdvancedLayout) {
                $query = $this->db->select(
                    'id',
                    'business_id',
                    'external_id',
                    'channel',
                    'page_id',
                    'customer_name',
                    'customer_id',
                    'last_message_at',
                    'payload',
                    'created_at',
                    'updated_at'
                )
                    ->from($prefix . 'conversations')
                    ->orderBy('last_message_at', 'DESC')
                    ->orderBy('updated_at', 'DESC')
                    ->limit(50);
            } else {
                $query = $this->db->select(
                    'id',
                    'business_id',
                    'external_id',
                    'channel',
                    'page_id',
                    'customer_name',
                    'customer_id',
                    'last_message_at',
                    'payload',
                    'created_at',
                    'updated_at'
                )
                    ->from($prefix . 'conversations')
                    ->where('customer_id', $userId)
                    ->orderBy('last_message_at', 'DESC')
                    ->orderBy('updated_at', 'DESC')
                    ->limit(50);
            }

            $rows = $query->fetchAll();

            if ($rows === []) {
                return $this->getDemoConversations($user, $isAdvancedLayout);
            }

            $conversations = [];
            foreach ($rows as $row) {
                $payload = is_string($row['payload'] ?? null) ? json_decode((string) $row['payload'], true) : ($row['payload'] ?? []);
                if (!is_array($payload)) {
                    $payload = [];
                }

                $customerAvatar = $payload['customer_avatar'] ?? '';
                if ($customerAvatar === '') {
                    $customerAvatar = 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150';
                }

                $lastMessage = $payload['last_message'] ?? 'Chưa có tin nhắn';
                $lastMessageTime = $this->formatTimeAgo((int) ($row['last_message_at'] ?? 0));

                $conversations[] = [
                    'id' => (string) ($row['id'] ?? ''),
                    'external_id' => (string) ($row['external_id'] ?? ''),
                    'channel' => (string) ($row['channel'] ?? 'web'),
                    'customer' => [
                        'name' => (string) ($row['customer_name'] ?? 'Khách hàng'),
                        'avatar' => $customerAvatar,
                        'phone' => $payload['customer_phone'] ?? '',
                        'email' => $payload['customer_email'] ?? '',
                        'address' => $payload['customer_address'] ?? '',
                        'socialHandle' => $payload['customer_social_handle'] ?? '',
                    ],
                    'lastMessage' => $lastMessage,
                    'lastMessageTime' => $lastMessageTime,
                    'unreadCount' => (int) ($payload['unread_count'] ?? 0),
                    'order' => [
                        'id' => $payload['order_id'] ?? '',
                        'bookTitle' => $payload['order_book_title'] ?? '',
                        'bookImage' => $payload['order_book_image'] ?? '',
                        'price' => (int) ($payload['order_price'] ?? 0),
                        'quantity' => (int) ($payload['order_quantity'] ?? 1),
                        'shippingFee' => (int) ($payload['order_shipping'] ?? 0),
                        'status' => $payload['order_status'] ?? 'Chờ xử lý',
                        'shippingCode' => $payload['order_shipping_code'] ?? '',
                        'paymentMethod' => $payload['order_payment'] ?? 'COD',
                    ],
                    'tags' => $payload['tags'] ?? [],
                ];
            }

            return $conversations;
        } catch (\Throwable) {
            return $this->getDemoConversations($user, $isAdvancedLayout);
        }
    }

    private function getConversation(string $conversationId, array $user, bool $isAdvancedLayout): ?array
    {
        $conversations = $this->getConversations($user, $isAdvancedLayout);

        foreach ($conversations as $conv) {
            if ($conv['id'] === $conversationId || $conv['external_id'] === $conversationId) {
                $conv['messages'] = $this->getMessages($conv['external_id'] ?? $conv['id']);
                return $conv;
            }
        }

        return null;
    }

    private function getMessages(string $conversationExternalId): array
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';

        if ($this->db === null || !$this->db->hasTable($prefix . 'messages')) {
            return $this->getDemoMessages($conversationExternalId);
        }

        try {
            $rows = $this->db->select(
                'id',
                'business_id',
                'conversation_external_id',
                'external_id',
                'direction',
                'message_type',
                'content',
                'sent_at',
                'payload'
            )
                ->from($prefix . 'messages')
                ->where('conversation_external_id', $conversationExternalId)
                ->orderBy('sent_at', 'ASC')
                ->limit(100)
                ->fetchAll();

            if ($rows === []) {
                return $this->getDemoMessages($conversationExternalId);
            }

            $messages = [];
            foreach ($rows as $row) {
                $payload = is_string($row['payload'] ?? null) ? json_decode((string) $row['payload'], true) : ($row['payload'] ?? []);
                if (!is_array($payload)) {
                    $payload = [];
                }

                $messages[] = [
                    'id' => (string) ($row['id'] ?? ''),
                    'external_id' => (string) ($row['external_id'] ?? ''),
                    'sender' => (string) ($row['direction'] === 'outbound' ? 'seller' : 'customer'),
                    'text' => (string) ($row['content'] ?? ''),
                    'timestamp' => $this->formatTime((int) ($row['sent_at'] ?? 0)),
                    'message_type' => (string) ($row['message_type'] ?? 'text'),
                    'isOrderCard' => (bool) ($payload['is_order_card'] ?? false),
                    'linkedOrderId' => $payload['linked_order_id'] ?? '',
                    'orderActionType' => $payload['order_action_type'] ?? '',
                    'reactions' => $payload['reactions'] ?? [],
                ];
            }

            return $messages;
        } catch (\Throwable) {
            return $this->getDemoMessages($conversationExternalId);
        }
    }

    private function getDemoConversations(array $user, bool $isAdvancedLayout): array
    {
        $userId = $user['id'] ?? '';
        $userName = $user['name'] ?? 'Minh Anh';

        if ($isAdvancedLayout) {
            return [
                [
                    'id' => 'conv-1',
                    'external_id' => 'ext-conv-1',
                    'channel' => 'facebook',
                    'customer' => [
                        'name' => 'Nguyễn Văn An',
                        'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
                        'phone' => '0901234567',
                        'email' => 'an.nguyen@email.com',
                        'address' => '123 Đường ABC, Quận 1, TP.HCM',
                        'socialHandle' => '@nguyenvanan',
                    ],
                    'lastMessage' => 'Dạ shop còn cuốn "Atomic Habits" bản mới không ạ?',
                    'lastMessageTime' => '10:45',
                    'unreadCount' => 2,
                    'order' => [
                        'id' => '#DH-2026-001',
                        'bookTitle' => 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
                        'bookImage' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                        'price' => 189000,
                        'quantity' => 1,
                        'shippingFee' => 30000,
                        'status' => 'Chờ xử lý',
                        'shippingCode' => '',
                        'paymentMethod' => 'COD',
                    ],
                    'tags' => ['VIP', 'Khách quen'],
                ],
                [
                    'id' => 'conv-2',
                    'external_id' => 'ext-conv-2',
                    'channel' => 'zalo',
                    'customer' => [
                        'name' => 'Trần Thị Bình',
                        'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150',
                        'phone' => '0912345678',
                        'email' => 'binh.tran@email.com',
                        'address' => '456 Đường XYZ, Quận 3, TP.HCM',
                        'socialHandle' => 'binh.tran.zalo',
                    ],
                    'lastMessage' => 'Cho em hỏi sách "Nhà Giả Kim" còn hàng không shop?',
                    'lastMessageTime' => '09:20',
                    'unreadCount' => 0,
                    'order' => [
                        'id' => '#DH-2026-002',
                        'bookTitle' => 'Nhà Giả Kim',
                        'bookImage' => 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&q=80&w=400',
                        'price' => 135000,
                        'quantity' => 2,
                        'shippingFee' => 0,
                        'status' => 'Đang giao',
                        'shippingCode' => 'GHN123456789',
                        'paymentMethod' => 'Chuyển khoản',
                    ],
                    'tags' => ['Mới'],
                ],
                [
                    'id' => 'conv-3',
                    'external_id' => 'ext-conv-3',
                    'channel' => 'bookpress',
                    'customer' => [
                        'name' => 'Lê Hoàng Cường',
                        'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=150',
                        'phone' => '0923456789',
                        'email' => 'cuong.le@email.com',
                        'address' => '789 Đường DEF, Quận 7, TP.HCM',
                        'socialHandle' => '',
                    ],
                    'lastMessage' => 'Đã chuyển khoản 319.000đ cho đơn #DH-2026-003 ạ',
                    'lastMessageTime' => 'Hôm qua',
                    'unreadCount' => 1,
                    'order' => [
                        'id' => '#DH-2026-003',
                        'bookTitle' => 'Đắc Nhân Tâm',
                        'bookImage' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                        'price' => 169000,
                        'quantity' => 1,
                        'shippingFee' => 30000,
                        'status' => 'Chờ xử lý',
                        'shippingCode' => '',
                        'paymentMethod' => 'Chuyển khoản',
                    ],
                    'tags' => ['BookPress', 'Chờ thanh toán'],
                ],
            ];
        } else {
            return [
                [
                    'id' => 'conv-user-1',
                    'external_id' => 'ext-user-conv-1',
                    'channel' => 'web',
                    'customer' => [
                        'name' => 'Nhà Sách Phương Nam',
                        'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&q=80&w=150',
                        'phone' => '02838245678',
                        'email' => 'support@phuongnambook.com',
                        'address' => '263 Đường 3/2, Phường 12, Quận 10, TP.HCM',
                        'socialHandle' => '@phuongnambook',
                    ],
                    'lastMessage' => 'Dạ shop còn bookmark kim loại khắc laser tặng kèm bạn nhé! ✨',
                    'lastMessageTime' => '10:45',
                    'unreadCount' => 1,
                    'order' => [
                        'id' => '#ORD-123',
                        'bookTitle' => 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
                        'bookImage' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                        'price' => 189000,
                        'quantity' => 1,
                        'shippingFee' => 30000,
                        'status' => 'Đang giao',
                        'shippingCode' => 'GHN123456789',
                        'paymentMethod' => 'COD',
                    ],
                    'tags' => ['Gian hàng chính hãng'],
                ],
                [
                    'id' => 'conv-user-2',
                    'external_id' => 'ext-user-conv-2',
                    'channel' => 'web',
                    'customer' => [
                        'name' => 'Thu Hà',
                        'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&q=80&w=150',
                        'phone' => '0909123456',
                        'email' => 'thuha@email.com',
                        'address' => '',
                        'socialHandle' => '@thuha.reads',
                    ],
                    'lastMessage' => 'Cuối tuần này rảnh đi cafe sách ở BookOwl Cafe thảo luận thêm nhé ☕📚',
                    'lastMessageTime' => '09:20',
                    'unreadCount' => 0,
                    'order' => [
                        'id' => '',
                        'bookTitle' => '',
                        'bookImage' => '',
                        'price' => 0,
                        'quantity' => 0,
                        'shippingFee' => 0,
                        'status' => '',
                        'shippingCode' => '',
                        'paymentMethod' => '',
                    ],
                    'tags' => ['Bạn bè', 'Top Reviewer'],
                ],
                [
                    'id' => 'conv-user-3',
                    'external_id' => 'ext-user-conv-3',
                    'channel' => 'web',
                    'customer' => [
                        'name' => 'CLB Sách Nhã Nam',
                        'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=150',
                        'phone' => '',
                        'email' => 'clb@nhanam.vn',
                        'address' => 'Đường Sách TP.HCM',
                        'socialHandle' => '@clbnhanam',
                    ],
                    'lastMessage' => 'Thông báo: Buổi Offline thảo luận "Hiểu Về Trái Tim" thứ 7 tuần này!',
                    'lastMessageTime' => 'Hôm qua',
                    'unreadCount' => 0,
                    'order' => [
                        'id' => '',
                        'bookTitle' => '',
                        'bookImage' => '',
                        'price' => 0,
                        'quantity' => 0,
                        'shippingFee' => 0,
                        'status' => '',
                        'shippingCode' => '',
                        'paymentMethod' => '',
                    ],
                    'tags' => ['Câu lạc bộ sách'],
                ],
            ];
        }
    }

    private function getDemoMessages(string $conversationExternalId): array
    {
        if (str_starts_with($conversationExternalId, 'ext-conv-1') || str_starts_with($conversationExternalId, 'ext-user-conv-1')) {
            return [
                [
                    'id' => 'msg-1',
                    'external_id' => 'ext-msg-1',
                    'sender' => 'customer',
                    'text' => 'Chào shop! Cho mình hỏi cuốn "Atomic Habits" này bên mình còn sẵn hàng và có tặng kèm bookmark kim loại không ạ?',
                    'timestamp' => '10:30',
                    'message_type' => 'text',
                    'attachedBook' => [
                        'id' => 'bk-atomic-habits',
                        'title' => 'Atomic Habits - Thay Đổi Tí Hon Hiệu Quả Bất Ngờ',
                        'author' => 'James Clear',
                        'coverImage' => 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400',
                        'price' => 189000,
                    ],
                ],
                [
                    'id' => 'msg-2',
                    'external_id' => 'ext-msg-2',
                    'sender' => 'seller',
                    'text' => 'Dạ chào bạn! Shop còn sẵn hàng bản mới 100% nguyên màng co bạn nhé! Đơn đặt trực tiếp qua BookOwl hôm nay đều được tặng kèm bookmark kim loại mạ vàng khắc laser ạ ✨',
                    'timestamp' => '10:31',
                    'message_type' => 'text',
                ],
                [
                    'id' => 'msg-3',
                    'external_id' => 'ext-msg-3',
                    'sender' => 'customer',
                    'text' => 'Dạ được, cho mình đặt 1 cuốn nhé. Địa chỉ: 123 Đường ABC, Quận 1, TP.HCM. SĐT: 0901234567',
                    'timestamp' => '10:35',
                    'message_type' => 'text',
                ],
                [
                    'id' => 'msg-4',
                    'external_id' => 'ext-msg-4',
                    'sender' => 'seller',
                    'text' => 'Dạ shop đã ghi nhận đơn hàng #DH-2026-001 cho bạn. Tổng tiền: 219.000đ (189.000 sách + 30.000 ship COD). Shop sẽ xác nhận và bàn giao bưu tá trong hôm nay ạ.',
                    'timestamp' => '10:40',
                    'message_type' => 'text',
                    'isOrderCard' => true,
                    'linkedOrderId' => '#DH-2026-001',
                    'orderActionType' => 'draft_created',
                ],
                [
                    'id' => 'msg-5',
                    'external_id' => 'ext-msg-5',
                    'sender' => 'system',
                    'text' => '⚡ BookHub AI đã soạn draft đơn hàng #DH-2026-001 từ cuộc trò chuyện',
                    'timestamp' => '10:41',
                    'message_type' => 'system',
                ],
            ];
        }

        if (str_starts_with($conversationExternalId, 'ext-user-conv-2')) {
            return [
                [
                    'id' => 'msg-u2-1',
                    'external_id' => 'ext-msg-u2-1',
                    'sender' => 'other',
                    'text' => 'Minh Anh ơi, cậu đọc xong cuốn Atomic Habits của James Clear chưa? Thấy bài review trên Feed sáng nay của cậu hay quá!',
                    'timestamp' => '09:10',
                    'message_type' => 'text',
                ],
                [
                    'id' => 'msg-u2-2',
                    'external_id' => 'ext-msg-u2-2',
                    'sender' => 'me',
                    'text' => 'Mình vừa đọc xong hôm kia á Hà! Thích nhất quy tắc 2 phút với cách thiết kế môi trường để duy trì thói quen đọc sách mỗi ngày.',
                    'timestamp' => '09:15',
                    'message_type' => 'text',
                ],
                [
                    'id' => 'msg-u2-3',
                    'external_id' => 'ext-msg-u2-3',
                    'sender' => 'other',
                    'text' => 'Chuẩn luôn á! Cuối tuần này rảnh đi cafe sách ở BookOwl Cafe thảo luận thêm nhé ☕📚',
                    'timestamp' => '09:20',
                    'message_type' => 'text',
                    'reactions' => ['❤️' => 1],
                ],
            ];
        }

        return [
            [
                'id' => 'msg-default-1',
                'external_id' => 'ext-msg-default-1',
                'sender' => 'other',
                'text' => 'Chào bạn! Bạn cần hỗ trợ gì không ạ?',
                'timestamp' => '10:00',
                'message_type' => 'text',
            ],
        ];
    }

    private function formatTimeAgo(int $timestamp): string
    {
        if ($timestamp === 0) {
            return 'Vừa xong';
        }

        $diff = time() - $timestamp;

        if ($diff < 60) {
            return 'Vừa xong';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . 'p trước';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . 'h trước';
        }
        if ($diff < 604800) {
            return floor($diff / 86400) . 'ngày trước';
        }

        return date('d/m', $timestamp);
    }

    private function formatTime(int $timestamp): string
    {
        if ($timestamp === 0) {
            return date('H:i');
        }
        return date('H:i', $timestamp);
    }
}