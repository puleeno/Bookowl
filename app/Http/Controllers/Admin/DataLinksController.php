<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Services\Frontend\BookshelfDataProvider;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Admin data-linking report — GET /api/admin/dashboard/data-links.
 *
 * Lists books currently listed for resell that have no matching master
 * product/variation, so the dashboard can prompt an operator to link them.
 */
final class DataLinksController
{
    public function __construct(
        private readonly BookshelfDataProvider $shelf,
    ) {}

    public function index(Request $request): Response
    {
        $userId = (int) $request->query('user_id', 0);

        return Response::json([
            'issues' => $this->shelf->unlinkedListedBooks($userId > 0 ? $userId : null),
        ]);
    }
}