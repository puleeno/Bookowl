<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Tests\Headless;

use PrestoWorld\Modules\BookCatalog\Contracts\GroqClientInterface;

/**
 * Fake Groq client for testing — no HTTP.
 */
class InMemoryGroqClient implements GroqClientInterface
{
    public function __construct(
        private readonly array $result,
    ) {
    }

    public function isConfigured(): bool
    {
        return true;
    }

    /**
     * @param list<array{role: string, content: string}> $messages
     * @return array{ok: bool, text: ?string, retry_after: ?int, error: ?string}
     */
    public function complete(array $messages): array
    {
        return [
            'ok' => (bool) ($this->result['ok'] ?? false),
            'text' => $this->result['text'] ?? null,
            'retry_after' => $this->result['retry_after'] ?? null,
            'error' => $this->result['error'] ?? null,
        ];
    }
}