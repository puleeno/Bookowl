<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use Cycle\Database\DatabaseInterface;

/**
 * Read model for the public orders page (/orders).
 *
 * Reads bow_orders directly (same direct-DB style as BookDataProvider) —
 * the Ecommerce OrderRepository is admin/headless-scoped by business_id and
 * does not fit the public frontend. When the table is missing or empty the
 * provider falls back to demo orders, following the FeedDataProvider
 * "DB-then-demo" convention so the page never renders as an empty shell.
 */
final class OrderDataProvider
{
    /** Orders per page. */
    private const PAGE_SIZE = 10;

    /** Cap on the recent window scanned for list + summary counts. */
    private const RECENT_LIMIT = 500;

    /** Valid ?status= filter values. */
    private const FILTERS = ['all', 'active', 'delivered', 'cancelled'];

    /** Vietnamese labels for the order status vocabulary (001_order_tables). */
    private const LABELS = [
        'draft' => 'Nháp',
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'processing' => 'Đang xử lý',
        'shipped' => 'Đang giao',
        'delivered' => 'Đã giao',
        'cancelled' => 'Đã hủy',
        'returned' => 'Đã trả hàng',
        'refunded' => 'Đã hoàn tiền',
    ];

    /** Badge colour tone per status — mapped to *-50/*-700/*-200 classes in the view. */
    private const TONES = [
        'draft' => 'amber',
        'pending' => 'amber',
        'confirmed' => 'blue',
        'processing' => 'blue',
        'shipped' => 'indigo',
        'delivered' => 'emerald',
        'cancelled' => 'rose',
        'returned' => 'rose',
        'refunded' => 'rose',
    ];

    private const SOURCES = [
        'website' => 'Website',
        'pos' => 'Cửa hàng',
        'manual' => 'Thủ công',
        'bookpress' => 'BookPress',
        'shopee' => 'Shopee',
        'tiktok_shop' => 'TikTok Shop',
        'lazada' => 'Lazada',
    ];

    public function __construct(
        private readonly ?DatabaseInterface $db,
    ) {}

    /**
     * Recent orders for the page: filtered, paginated and summarised.
     *
     * @return array{
     *     orders: list<array<string, mixed>>,
     *     summary: array{total: int, active: int, delivered: int, cancelled: int},
     *     status: string, page: int, pages: int, total: int, isDemo: bool
     * }
     */
    public function list(string $status = 'all', int $page = 1, ?string $userId = null, ?string $guestKey = null): array
    {
        if (!in_array($status, self::FILTERS, true)) {
            $status = 'all';
        }

        $orders = $this->fetchOrders($userId, $guestKey);
        $isDemo = $orders === [];
        if ($isDemo) {
            $orders = $this->demoOrders();
        }

        $summary = ['total' => count($orders), 'active' => 0, 'delivered' => 0, 'cancelled' => 0];
        foreach ($orders as $order) {
            $summary[$this->group((string) $order['status'])]++;
        }

        $filtered = $status === 'all'
            ? $orders
            : array_values(array_filter(
                $orders,
                static fn (array $order): bool => OrderDataProvider::groupStatic((string) $order['status']) === $status,
            ));

        $pages = max(1, (int) ceil(count($filtered) / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);

        return [
            'orders' => array_slice($filtered, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE),
            'summary' => $summary,
            'status' => $status,
            'page' => $page,
            'pages' => $pages,
            'total' => count($filtered),
            'isDemo' => $isDemo,
        ];
    }

    /**
     * Map one bow_orders row to the view shape.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function mapOrder(array $row): array
    {
        $status = strtolower((string) ($row['status'] ?? ''));
        $createdAt = (int) ($row['created_at'] ?? 0);
        $subtotal = (int) ($row['subtotal'] ?? 0);
        $shipping = (int) ($row['shipping_fee'] ?? 0);
        $discount = (int) ($row['discount_total'] ?? 0);
        $total = (int) ($row['total'] ?? 0);
        if ($total === 0) {
            $total = max(0, $subtotal + $shipping - $discount);
        }

        $items = $this->decodeItems((string) ($row['items'] ?? ''));

        return [
            'code' => (string) ($row['code'] ?? ''),
            'status' => $status,
            'statusLabel' => self::LABELS[$status] ?? $status,
            'statusTone' => self::TONES[$status] ?? 'slate',
            'sourceLabel' => self::SOURCES[strtolower((string) ($row['source'] ?? ''))] ?? 'Website',
            'createdLabel' => $this->formatDate($createdAt),
            'items' => $items,
            'itemCount' => array_sum(array_column($items, 'qty')),
            'subtotal' => $subtotal,
            'shippingFee' => $shipping,
            'discountTotal' => $discount,
            'total' => $total,
            'customerName' => (string) ($row['customer_name'] ?? ''),
        ];
    }

    /**
     * Orders of the viewer only — a signed-in reader by customer_id, a
     * guest by the cart key (customer_external_id) their checkout wrote.
     * No key at all → no rows (avoids leaking other people's orders).
     *
     * @return list<array<string, mixed>>
     */
    private function fetchOrders(?string $userId = null, ?string $guestKey = null): array
    {
        if ($this->db === null) {
            return [];
        }

        $table = $this->prefix() . 'orders';
        if (!$this->db->hasTable($table)) {
            return [];
        }

        $userId = trim((string) $userId);
        $guestKey = trim((string) $guestKey);
        if ($userId === '' && $guestKey === '') {
            return [];
        }

        try {
            $phone = $userId !== '' ? $this->userPhone($userId) : '';
            $rows = $this->db->select('*')
                ->from($table)
                ->where(function ($q) use ($userId, $guestKey, $phone) {
                    $hasKey = false;
                    if ($userId !== '') {
                        $q->where('customer_id', $userId);
                        $hasKey = true;
                    }
                    if ($guestKey !== '') {
                        if ($hasKey) {
                            $q->orWhere('customer_external_id', $guestKey);
                        } else {
                            $q->where('customer_external_id', $guestKey);
                            $hasKey = true;
                        }
                    }
                    if ($phone !== '' && $hasKey) {
                        $q->orWhere('customer_mobile', $phone);
                    }
                })
                ->orderBy('created_at', 'DESC')
                ->limit(self::RECENT_LIMIT)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }

        return array_values(array_map(fn (array $row): array => $this->mapOrder($row), $rows));
    }

    private function userPhone(string $userId): string
    {
        if ($this->db === null || $userId === '') {
            return '';
        }
        $table = $this->prefix() . 'users';
        if (!$this->db->hasTable($table)) {
            return '';
        }
        try {
            $row = $this->db->select('phone')->from($table)->where('id', $userId)->run()->fetch();
            return is_array($row) ? (string) ($row['phone'] ?? '') : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /** Summary group of a status: active (in progress), delivered or cancelled. */
    private function group(string $status): string
    {
        return self::groupStatic($status);
    }

    private static function groupStatic(string $status): string
    {
        return match ($status) {
            'delivered' => 'delivered',
            'cancelled', 'returned', 'refunded' => 'cancelled',
            default => 'active',
        };
    }

    /**
     * Decode the items JSON column into display rows. Key names are taken
     * from whatever the order writer stored — several writers exist
     * (POS, domain, affiliate), so each field has fallbacks.
     *
     * @return list<array{name: string, qty: int, price: int, cover: string}>
     */
    private function decodeItems(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $name = (string) ($entry['name'] ?? $entry['title'] ?? $entry['product_name'] ?? '');
            if ($name === '') {
                continue;
            }

            $items[] = [
                'name' => $name,
                'qty' => max(1, (int) ($entry['qty'] ?? $entry['quantity'] ?? 1)),
                'price' => (int) ($entry['price'] ?? $entry['unit_price'] ?? 0),
                'cover' => (string) ($entry['cover'] ?? $entry['image'] ?? ''),
                'type' => (string) ($entry['type'] ?? 'buy'),
            ];
        }

        return $items;
    }

    /** Format a unix timestamp as a short Vietnamese date, e.g. "20 Th11, 2026". */
    private function formatDate(int $ts): string
    {
        if ($ts <= 0) {
            return '—';
        }

        return (int) date('j', $ts) . ' Th' . (int) date('n', $ts) . ', ' . (int) date('Y', $ts);
    }

    /**
     * Sample orders shown while bow_orders is empty (demo-fallback
     * convention shared with FeedDataProvider::demoHome()).
     *
     * @return list<array<string, mixed>>
     */
    private function demoOrders(): array
    {
        $coverA = 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?auto=format&fit=crop&q=80&w=400';
        $coverB = 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&q=80&w=400';
        $coverC = 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?auto=format&fit=crop&q=80&w=400';

        return [
            [
                'code' => 'ORD20261119-P4L6Z1',
                'status' => 'processing',
                'statusLabel' => self::LABELS['processing'],
                'statusTone' => self::TONES['processing'],
                'sourceLabel' => 'Website',
                'createdLabel' => $this->formatDate(time() - 86400),
                'items' => [
                    ['name' => 'Nhà giả kim', 'qty' => 1, 'price' => 129000, 'cover' => $coverB],
                ],
                'itemCount' => 1,
                'subtotal' => 129000,
                'shippingFee' => 25000,
                'discountTotal' => 0,
                'total' => 154000,
                'customerName' => 'Minh Anh',
            ],
            [
                'code' => 'ORD20261118-8F3K2Q',
                'status' => 'shipped',
                'statusLabel' => self::LABELS['shipped'],
                'statusTone' => self::TONES['shipped'],
                'sourceLabel' => 'Website',
                'createdLabel' => $this->formatDate(time() - 2 * 86400),
                'items' => [
                    ['name' => 'Dế mèn phiêu lưu ký', 'qty' => 1, 'price' => 89000, 'cover' => $coverA],
                    ['name' => 'Tuổi thơ dữ dội', 'qty' => 1, 'price' => 116000, 'cover' => $coverC],
                    ['name' => 'Mắt biếc', 'qty' => 1, 'price' => 135000, 'cover' => ''],
                ],
                'itemCount' => 3,
                'subtotal' => 340000,
                'shippingFee' => 25000,
                'discountTotal' => 30000,
                'total' => 335000,
                'customerName' => 'Minh Anh',
            ],
            [
                'code' => 'ORD20261112-2M9X7B',
                'status' => 'delivered',
                'statusLabel' => self::LABELS['delivered'],
                'statusTone' => self::TONES['delivered'],
                'sourceLabel' => 'BookPress',
                'createdLabel' => $this->formatDate(time() - 8 * 86400),
                'items' => [
                    ['name' => 'Atomic Habits', 'qty' => 1, 'price' => 199000, 'cover' => $coverB],
                    ['name' => 'Đắc nhân tâm', 'qty' => 1, 'price' => 134000, 'cover' => ''],
                ],
                'itemCount' => 2,
                'subtotal' => 333000,
                'shippingFee' => 0,
                'discountTotal' => 0,
                'total' => 333000,
                'customerName' => 'Minh Anh',
            ],
            [
                'code' => 'ORD20261105-C7R3T9',
                'status' => 'cancelled',
                'statusLabel' => self::LABELS['cancelled'],
                'statusTone' => self::TONES['cancelled'],
                'sourceLabel' => 'Website',
                'createdLabel' => $this->formatDate(time() - 15 * 86400),
                'items' => [
                    ['name' => 'Bố già', 'qty' => 1, 'price' => 155000, 'cover' => $coverC],
                    ['name' => 'Sapiens', 'qty' => 1, 'price' => 199000, 'cover' => ''],
                ],
                'itemCount' => 2,
                'subtotal' => 354000,
                'shippingFee' => 25000,
                'discountTotal' => 0,
                'total' => 379000,
                'customerName' => 'Minh Anh',
            ],
            [
                'code' => 'ORD20261028-H5N2W6',
                'status' => 'delivered',
                'statusLabel' => self::LABELS['delivered'],
                'statusTone' => self::TONES['delivered'],
                'sourceLabel' => 'Cửa hàng',
                'createdLabel' => $this->formatDate(time() - 23 * 86400),
                'items' => [
                    ['name' => 'Cho tôi xin một vé đi tuổi thơ', 'qty' => 1, 'price' => 98000, 'cover' => $coverA],
                    ['name' => 'Tôi thấy hoa vàng trên cỏ xanh', 'qty' => 1, 'price' => 112000, 'cover' => ''],
                    ['name' => 'Người lái đò Sông Đà', 'qty' => 2, 'price' => 86000, 'cover' => ''],
                ],
                'itemCount' => 4,
                'subtotal' => 382000,
                'shippingFee' => 0,
                'discountTotal' => 20000,
                'total' => 362000,
                'customerName' => 'Minh Anh',
            ],
        ];
    }

    private function prefix(): string
    {
        return (string) (getenv('PW_TABLE_PREFIX') ?: 'pw_');
    }
}
