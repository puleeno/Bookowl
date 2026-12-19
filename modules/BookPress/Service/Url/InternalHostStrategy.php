<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\Url;

use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;

/**
 * InternalHostStrategy — localhost / 127.0.0.1 (dev serving).
 *
 * No rewriting, no absolute origin; the prefixed shape is preserved for
 * internal development and tooling.
 */
final class InternalHostStrategy implements UrlRewriteStrategy
{
    public function name(): string
    {
        return 'internal-host';
    }

    public function shouldRewrite(string $path): bool
    {
        return false;
    }

    public function rewritePath(string $path, string $siteId): string
    {
        return $path;
    }

    public function loginUrl(string $siteId): string
    {
        return '/login';
    }

    public function storefrontOrigin(string $siteId, ?string $customDomain): ?string
    {
        return null;
    }
}
