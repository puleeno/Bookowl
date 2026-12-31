<?php

declare(strict_types=1);

namespace App\Services\Url;

/**
 * Strategy contract for environment-aware URL handling.
 *
 * Implementations:
 *   - LocalUrlStrategy       (local/dev: *.localhost aliases)
 *   - ProductionUrlStrategy  (production: real domains)
 */
interface UrlStrategyInterface
{
    /** Environment name this strategy serves. */
    public function getEnvironment(): string;

    /** Main application host for this environment. */
    public function getMainHost(): string;

    /** Absolute main application URL for this environment. */
    public function getMainUrl(): string;

    /** Convert a URL from its canonical (production) form to this environment. */
    public function transform(string $url): string;
}