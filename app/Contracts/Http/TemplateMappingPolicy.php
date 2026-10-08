<?php

declare(strict_types=1);

namespace App\Contracts\Http;

/**
 * Decides which template name to render for a given request path.
 */
interface TemplateMappingPolicy
{
    /**
     * Return the template name to render for $path, or null when no mapping
     * applies (the caller should fall back to its own default logic).
     */
    public function match(string $path): ?string;

    /**
     * Whether the path matched an explicit mapping rule (not the default template).
     */
    public function isExplicit(string $path): bool;
}
