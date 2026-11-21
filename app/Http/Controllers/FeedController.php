<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Frontend\BookshelfDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public pass-feed endpoint — GET /feed/passing.
 *
 * Returns a shuffled, de-duplicated list of books currently listed for
 * resell (bow_user_books.status=listed) across all readers. No user
 * context is required.
 */
final class FeedController
{
    public function __construct(
        private readonly BookshelfDataProvider $shelf,
    ) {}

    public function passing(Request $request): Response
    {
        $limit = max(1, min(100, (int) $request->query('limit', 20)));

        return Response::json(['books' => $this->shelf->passingFeed($limit)]);
    }
}