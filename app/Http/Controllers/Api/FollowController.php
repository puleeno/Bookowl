<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Frontend\FeedDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Author follow toggle — POST /api/follow/{authorId}.
 *
 * Toggles the current reader's follow state for the author in
 * bow_user_follows and returns the new state + follower count so the
 * profile header button can update without a reload.
 */
final class FollowController
{
    public function __construct(
        private readonly FeedDataProvider $feed,
    ) {}

    public function toggle(Request $request, string $authorId): Response
    {
        $result = $this->feed->toggleFollow($authorId);

        return Response::json([
            'ok' => $result['ok'],
            'following' => $result['following'],
            'followers' => $result['followers'],
            'error' => $result['error'],
        ], $result['status']);
    }
}
