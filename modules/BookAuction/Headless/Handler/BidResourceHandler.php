<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookAuction\Headless\Handler;

use PrestoWorld\Modules\HeadlessCMS\Http\Query;
use PrestoWorld\Modules\HeadlessCMS\Contracts\ResourceHandlerInterface;
use PrestoWorld\Modules\SocialFeed\Contracts\CommentRepositoryInterface;

final class BidResourceHandler implements ResourceHandlerInterface
{
    public function __construct(
        private CommentRepositoryInterface $repository,
        private string $businessId,
    ) {}

    public function list(Query $query): array
    {
        $auctionId = $query->filters['auction_external_id'] ?? '';
        if ($auctionId === '') {
            return ['items' => [], 'total' => 0];
        }
        $result = $this->repository->listByPost($auctionId, (int) $query->offset, (int) $query->limit);

        return [
            'items' => $result,
            'total' => count($result),
        ];
    }

    public function read(string $id): ?array
    {
        return null;
    }

    public function create(array $data): array
    {
        return $this->repository->save($this->businessId, array_merge($data, [
            'post_external_id' => $data['auction_external_id'] ?? '',
            'content' => 'Đặt giá thầu: ' . number_format((int) ($data['amount'] ?? 0)) . ' ₫',
            'payload' => array_merge($data['payload'] ?? [], [
                'auction_external_id' => $data['auction_external_id'] ?? '',
                'amount' => (int) ($data['amount'] ?? 0),
                'bid_type' => 'bid',
            ]),
        ]));
    }

    public function update(string $id, array $data): array
    {
        return $this->repository->save($this->businessId, array_merge($data, [
            'external_id' => $id,
        ]));
    }

    public function delete(string $id): bool
    {
        return $this->repository->delete($this->businessId, $id);
    }
}
