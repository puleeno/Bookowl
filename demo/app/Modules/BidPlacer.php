<?php

declare(strict_types=1);

namespace Bookowl\Demo\Modules;

use Bookowl\Demo\Config;
use Bookowl\Demo\Db;
use Bookowl\Demo\Modules\StreamNotifier;

/**
 * BidPlacer — luồng đặt giá realtime (specs/features-user.md §6.2).
 *
 * Ràng buộc cốt lõi: hai người đặt đồng thời phải chỉ một thành công, cái còn
 * lại nhận 409 kèm giá hiện tại mới. Trên Postgres là BEGIN + SELECT ... FOR UPDATE;
 * ở demo (SQLite) tương đương là BEGIN IMMEDIATE — giành quyền ghi ngay khi mở
 * transaction nên không có cửa sổ race.
 */
final class BidPlacer
{
    public function __construct(
        private Db $db,
        private StreamNotifier $stream,
    ) {
    }

    /**
     * @return array{ok:bool, status:int, error?:string, current_price?:int, bid?:array<string,mixed>}
     */
    public function place(int $auctionId, int $userId, int $amount, int $maxAmount = 0): array
    {
        // BEGIN IMMEDIATE: giành khoá ghi trước khi đọc trạng thái phiên
        $this->db->beginImmediate();

        try {
            // SELECT ... FOR UPDATE — hai người đặt đồng thời sẽ xếp hàng ở đây
            $auction = $this->loadAuction($auctionId, true);

            if ($auction === null) {
                $this->db->rollback();

                return ['ok' => false, 'status' => 404, 'error' => 'Không tìm thấy phiên đấu giá.'];
            }

            if ($auction['status'] !== 'active') {
                $this->db->rollback();

                return [
                    'ok' => false,
                    'status' => 409,
                    'error' => 'Phiên đấu giá không còn nhận giá.',
                    'current_price' => $auction['current_price'],
                ];
            }

            if (strtotime((string) $auction['ends_at']) <= time()) {
                $this->db->rollback();

                return [
                    'ok' => false,
                    'status' => 409,
                    'error' => 'Phiên đấu giá đã kết thúc.',
                    'current_price' => $auction['current_price'],
                ];
            }

            $current = (int) $auction['current_price'];
            $step = (int) $auction['min_bid_step'];
            $minimum = $current + $step;

            // Quy tắc: newAmount > current_price + min_bid_step
            if ($amount < $minimum) {
                $this->db->rollback();

                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => sprintf('Giá phải ít nhất %s.', number_format($minimum, 0, ',', '.')),
                    'current_price' => $current,
                    'min_next_bid' => $minimum,
                ];
            }

            $reserve = $auction['reserve_estimate'];

            if ($reserve !== null && $amount > (int) $reserve) {
                $this->db->rollback();

                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Giá vượt ngưỡng dự kiến của phiên.',
                    'current_price' => $current,
                ];
            }

            if ($userId === (int) $auction['seller_user_id']) {
                $this->db->rollback();

                return [
                    'ok' => false,
                    'status' => 403,
                    'error' => 'Không thể đặt giá cho phiên của chính mình.',
                ];
            }

            $bidId = $this->db->insert('bw_bids', [
                'auction_id' => $auctionId,
                'user_id' => $userId,
                'amount' => $amount,
                'max_amount' => $maxAmount > 0 ? $maxAmount : null,
                'placed_at' => gmdate('Y-m-d H:i:s'),
                'is_auto' => $maxAmount > 0 ? 1 : 0,
            ]);

            // Bỏ cờ winning của các bid cũ rồi đặt cho bid mới
            $this->db->run('UPDATE bw_bids SET is_winning = 0 WHERE auction_id = :a', ['a' => $auctionId]);
            $this->db->run('UPDATE bw_bids SET is_winning = 1 WHERE id = :id', ['id' => $bidId]);

            $bidderName = (string) $this->db->value(
                'SELECT display_name FROM bow_users WHERE id = :id',
                ['id' => $userId]
            );

            $bidderIndex = (int) $this->db->value(
                'SELECT COUNT(DISTINCT user_id) FROM bw_bids WHERE auction_id = :a AND user_id != :u',
                ['a' => $auctionId, 'u' => (int) $auction['seller_user_id']]
            );

            $this->db->update('pw_post_bw_auction', [
                'current_price' => $amount,
                'bids_count' => (int) $auction['bids_count'] + 1,
                'bidders_count' => $bidderIndex,
                'status' => 'active',
            ], 'post_id = :id', ['id' => $auctionId]);

            $bid = [
                'id' => $bidId,
                'auction_id' => $auctionId,
                'amount' => $amount,
                'bidder_label' => self::maskName($bidderName, $bidderIndex),
                'placed_at' => gmdate('Y-m-d H:i:s'),
            ];

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();

            return ['ok' => false, 'status' => 500, 'error' => 'Lỗi khi đặt giá: ' . $e->getMessage()];
        }

        // Phát event sau commit: client đang poll cursor sẽ nhận và swap bảng giá
        $this->stream->publish('auction.' . $auctionId, 'bid.placed', $bid);

        return [
            'ok' => true,
            'status' => 201,
            'current_price' => $amount,
            'bid' => $bid,
        ];
    }

    /** @return array<string,mixed>|null */
    public function loadAuction(int $auctionId, bool $forUpdate = false): ?array
    {
        return $this->db->first(
            'SELECT a.*, p.post_title, p.post_name, p.post_excerpt, p.id AS post_id,
                    b.author_name, b.publisher, b.isbn13, b.condition_slug, b.description,
                    b.sample_excerpt, b.pages,
                    s.shop_name, s.city AS seller_city, s.rating_avg AS seller_rating,
                    s.rating_count AS seller_rating_count, s.phone AS seller_phone,
                    su.display_name AS seller_name, su.id AS seller_user_id
             FROM pw_post_bw_auction a
             JOIN pw_posts p ON p.id = a.post_id AND p.post_type = "bw_auction"
             LEFT JOIN pw_post_book b ON b.post_id = a.book_id
             LEFT JOIN bow_sellers s ON s.id = a.seller_id
             LEFT JOIN bow_users su ON su.id = s.user_id
             WHERE a.post_id = :id' . ($forUpdate ? $this->db->forUpdate() : ''),
            ['id' => $auctionId]
        );
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function bidHistory(int $auctionId, int $limit = Config::BID_HISTORY_LIMIT): array
    {
        $rows = $this->db->all(
            'SELECT b.id, b.amount, b.placed_at, b.is_auto, b.is_winning, u.display_name
             FROM bw_bids b
             JOIN bow_users u ON u.id = b.user_id
             WHERE b.auction_id = :a
             ORDER BY b.amount DESC, b.id DESC' . $this->db->limitClause($limit),
            ['a' => $auctionId]
        );

        $index = 0;

        return array_map(static function (array $row) use (&$index): array {
            $index++;

            return [
                'id' => (int) $row['id'],
                'amount' => (int) $row['amount'],
                'placed_at' => (string) $row['placed_at'],
                'is_auto' => (bool) $row['is_auto'],
                'is_winning' => (bool) $row['is_winning'],
                'bidder_label' => self::maskName((string) $row['display_name'], $index),
            ];
        }, $rows);
    }

    /** Tên ẩn một phần theo specs/features-user.md §6.2 */
    public static function maskName(string $fullName, int $index): string
    {
        $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
        $last = end($parts);

        if ($last === false || $last === '') {
            return 'Người đấu giá ' . $index;
        }

        return sprintf('Người đấu giá %d (%s)', $index, $last);
    }

    /** Số giây còn lại; âm nghĩa là đã kết thúc */
    public static function secondsLeft(array $auction): int
    {
        return strtotime((string) $auction['ends_at']) - time();
    }

    public function minimumNextBid(array $auction): int
    {
        return (int) $auction['current_price'] + (int) $auction['min_bid_step'];
    }
}
