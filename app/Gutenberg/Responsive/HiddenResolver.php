<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Resolver for the responsive `hidden` toggle.
 *
 * Frontend rendering hides the block; the editor-only outline preview is
 * not part of the exported stylesheet.
 */
final class HiddenResolver implements StyleResolverInterface
{
    public function resolve(string $property, mixed $value): ?array
    {
        if ($property !== 'hidden') {
            return null;
        }

        if ($value === true) {
            return ['display: none !important'];
        }

        return [];
    }
}
