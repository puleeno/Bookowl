<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookAuction\Headless;

use PrestoWorld\Modules\BookAuction\Headless\Handler\AuctionResourceHandler;
use PrestoWorld\Modules\BookAuction\Headless\Handler\BidResourceHandler;
use PrestoWorld\Modules\HeadlessCMS\Contracts\ProviderInterface;
use PrestoWorld\Modules\HeadlessCMS\Resource\ResourceDefinition;
use PrestoWorld\Modules\SocialFeed\Contracts\CommentRepositoryInterface;
use PrestoWorld\Modules\SocialFeed\Contracts\SocialPostRepositoryInterface;

final class BookAuctionProvider implements ProviderInterface
{
    public function __construct(
        private SocialPostRepositoryInterface $auctions,
        private CommentRepositoryInterface $comments,
        private string $businessId,
    ) {}

    public function namespace(): string
    {
        return 'book-auction';
    }

    public function resources(): array
    {
        return [
            'book_auctions' => new ResourceDefinition(
                name: 'book_auctions',
                handler: new AuctionResourceHandler($this->auctions, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'book_auction_bids' => new ResourceDefinition(
                name: 'book_auction_bids',
                handler: new BidResourceHandler($this->comments, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'delete'],
                publicRead: true,
            ),
        ];
    }
}
