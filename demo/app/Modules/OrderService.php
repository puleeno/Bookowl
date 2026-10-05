<?php

declare(strict_types=1);

namespace Bookowl\Demo\Modules;

use Bookowl\Demo\Db;
use Bookowl\Demo\Render\Money;

/**
 * OrderService — tạo đơn từ checkout, đổi trạng thái, giữ đơn, gộp đơn.
 * Toàn bộ luồng ghi trong một transaction: order + items + kho + conversation
 * + notification + stream event (specs/overview.md §5.1).
 */
final class OrderService
{
    public function __construct(
        private Db $db,
        private InventoryService $inventory,
        private ConversationService $conversations,
        private StreamNotifier $stream,
    ) {
    }

    /** @return array{ok:bool,status:int,error?:string,field?:string,order?:array<string,mixed>} */
    public function createFromCheckout(int $buyerId, array $payload): array
    {
        $items = $payload['items'] ?? [];

        if (!is_array($items) || $items === []) {
            return ['ok' => false, 'status' => 422, 'field' => 'items', 'error' => 'Đơn hàng chưa có sản phẩm.'];
        }

        $name = trim((string) ($payload['recipient_name'] ?? ''));
        $phone = self::normalizePhone((string) ($payload['recipient_phone'] ?? ''));
        $address = trim((string) ($payload['recipient_address'] ?? ''));
        $payment = (string) ($payload['payment_method'] ?? 'cod');

        // §5.2 kiểm tra phía server — không tin validate của client
        if ($name === '' || mb_strlen($name) < 2) {
            return ['ok' => false, 'status' => 422, 'field' => 'recipient_name', 'error' => 'Vui lòng nhập tên người nhận.'];
        }

        if (preg_match('/^(0|\+84)\d{9}$/', $phone) !== 1) {
            return [
                'ok' => false,
                'status' => 422,
                'field' => 'recipient_phone',
                'error' => 'Số điện thoại phải gồm 10 chữ số, bắt đầu bằng 0.',
            ];
        }

        if (mb_strlen($address) < 10) {
            return [
                'ok' => false,
                'status' => 422,
                'field' => 'recipient_address',
                'error' => 'Địa chỉ giao hàng quá ngắn (tối thiểu 10 ký tự).',
            ];
        }

        if (!in_array($payment, ['cod', 'momo', 'vnpay', 'atm_card'], true)) {
            $payment = 'cod';
        }

        // Gom dòng sản phẩm, kiểm tra số lượng 1–99
        $lines = [];

        foreach ($items as $item) {
            $bookId = (int) ($item['book_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 1);

            if ($bookId <= 0) {
                return ['ok' => false, 'status' => 422, 'field' => 'items', 'error' => 'Sản phẩm không hợp lệ.'];
            }

            if ($quantity < 1 || $quantity > 99) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'field' => 'items',
                    'error' => 'Số lượng mỗi đầu sách phải từ 1 đến 99.',
                ];
            }

            $lines[$bookId] = ['book_id' => $bookId, 'quantity' => $quantity];
        }

        try {
            $this->db->beginImmediate();

            $subtotal = 0;
            $sellerId = null;
            $resolved = [];

            foreach ($lines as $bookId => $line) {
                $inventory = $this->inventory->itemByBook($bookId);

                if ($inventory === null) {
                    $this->db->rollback();

                    return ['ok' => false, 'status' => 422, 'field' => 'items', 'error' => 'Sản phẩm không còn bán.'];
                }

                $reserve = $this->inventory->reserve((int) $inventory['id'], $line['quantity']);

                if (!$reserve['ok']) {
                    $this->db->rollback();

                    return ['ok' => false, 'status' => 409, 'field' => 'items', 'error' => $reserve['error']];
                }

                $book = $this->db->first(
                    'SELECT p.post_title, p.id FROM pw_posts p WHERE p.id = :id AND p.post_type = "book"',
                    ['id' => $bookId]
                );

                $price = (int) $inventory['unit_price'];
                $subtotal += $price * $line['quantity'];
                $sellerId = (int) $inventory['seller_id'];

                $resolved[] = [
                    'inventory_id' => (int) $inventory['id'],
                    'book_id' => $bookId,
                    'title' => (string) ($book['post_title'] ?? 'Sách'),
                    'unit_price' => $price,
                    'quantity' => $line['quantity'],
                ];
            }

            $shipping = Money::shippingFee($subtotal);
            $total = $subtotal + $shipping;

            $orderId = $this->db->insert('pw_posts', [
                'post_type' => 'bw_order',
                'post_status' => 'publish',
                'post_title' => 'Đơn hàng ' . $this->nextCode(),
                'post_name' => 'don-hang-' . (int) ($this->db->value('SELECT COUNT(*) FROM pw_posts') + 1),
                'post_author' => $buyerId,
                'post_date' => gmdate('Y-m-d H:i:s'),
            ]);

            $code = $this->nextCode();
            $this->db->insert('pw_post_bw_order', [
                'post_id' => $orderId,
                'seller_id' => $sellerId,
                'order_code' => $code,
                'buyer_user_id' => $buyerId,
                'status' => 'pending',
                'channel' => 'bookowl',
                'recipient_name' => $name,
                'recipient_phone' => $phone,
                'recipient_address' => $address,
                'payment_method' => $payment,
                'subtotal' => $subtotal,
                'shipping_fee' => $shipping,
                'total_amount' => $total,
                'notes' => trim((string) ($payload['notes'] ?? '')),
            ]);

            foreach ($resolved as $line) {
                $this->db->insert('bow_order_items', [
                    'order_id' => $orderId,
                    'book_id' => $line['book_id'],
                    'title_snapshot' => $line['title'],   // snapshot cố ý — đơn cũ không đổi mô tả
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['unit_price'] * $line['quantity'],
                ]);
            }

            // Mở hội thoại bookowl với shop + tin nhắn đầu tiên
            $conversationId = $this->conversations->openForOrder(
                $sellerId ?? 1,
                $buyerId,
                $name,
                $phone,
                $address,
                'bookowl',
                $orderId,
                sprintf('Chào shop, mình vừa đặt đơn %s trên Bookowl ạ.', $code)
            );

            $this->db->update('pw_post_bw_order', [
                'conversation_id' => $conversationId,
            ], 'post_id = :id', ['id' => $orderId]);

            $this->addEvent($orderId, 'buyer', $buyerId, 'order_created', [
                'channel' => 'bookowl',
                'total' => $total,
            ]);

            // OrderCard nhúng trong chat
            $this->db->insert('bow_messages', [
                'conversation_id' => $conversationId,
                'sender_type' => 'system',
                'body' => 'Đơn hàng mới từ Bookowl',
                'message_type' => 'order_card',
                'linked_order_id' => $orderId,
                'order_action_type' => 'draft_created',
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);

            $this->db->insert('bow_notifications', [
                'user_id' => $buyerId,
                'type' => 'order',
                'title' => 'Đặt hàng thành công',
                'body' => sprintf('Đơn %s đã được gửi tới người bán.', $code),
                'object_type' => 'order',
                'object_id' => $orderId,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();

            return ['ok' => false, 'status' => 500, 'error' => 'Không tạo được đơn hàng: ' . $e->getMessage()];
        }

        $order = $this->find($orderId);

        $this->stream->publish('user.' . $buyerId, 'order.updated', [
            'order_id' => $orderId,
            'status' => 'pending',
            'code' => $order['code'] ?? '',
        ]);

        if ($sellerId !== null) {
            $this->stream->publish('seller.' . $sellerId, 'message.received', [
                'conversation_id' => $conversationId,
                'preview' => 'Đơn hàng mới từ Bookowl',
                'unread_count' => $this->conversations->unreadTotal($sellerId),
            ]);
        }

        return ['ok' => true, 'status' => 201, 'order' => $order];
    }

    /** @return array<string,mixed>|null */
    public function find(int $orderId): ?array
    {
        $row = $this->db->first(
            'SELECT o.*, p.post_date, u.display_name AS buyer_name
             FROM pw_post_bw_order o
             JOIN pw_posts p ON p.id = o.post_id AND p.post_type = "bw_order"
             LEFT JOIN bow_users u ON u.id = o.buyer_user_id
             WHERE o.post_id = :id',
            ['id' => $orderId]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    /** @return array<string,mixed>|null */
    public function findByConversation(int $conversationId): ?array
    {
        $id = $this->db->value(
            'SELECT post_id FROM pw_post_bw_order WHERE conversation_id = :c ORDER BY post_id DESC LIMIT 1',
            ['c' => $conversationId]
        );

        return $id === null ? null : $this->find((int) $id);
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function listForSeller(
        int $sellerId,
        ?string $status = null,
        ?string $channel = null,
        ?string $query = null,
        int $page = 1,
        int $perPage = 20,
    ): array {
        $sql = 'SELECT o.*, p.post_date, u.display_name AS buyer_name
                FROM pw_post_bw_order o
                JOIN pw_posts p ON p.id = o.post_id AND p.post_type = "bw_order"
                LEFT JOIN bow_users u ON u.id = o.buyer_user_id
                WHERE o.seller_id = :sid';
        $params = ['sid' => $sellerId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND o.status = :status';
            $params['status'] = $status;
        }

        if ($channel !== null && $channel !== '') {
            $sql .= ' AND o.channel = :channel';
            $params['channel'] = $channel;
        }

        if ($query !== null && trim($query) !== '') {
            $sql .= ' AND (o.order_code LIKE :q OR o.recipient_name LIKE :q OR o.recipient_phone LIKE :q)';
            $params['q'] = '%' . trim($query) . '%';
        }

        $sql .= ' ORDER BY o.post_id DESC' . $this->db->limitClause($perPage, max(0, ($page - 1) * $perPage));

        return array_map(fn (array $row): array => $this->hydrate($row), $this->db->all($sql, $params));
    }

    /** @return list<array<string,mixed>> */
    public function listForBuyer(int $buyerId, int $limit = 20): array
    {
        $rows = $this->db->all(
            'SELECT o.*, p.post_date, u.display_name AS buyer_name
             FROM pw_post_bw_order o
             JOIN pw_posts p ON p.id = o.post_id AND p.post_type = "bw_order"
             LEFT JOIN bow_users u ON u.id = o.buyer_user_id
             WHERE o.buyer_user_id = :b
             ORDER BY o.post_id DESC' . $this->db->limitClause($limit),
            ['b' => $buyerId]
        );

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    /** @return array<string,mixed>|null */
    public function changeStatus(int $orderId, string $status, int $actorId, string $actorType = 'seller'): ?array
    {
        $allowed = [
            'draft' => ['pending', 'cancelled'],
            'pending' => ['confirmed', 'on_hold', 'cancelled'],
            'confirmed' => ['shipping', 'on_hold', 'cancelled'],
            'on_hold' => ['pending', 'confirmed', 'cancelled'],
            'shipping' => ['delivered', 'cancelled'],
            'delivered' => [],
            'cancelled' => [],
        ];

        $order = $this->find($orderId);

        if ($order === null) {
            return null;
        }

        if (!in_array($status, $allowed[$order['status']] ?? [], true)) {
            return null;
        }

        $this->db->update('pw_post_bw_order', [
            'status' => $status,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ], 'post_id = :id', ['id' => $orderId]);

        if ($status === 'delivered') {
            $this->releaseStock($orderId);
        }

        if ($status === 'cancelled') {
            $this->releaseStock($orderId);
        }

        $this->addEvent($orderId, $actorType, $actorId, 'order_' . $status, ['from' => $order['status']]);

        $this->appendSystemMessage(
            $order,
            match ($status) {
                'confirmed' => 'order_confirmed',
                'shipping' => 'order_shipping',
                'delivered' => 'order_delivered',
                'on_hold' => 'order_held',
                'cancelled' => 'order_cancelled',
                default => null,
            },
            sprintf('Đơn %s đã chuyển sang trạng thái %s.', $order['code'], self::statusLabel($status))
        );

        $updated = $this->find($orderId);

        if ($updated !== null && $order['seller_id'] !== null) {
            $this->stream->publish('seller.' . $order['seller_id'], 'order.updated', [
                'order_id' => $orderId,
                'status' => $status,
                'code' => $order['code'],
            ]);
        }

        if ($order['buyer_user_id'] !== null) {
            $this->stream->publish('user.' . $order['buyer_user_id'], 'order.updated', [
                'order_id' => $orderId,
                'status' => $status,
                'code' => $order['code'],
            ]);
        }

        return $updated;
    }

    /** Giữ đơn / bỏ giữ (features-seller.md §3.4) */
    public function hold(int $orderId, ?string $until, ?string $reason, ?string $notes): ?array
    {
        $order = $this->find($orderId);

        if ($order === null) {
            return null;
        }

        if ($until === null) {
            $this->db->update('pw_post_bw_order', [
                'status' => 'confirmed',
                'hold_until' => null,
                'hold_reason' => null,
                'hold_notes' => null,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'post_id = :id', ['id' => $orderId]);
        } else {
            $this->db->update('pw_post_bw_order', [
                'status' => 'on_hold',
                'hold_until' => $until,
                'hold_reason' => $reason,
                'hold_notes' => $notes,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'post_id = :id', ['id' => $orderId]);
        }

        $this->addEvent($orderId, 'seller', 0, $until === null ? 'order_resumed' : 'order_held', [
            'until' => $until,
            'reason' => $reason,
        ]);

        $this->appendSystemMessage(
            $order,
            'order_held',
            $until === null
                ? sprintf('Đơn %s đã được tiếp tục xử lý.', $order['code'])
                : sprintf('Đơn %s đang giữ tới %s.', $order['code'], $until)
        );

        return $this->find($orderId);
    }

    /**
     * Gộp đơn (features-seller.md §3.5): gom item của đơn con vào đơn cha,
     * giữ nguyên snapshot giá.
     *
     * @return array{ok:bool, error?:string, order?:array<string,mixed>}
     */
    public function merge(int $parentId, array $childIds): array
    {
        $parent = $this->find($parentId);

        if ($parent === null) {
            return ['ok' => false, 'error' => 'Đơn cha không tồn tại.'];
        }

        if ($childIds === []) {
            return ['ok' => false, 'error' => 'Chọn ít nhất một đơn để gộp.'];
        }

        $children = array_filter(
            array_map(fn (int $id): ?array => $this->find($id), $childIds),
            static fn (?array $o): bool => $o !== null && $o['id'] !== $parentId
        );

        if ($children === []) {
            return ['ok' => false, 'error' => 'Không có đơn hợp lệ để gộp.'];
        }

        $subtotal = $parent['subtotal'];
        $count = count($children);

        foreach ($children as $child) {
            foreach ($child['items'] as $item) {
                $subtotal += $item['line_total'];
            }

            $this->db->run(
                'UPDATE bow_order_items SET order_id = :parent WHERE order_id = :child',
                ['parent' => $parentId, 'child' => $child['id']]
            );

            $this->db->insertIgnore('bow_order_merges', [
                'parent_order_id' => $parentId,
                'child_order_id' => $child['id'],
                'merged_by' => 1,
            ]);

            $this->db->update('pw_post_bw_order', [
                'status' => 'cancelled',
                'notes' => 'Đã gộp vào đơn ' . $parent['code'],
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'post_id = :id', ['id' => $child['id']]);

            $this->addEvent($child['id'], 'seller', 1, 'order_merged', ['into' => $parent['code']]);
        }

        $shipping = Money::shippingFee($subtotal);

        $this->db->update('pw_post_bw_order', [
            'subtotal' => $subtotal,
            'shipping_fee' => $shipping,
            'total_amount' => $subtotal + $shipping,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ], 'post_id = :id', ['id' => $parentId]);

        $this->addEvent($parentId, 'seller', 1, 'order_merged', ['children' => $count]);
        $this->appendSystemMessage(
            $parent,
            'order_merged',
            sprintf('Đã gộp %d đơn vào %s.', $count, $parent['code'])
        );

        return ['ok' => true, 'order' => $this->find($parentId)];
    }

    /** @return array<string,mixed> metrics cho dashboard seller (features-seller.md §2.2) */
    public function dashboardMetrics(int $sellerId): array
    {
        $row = $this->db->first(
            'SELECT
                COALESCE(SUM(CASE WHEN status = "delivered" THEN total_amount ELSE 0 END), 0) AS revenue,
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = "draft" THEN 1 ELSE 0 END), 0) AS drafts,
                COALESCE(SUM(CASE WHEN status IN ("pending","confirmed","shipping") THEN 1 ELSE 0 END), 0) AS open
             FROM pw_post_bw_order WHERE seller_id = :sid',
            ['sid' => $sellerId]
        );

        $byStatus = [];
        $rows = $this->db->all(
            'SELECT status, COUNT(*) AS total FROM pw_post_bw_order WHERE seller_id = :sid GROUP BY status',
            ['sid' => $sellerId]
        );

        foreach ($rows as $r) {
            $byStatus[(string) $r['status']] = (int) $r['total'];
        }

        return [
            'revenue' => (int) ($row['revenue'] ?? 0),
            'revenue_text' => Money::format((int) ($row['revenue'] ?? 0)),
            'total_orders' => (int) ($row['total'] ?? 0),
            'draft_orders' => (int) ($row['drafts'] ?? 0),
            'open_orders' => (int) ($row['open'] ?? 0),
            'by_status' => $byStatus,
        ];
    }

    public function addEvent(int $orderId, string $actorType, ?int $actorId, string $type, array $payload = []): void
    {
        $this->db->insert('bow_order_events', [
            'order_id' => $orderId,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'type' => $type,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function timeline(int $orderId): array
    {
        return array_map(static fn (array $r): array => [
            'type' => (string) $r['type'],
            'actor_type' => (string) $r['actor_type'],
            'payload' => json_decode((string) ($r['payload'] ?? '{}'), true) ?: [],
            'created_at' => (string) $r['created_at'],
        ], $this->db->all(
            'SELECT type, actor_type, payload, created_at FROM bow_order_events
             WHERE order_id = :id ORDER BY id',
            ['id' => $orderId]
        ));
    }

    public static function statusLabel(string $status): string
    {
        return [
            'draft' => 'Đơn nháp',
            'pending' => 'Chờ xử lý',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao',
            'delivered' => 'Đã hoàn thành',
            'on_hold' => 'Đang giữ đơn',
            'cancelled' => 'Đã huỷ',
        ][$status] ?? $status;
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            'delivered' => 'green',
            'shipping' => 'blue',
            'confirmed' => 'indigo',
            'pending' => 'amber',
            'on_hold' => 'orange',
            'draft' => 'violet',
            'cancelled' => 'gray',
            default => 'gray',
        };
    }

    public static function paymentLabel(string $method): string
    {
        return [
            'cod' => 'COD',
            'momo' => 'MoMo',
            'vnpay' => 'VNPay',
            'atm_card' => 'Thẻ ATM',
        ][$method] ?? strtoupper($method);
    }

    /** Chuẩn hoá SĐT: 84xxxxxxxxx → 0xxxxxxxxx, bỏ khoảng trắng/dấu */
    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }

    private function nextCode(): string
    {
        $seq = (int) $this->db->value('SELECT COUNT(*) FROM pw_post_bw_order') + 1;

        return sprintf('BW-%s-%03d', gmdate('Ymd'), $seq);
    }

    private function releaseStock(int $orderId): void
    {
        $items = $this->db->all(
            'SELECT book_id, quantity FROM bow_order_items WHERE order_id = :id',
            ['id' => $orderId]
        );

        foreach ($items as $item) {
            $inventory = $this->inventory->itemByBook((int) $item['book_id']);

            if ($inventory !== null) {
                $this->inventory->release((int) $inventory['id'], (int) $item['quantity']);
            }
        }
    }

    private function appendSystemMessage(array $order, ?string $actionType, string $body): void
    {
        if ($order['conversation_id'] === null) {
            return;
        }

        $this->db->insert('bow_messages', [
            'conversation_id' => (int) $order['conversation_id'],
            'sender_type' => 'system',
            'body' => $body,
            'message_type' => $actionType === null ? 'text' : 'order_card',
            'linked_order_id' => $order['id'],
            'order_action_type' => $actionType,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $this->db->run(
            'UPDATE bow_conversations
             SET last_message_at = :now, updated_at = :now, unread_count = unread_count + 1
             WHERE id = :id',
            ['now' => gmdate('Y-m-d H:i:s'), 'id' => (int) $order['conversation_id']]
        );

        if ($order['seller_id'] !== null) {
            $this->stream->publish('seller.' . $order['seller_id'], 'message.received', [
                'conversation_id' => (int) $order['conversation_id'],
                'preview' => $body,
                'unread_count' => $this->conversations->unreadTotal((int) $order['seller_id']),
            ]);
        }
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function hydrate(array $row): array
    {
        $orderId = (int) $row['post_id'];
        $items = $this->db->all(
            'SELECT * FROM bow_order_items WHERE order_id = :id ORDER BY id',
            ['id' => $orderId]
        );

        return [
            'id' => $orderId,
            'code' => (string) $row['order_code'],
            'status' => (string) $row['status'],
            'status_label' => self::statusLabel((string) $row['status']),
            'status_tone' => self::statusTone((string) $row['status']),
            'channel' => (string) $row['channel'],
            'channel_badge' => ConversationService::channelBadge((string) $row['channel']),
            'seller_id' => $row['seller_id'] !== null ? (int) $row['seller_id'] : null,
            'buyer_user_id' => $row['buyer_user_id'] !== null ? (int) $row['buyer_user_id'] : null,
            'conversation_id' => $row['conversation_id'] !== null ? (int) $row['conversation_id'] : null,
            'recipient_name' => (string) $row['recipient_name'],
            'recipient_phone' => (string) $row['recipient_phone'],
            'recipient_address' => (string) $row['recipient_address'],
            'payment_method' => (string) $row['payment_method'],
            'payment_label' => self::paymentLabel((string) $row['payment_method']),
            'subtotal' => (int) $row['subtotal'],
            'shipping_fee' => (int) $row['shipping_fee'],
            'discount' => (int) $row['discount'],
            'total_amount' => (int) $row['total_amount'],
            'total_text' => Money::format((int) $row['total_amount']),
            'is_paid' => (bool) $row['is_paid'],
            'notes' => $row['notes'] !== null ? (string) $row['notes'] : '',
            'hold_until' => $row['hold_until'] !== null ? (string) $row['hold_until'] : null,
            'hold_reason' => $row['hold_reason'] !== null ? (string) $row['hold_reason'] : null,
            'drafted_by_bookowl' => (bool) $row['drafted_by_bookowl'],
            'ai_confidence' => $row['ai_confidence'] !== null
                ? (json_decode((string) $row['ai_confidence'], true) ?: [])
                : [],
            'created_at' => (string) $row['post_date'],
            'items' => array_map(static fn (array $i): array => [
                'book_id' => $i['book_id'] !== null ? (int) $i['book_id'] : null,
                'title' => (string) $i['title_snapshot'],
                'unit_price' => (int) $i['unit_price'],
                'quantity' => (int) $i['quantity'],
                'line_total' => (int) $i['line_total'],
                'price_text' => Money::format((int) $i['unit_price']),
                'line_text' => Money::format((int) $i['line_total']),
            ], $items),
        ];
    }
}
