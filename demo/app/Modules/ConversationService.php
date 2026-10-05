<?php

declare(strict_types=1);

namespace Bookowl\Demo\Modules;

use Bookowl\Demo\Db;
use Bookowl\Demo\Render\Money;

/**
 * ConversationService — inbox đa kênh (features-seller.md §4).
 * Tất cả hội thoại 8 kênh nằm chung một bảng, phân biệt bằng cột channel.
 */
final class ConversationService
{
    public const CHANNELS = [
        'bookowl' => 'Bookowl',
        'bookpress' => 'BookPress',
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'zalo' => 'Zalo',
        'shopee' => 'Shopee',
        'web' => 'Web chat',
    ];

    public function __construct(
        private Db $db,
        private StreamNotifier $stream,
    ) {
    }

    public static function channelBadge(string $channel): string
    {
        return [
            'bookowl' => 'Tím',
            'bookpress' => 'Xanh lá',
            'facebook' => 'Xanh dương',
            'instagram' => 'Hồng/tím',
            'tiktok' => 'Đen',
            'zalo' => 'Xanh dương đậm',
            'shopee' => 'Cam',
            'web' => 'Xám',
        ][$channel] ?? 'Xám';
    }

    /** Khoá màu badge theo data-models.md §2 */
    public static function channelTone(string $channel): string
    {
        return [
            'bookowl' => 'violet',
            'bookpress' => 'green',
            'facebook' => 'blue',
            'instagram' => 'pink',
            'tiktok' => 'black',
            'zalo' => 'indigo',
            'shopee' => 'orange',
            'web' => 'gray',
        ][$channel] ?? 'gray';
    }

    /** Mở hội thoại mới hoặc trả về hội thoại đang có */
    public function openForOrder(
        int $sellerId,
        ?int $customerUserId,
        string $customerName,
        string $customerPhone,
        string $customerAddress,
        string $channel,
        ?int $orderId,
        string $firstMessage,
    ): int {
        $existing = $this->db->first(
            'SELECT id FROM bow_conversations
             WHERE seller_id = :s AND customer_phone = :p AND channel = :c
             ORDER BY id DESC LIMIT 1',
            ['s' => $sellerId, 'p' => $customerPhone, 'c' => $channel]
        );

        if ($existing !== null) {
            $conversationId = (int) $existing['id'];

            if ($orderId !== null) {
                $this->db->update('bow_conversations', ['linked_order_id' => $orderId], 'id = :id', ['id' => $conversationId]);
            }
        } else {
            $conversationId = $this->db->insert('bow_conversations', [
                'channel' => $channel,
                'channel_account_id' => $channel . '@bookowl.vn',
                'customer_user_id' => $customerUserId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_address' => $customerAddress,
                'social_handle' => $channel === 'bookowl' ? null : '@' . $customerName,
                'seller_id' => $sellerId,
                'linked_order_id' => $orderId,
                'unread_count' => 1,
                'tags' => json_encode(['Bookowl'], JSON_UNESCAPED_UNICODE),
                'is_online' => 1,
                'last_message_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $this->appendMessage($conversationId, 'customer', $customerUserId, $firstMessage);

        return $conversationId;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function listForSeller(int $sellerId, ?string $channel = null, ?string $query = null, bool $unreadOnly = false): array
    {
        $sql = 'SELECT c.*,
                       (SELECT body FROM bow_messages m WHERE m.conversation_id = c.id
                          AND m.message_type = "text" ORDER BY m.id DESC LIMIT 1) AS last_text
                FROM bow_conversations c
                WHERE c.seller_id = :sid';
        $params = ['sid' => $sellerId];

        if ($channel !== null && $channel !== '') {
            $sql .= ' AND c.channel = :ch';
            $params['ch'] = $channel;
        }

        if ($unreadOnly) {
            $sql .= ' AND c.unread_count > 0';
        }

        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (c.customer_name LIKE :q OR c.customer_phone LIKE :q OR c.social_handle LIKE :q)';
            $params['q'] = '%' . trim($query) . '%';
        }

        $sql .= ' ORDER BY c.last_message_at DESC, c.id DESC';

        return array_map(static fn (array $row): array => self::hydrateConversation($row), $this->db->all($sql, $params));
    }

    /** @return array<string,mixed>|null */
    public function find(int $conversationId): ?array
    {
        $row = $this->db->first(
            'SELECT c.*,
                    (SELECT body FROM bow_messages m WHERE m.conversation_id = c.id
                       AND m.message_type = "text" ORDER BY m.id DESC LIMIT 1) AS last_text
             FROM bow_conversations c WHERE c.id = :id',
            ['id' => $conversationId]
        );

        return $row === null ? null : self::hydrateConversation($row);
    }

    /**
     * Lịch sử tin nhắn. Các tin order_card trả kèm linked_order để island
     * server-render OrderCard dùng chung component với feed.
     *
     * @return list<array<string,mixed>>
     */
    public function messages(int $conversationId, int $afterId = 0, int $limit = 100): array
    {
        $rows = $this->db->all(
            'SELECT * FROM bow_messages
             WHERE conversation_id = :c AND id > :after
             ORDER BY id ASC' . $this->db->limitClause($limit),
            ['c' => $conversationId, 'after' => $afterId]
        );

        $orderService = new OrderService(
            $this->db,
            new InventoryService($this->db),
            $this,
            $this->stream
        );

        return array_map(static function (array $row) use ($orderService): array {
            $order = null;

            if ($row['linked_order_id'] !== null) {
                $order = $orderService->find((int) $row['linked_order_id']);
            }

            return [
                'id' => (int) $row['id'],
                'conversation_id' => (int) $row['conversation_id'],
                'sender_type' => (string) $row['sender_type'],
                'body' => (string) $row['body'],
                'message_type' => (string) $row['message_type'],
                'order_action_type' => $row['order_action_type'] !== null ? (string) $row['order_action_type'] : null,
                'linked_order_id' => $row['linked_order_id'] !== null ? (int) $row['linked_order_id'] : null,
                'draft_payload' => $row['draft_payload'] !== null
                    ? (json_decode((string) $row['draft_payload'], true) ?: [])
                    : null,
                'order' => $order,
                'created_at' => (string) $row['created_at'],
                'time_text' => gmdate('H:i', strtotime((string) $row['created_at'])),
            ];
        }, $rows);
    }

    public function appendMessage(
        int $conversationId,
        string $senderType,
        ?int $senderId,
        string $body,
        string $messageType = 'text',
        ?int $linkedOrderId = null,
        ?array $draftPayload = null,
        ?string $orderActionType = null,
    ): int {
        $now = gmdate('Y-m-d H:i:s');

        $id = $this->db->insert('bow_messages', [
            'conversation_id' => $conversationId,
            'sender_type' => $senderType,
            'sender_id' => $senderId,
            'body' => $body,
            'message_type' => $messageType,
            'linked_order_id' => $linkedOrderId,
            'draft_payload' => $draftPayload !== null ? (json_encode($draftPayload, JSON_UNESCAPED_UNICODE) ?: null) : null,
            'order_action_type' => $orderActionType,
            'is_read' => $senderType === 'seller' ? 1 : 0,
            'created_at' => $now,
        ]);

        // Hai placeholder riêng biệt: native prepared statement của MySQL không cho phép tái sử dụng tên
        $this->db->run(
            'UPDATE bow_conversations
             SET last_message_at = :now, updated_at = :now2,
                 unread_count = CASE WHEN :sender = :seller THEN 0 ELSE unread_count + 1 END
             WHERE id = :id',
            [
                'now' => $now,
                'now2' => $now,
                'sender' => $senderType,
                'seller' => 'seller',
                'id' => $conversationId,
            ]
        );

        return $id;
    }

    /**
     * Tin nhắn đến từ kênh ngoài (webhook) — không có seller reply ngay lập tức,
     * để engine OrderDrafter xử lý ở request sau.
     */
    public function receiveFromChannel(
        string $channel,
        string $externalThreadId,
        string $customerName,
        string $body,
        ?string $phone = null,
        ?string $address = null,
        ?string $socialHandle = null,
    ): int {
        $sellerId = 1;

        $existing = $this->db->first(
            'SELECT id FROM bow_conversations WHERE channel = :c AND external_thread_id = :t LIMIT 1',
            ['c' => $channel, 't' => $externalThreadId]
        );

        if ($existing !== null) {
            $conversationId = (int) $existing['id'];
        } else {
            $conversationId = $this->db->insert('bow_conversations', [
                'channel' => $channel,
                'channel_account_id' => $channel . '@bookowl.vn',
                'external_thread_id' => $externalThreadId,
                'customer_name' => $customerName,
                'customer_phone' => $phone ?? '0' . random_int(800000000, 899999999),
                'customer_address' => $address,
                'social_handle' => $socialHandle,
                'seller_id' => $sellerId,
                'unread_count' => 1,
                'tags' => json_encode([self::CHANNELS[$channel] ?? $channel], JSON_UNESCAPED_UNICODE),
                'is_online' => 1,
                'last_message_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $this->appendMessage($conversationId, 'customer', null, $body);

        $this->stream->publish('seller.' . $sellerId, 'message.received', [
            'conversation_id' => $conversationId,
            'preview' => $body,
            'unread_count' => $this->unreadTotal($sellerId),
        ]);

        return $conversationId;
    }

    public function markRead(int $conversationId): void
    {
        $this->db->run('UPDATE bow_conversations SET unread_count = 0 WHERE id = :id', ['id' => $conversationId]);
        $this->db->run('UPDATE bow_messages SET is_read = 1 WHERE conversation_id = :id', ['id' => $conversationId]);
    }

    public function unreadTotal(int $sellerId): int
    {
        return (int) $this->db->value(
            'SELECT COALESCE(SUM(unread_count), 0) FROM bow_conversations WHERE seller_id = :sid',
            ['sid' => $sellerId]
        );
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function hydrateConversation(array $row): array
    {
        $channel = (string) $row['channel'];

        return [
            'id' => (int) $row['id'],
            'channel' => $channel,
            'channel_label' => self::CHANNELS[$channel] ?? $channel,
            'channel_badge' => self::channelBadge($channel),
            'channel_tone' => self::channelTone($channel),
            'customer_name' => (string) $row['customer_name'],
            'customer_phone' => (string) ($row['customer_phone'] ?? ''),
            'customer_email' => (string) ($row['customer_email'] ?? ''),
            'customer_address' => (string) ($row['customer_address'] ?? ''),
            'social_handle' => $row['social_handle'] !== null ? (string) $row['social_handle'] : null,
            'linked_order_id' => $row['linked_order_id'] !== null ? (int) $row['linked_order_id'] : null,
            'unread_count' => (int) $row['unread_count'],
            'tags' => $row['tags'] !== null ? (json_decode((string) $row['tags'], true) ?: []) : [],
            'is_online' => (bool) $row['is_online'],
            'last_message' => (string) ($row['last_text'] ?? ''),
            'last_message_at' => (string) $row['last_message_at'],
            'time_text' => self::relativeTime((string) $row['last_message_at']),
        ];
    }

    public static function relativeTime(string $datetime): string
    {
        $diff = time() - strtotime($datetime);

        if ($diff < 60) {
            return 'vừa xong';
        }

        if ($diff < 3600) {
            return floor($diff / 60) . ' phút';
        }

        if ($diff < 86400) {
            return floor($diff / 3600) . ' giờ';
        }

        if ($diff < 604800) {
            return floor($diff / 86400) . ' ngày';
        }

        return gmdate('d/m', strtotime($datetime));
    }

    /** Panel thông tin khách: lịch sử đơn của hội thoại đó */
    public function customerOrders(int $conversationId): array
    {
        $rows = $this->db->all(
            'SELECT o.*, p.post_date FROM pw_post_bw_order o
             JOIN pw_posts p ON p.id = o.post_id AND p.post_type = "bw_order"
             WHERE o.conversation_id = :c ORDER BY o.id DESC',
            ['c' => $conversationId]
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['post_id'],
            'code' => (string) $r['order_code'],
            'status' => (string) $r['status'],
            'status_label' => OrderService::statusLabel((string) $r['status']),
            'total_text' => Money::format((int) $r['total_amount']),
            'date' => gmdate('d/m/Y', strtotime((string) $r['post_date'])),
        ], $rows);
    }
}
