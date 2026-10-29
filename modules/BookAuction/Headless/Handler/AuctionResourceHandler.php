<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookAuction\Headless\Handler;

use PrestoWorld\Modules\HeadlessCMS\Http\Query;
use PrestoWorld\Modules\HeadlessCMS\Contracts\ResourceHandlerInterface;
use PrestoWorld\Modules\SocialFeed\Contracts\SocialPostRepositoryInterface;

final class AuctionResourceHandler implements ResourceHandlerInterface
{
    public function __construct(
        private SocialPostRepositoryInterface $repository,
        private string $businessId,
    ) {}

    public function list(Query $query): array
    {
        $filters = array_merge($query->filters, ['type' => 'auction']);
        $result = $this->repository->search($this->businessId, $filters, (int) $query->offset, (int) $query->limit, $query->sort);

        return [
            'items' => $result,
            'total' => count($result),
        ];
    }

    public function read(string $id): ?array
    {
        $post = $this->repository->find($this->businessId, $id);
        if (!$post || $post['type'] !== 'auction') {
            return null;
        }
        return $post;
    }

    public function create(array $data): array
    {
        return $this->repository->save($this->businessId, array_merge($data, [
            'type' => 'auction',
            'payload' => array_merge($data['payload'] ?? [], [
                'seller_id' => $data['seller_id'] ?? '',
                'seller_name' => $data['seller_name'] ?? '',
                'book_external_id' => $data['book_external_id'] ?? '',
                'book_title' => $data['book_title'] ?? '',
                'book_author' => $data['book_author'] ?? '',
                'book_isbn' => $data['book_isbn'] ?? null,
                'book_cover_image' => $data['book_cover_image'] ?? null,
                'book_condition' => $data['book_condition'] ?? 'good',
                'description' => $data['description'] ?? '',
                'starting_price' => (int) ($data['starting_price'] ?? 0),
                'reserve_price' => $data['reserve_price'] ?? null,
                'bid_step' => (int) ($data['bid_step'] ?? 10000),
                'start_at' => (int) ($data['start_at'] ?? time()),
                'end_at' => (int) ($data['end_at'] ?? time() + 7 * 86400),
                'bid_count' => (int) ($data['bid_count'] ?? 0),
                'winner_id' => $data['winner_id'] ?? null,
                'winner_name' => $data['winner_name'] ?? null,
            ]),
        ]));
    }

    public function update(string $id, array $data): array
    {
        return $this->repository->save($this->businessId, array_merge($data, [
            'external_id' => $id,
            'type' => 'auction',
        ]));
    }

    public function delete(string $id): bool
    {
        return $this->repository->delete($this->businessId, $id);
    }

    public function placeBid(string $auctionExternalId, string $userId, string $userName, int $amount): array
    {
        $auction = $this->repository->find($this->businessId, $auctionExternalId);
        if (!$auction || $auction['type'] !== 'auction') {
            return ['success' => false, 'error' => 'Không tìm thấy phiên đấu giá'];
        }

        $payload = is_array($auction['payload']) ? $auction['payload'] : [];
        $currentPrice = (int) ($payload['current_price'] ?? $auction['current_price'] ?? 0);
        $bidStep = (int) ($payload['bid_step'] ?? 10000);
        $minBid = $currentPrice + $bidStep;

        if ($amount < $minBid) {
            return ['success' => false, 'error' => 'Giá thầu tối thiểu là ' . number_format($minBid) . ' ₫'];
        }

        $now = time();
        $payload['current_price'] = $amount;
        $payload['bid_count'] = (int) ($payload['bid_count'] ?? 0) + 1;
        $payload['winner_id'] = $userId;
        $payload['winner_name'] = $userName;

        $this->repository->save($this->businessId, array_merge($auction, [
            'external_id' => $auctionExternalId,
            'type' => 'auction',
            'current_price' => $amount,
            'payload' => $payload,
        ]));

        return ['success' => true, 'amount' => $amount, 'auction_external_id' => $auctionExternalId];
    }
}
