<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookAuction\Models;

class BookAuction
{
    public int $id;
    public string $businessId;
    public string $externalId;
    public string $sellerId;
    public string $sellerName;
    public string $bookExternalId;
    public string $bookTitle;
    public string $bookAuthor;
    public ?string $bookIsbn;
    public ?string $bookCoverImage;
    public string $bookCondition;
    public string $description;
    public int $startingPrice;
    public int $currentPrice;
    public ?int $reservePrice;
    public int $bidStep;
    public int $startAt;
    public int $endAt;
    public string $status;
    public int $bidCount;
    public ?string $winnerId;
    public ?string $winnerName;
    public int $createdAt;
    public int $updatedAt;

    public function __construct(array $data)
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->businessId = (string) ($data['business_id'] ?? '');
        $this->externalId = (string) ($data['external_id'] ?? '');
        $this->sellerId = (string) ($data['seller_id'] ?? '');
        $this->sellerName = (string) ($data['seller_name'] ?? '');
        $this->bookExternalId = (string) ($data['book_external_id'] ?? '');
        $this->bookTitle = (string) ($data['book_title'] ?? '');
        $this->bookAuthor = (string) ($data['book_author'] ?? '');
        $this->bookIsbn = $data['book_isbn'] ?? null;
        $this->bookCoverImage = $data['book_cover_image'] ?? null;
        $this->bookCondition = (string) ($data['book_condition'] ?? 'good');
        $this->description = (string) ($data['description'] ?? '');
        $this->startingPrice = (int) ($data['starting_price'] ?? 0);
        $this->currentPrice = (int) ($data['current_price'] ?? 0);
        $this->reservePrice = $data['reserve_price'] ?? null;
        $this->bidStep = (int) ($data['bid_step'] ?? 10000);
        $this->startAt = (int) ($data['start_at'] ?? 0);
        $this->endAt = (int) ($data['end_at'] ?? 0);
        $this->status = (string) ($data['status'] ?? 'upcoming');
        $this->bidCount = (int) ($data['bid_count'] ?? 0);
        $this->winnerId = $data['winner_id'] ?? null;
        $this->winnerName = $data['winner_name'] ?? null;
        $this->createdAt = (int) ($data['created_at'] ?? 0);
        $this->updatedAt = (int) ($data['updated_at'] ?? 0);
    }
}

class BookAuctionBid
{
    public int $id;
    public string $externalId;
    public string $businessId;
    public string $auctionExternalId;
    public string $userId;
    public string $userName;
    public int $amount;
    public int $createdAt;

    public function __construct(array $data)
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->externalId = (string) ($data['external_id'] ?? '');
        $this->businessId = (string) ($data['business_id'] ?? '');
        $this->auctionExternalId = (string) ($data['auction_external_id'] ?? '');
        $this->userId = (string) ($data['user_id'] ?? '');
        $this->userName = (string) ($data['user_name'] ?? '');
        $this->amount = (int) ($data['amount'] ?? 0);
        $this->createdAt = (int) ($data['created_at'] ?? 0);
    }
}
