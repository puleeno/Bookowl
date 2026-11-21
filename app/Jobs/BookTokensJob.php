<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\BookTokenService;
use RuntimeException;

/**
 * Queue job (book-tokens queue): mint/transfer the ownership tokens of one
 * order. Enqueued by BookTokensWorkCommand; processed by the worker — the
 * serialized payload only carries the order id, services are resolved fresh
 * in handle() so the job stays serializable.
 */
final class BookTokensJob
{
    public function __construct(
        public readonly int $orderId,
    ) {}

    public function handle(): void
    {
        $tokens = app(BookTokenService::class);
        if (!$tokens instanceof BookTokenService) {
            throw new RuntimeException('BookTokenService is not bound.');
        }

        $tokens->processOrder($this->orderId);
    }
}
