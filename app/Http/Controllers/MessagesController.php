<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookowlView;
use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Cycle\Database\DatabaseInterface;

/**
 * Personal messages page — /messages.
 *
 * Simple buyer-to-seller / friend chat (Messenger style).
 * Multi-channel order chat lives at /bookpress/{siteId}/dashboard/messages.
 */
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

        $conversations = $this->getConversations($user);

        $content = $this->view->render('pages/messages', [
            'home' => $home,
            'conversations' => $conversations,
            'currentUser' => $user,
            'activeConversationId' => $conversations[0]['id'] ?? '',
        ]);

        $html = $this->view->render('layout', [
            'title' => 'Đoạn chat - BookOwl',
            'description' => 'Nhắn tin với bạn bè, cửa hàng sách và câu lạc bộ đọc sách trên BookOwl.',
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

        $conversations = $this->getConversations($user);

        $activeConversation = null;
        foreach ($conversations as $conv) {
            if (($conv['id'] ?? '') === $conversationId) {
                $activeConversation = $conv;
                break;
            }
        }

        if (!$activeConversation) {
            return Response::html('', 302, ['Location' => '/messages']);
        }

        $content = $this->view->render('pages/messages', [
            'home' => $home,
            'conversations' => [$activeConversation],
            'currentUser' => $user,
            'activeConversationId' => $conversationId,
        ]);

        $html = $this->view->render('layout', [
            'title' => 'Tin nhắn - BookOwl',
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

    private function getConversations(array $user): array
    {
        $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';

        if ($this->db === null || !$this->db->hasTable($prefix . 'conversations')) {
            return $this->getDemoConversations($user);
        }

        try {
            $userId = $user['id'] ?? '';

            $query = $this->db->select(
                'id',
                'external_id',
                'channel',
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

            $rows = $query->fetchAll();

            if ($rows === []) {
                return $this->getDemoConversations($user);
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
                        'name' => (string) ($row['customer_name'] ?? 'Bạn đọc'),
                        'avatar' => $customerAvatar,
                        'phone' => $payload['customer_phone'] ?? '',
                        'email' => $payload['customer_email'] ?? '',
                        'address' => $payload['customer_address'] ?? '',
                        'socialHandle' => $payload['customer_social_handle'] ?? '',
                    ],
                    'lastMessage' => $lastMessage,
                    'lastMessageTime' => $lastMessageTime,
                    'unreadCount' => (int) ($payload['unread_count'] ?? 0),
                    'messages' => $this->getMessages($row['external_id'] ?? $row['id']),
                ];
            }

            return $conversations;
        } catch (\Throwable) {
            return $this->getDemoConversations($user);
        }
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
                    'attachedBook' => $payload['attached_book'] ?? null,
                    'reactions' => $payload['reactions'] ?? [],
                ];
            }

            return $messages;
        } catch (\Throwable) {
            return $this->getDemoMessages($conversationExternalId);
        }
    }

    private function getDemoConversations(array $user): array
    {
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
                'messages' => [
                    [
                        'id' => 'msg-pn-1',
                        'external_id' => 'ext-msg-pn-1',
                        'sender' => 'customer',
                        'text' => 'Dạ chào bạn Minh Anh! Nhà Sách Phương Nam xin chào bạn ạ 👋',
                        'timestamp' => '10:30',
                        'message_type' => 'text',
                    ],
                    [
                        'id' => 'msg-pn-2',
                        'external_id' => 'ext-msg-pn-2',
                        'sender' => 'customer',
                        'text' => 'Bạn đang quan tâm đến cuốn sách nào hoặc cần shop tư vấn thêm không ạ?',
                        'timestamp' => '10:31',
                        'message_type' => 'text',
                    ],
                    [
                        'id' => 'msg-pn-3',
                        'external_id' => 'ext-msg-pn-3',
                        'sender' => 'me',
                        'text' => 'Chào shop! Cho mình hỏi cuốn "Atomic Habits" này bên mình còn sẵn hàng và có tặng kèm bookmark kim loại không ạ?',
                        'timestamp' => '10:40',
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
                        'id' => 'msg-pn-4',
                        'external_id' => 'ext-msg-pn-4',
                        'sender' => 'seller',
                        'text' => 'Dạ shop còn sẵn hàng bản mới 100% nguyên màng co bạn nhé! Đơn đặt trực tiếp qua BookOwl hôm nay đều được tặng kèm bookmark kim loại mạ vàng khắc laser ạ ✨',
                        'timestamp' => '10:45',
                        'message_type' => 'text',
                    ],
                ],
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
                'messages' => [
                    [
                        'id' => 'msg-th-1',
                        'external_id' => 'ext-msg-th-1',
                        'sender' => 'other',
                        'text' => 'Minh Anh ơi, cậu đọc xong cuốn Atomic Habits của James Clear chưa? Thấy bài review trên Feed sáng nay của cậu hay quá!',
                        'timestamp' => '09:10',
                        'message_type' => 'text',
                    ],
                    [
                        'id' => 'msg-th-2',
                        'external_id' => 'ext-msg-th-2',
                        'sender' => 'me',
                        'text' => 'Mình vừa đọc xong hôm kia á Hà! Thích nhất quy tắc 2 phút với cách thiết kế môi trường để duy trì thói quen đọc sách mỗi ngày.',
                        'timestamp' => '09:15',
                        'message_type' => 'text',
                    ],
                    [
                        'id' => 'msg-th-3',
                        'external_id' => 'ext-msg-th-3',
                        'sender' => 'other',
                        'text' => 'Chuẩn luôn á! Cuối tuần này rảnh đi cafe sách ở BookOwl Cafe thảo luận thêm nhé ☕📚',
                        'timestamp' => '09:20',
                        'message_type' => 'text',
                        'reactions' => ['❤️' => 1],
                    ],
                ],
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
                'messages' => [
                    [
                        'id' => 'msg-nn-1',
                        'external_id' => 'ext-msg-nn-1',
                        'sender' => 'other',
                        'text' => 'CLB Sách Nhã Nam thân chào độc giả Minh Anh! Thứ 7 tuần này lúc 15:00 tại Đường Sách TP.HCM sẽ có buổi Offline bàn luận cuốn "Hiểu Về Trái Tim", thân mời bạn tham gia cùng các thành viên nha!',
                        'timestamp' => 'Hôm qua',
                        'message_type' => 'text',
                    ],
                ],
            ],
        ];
    }

    private function getDemoMessages(string $conversationExternalId): array
    {
        return [
            [
                'id' => 'msg-demo-1',
                'external_id' => 'ext-msg-demo-1',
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