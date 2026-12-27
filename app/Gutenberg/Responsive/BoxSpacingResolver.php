<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Resolver for box spacing properties (`padding`, `margin`).
 *
 * Accepts the editor's `{ top, right, bottom, left }` map and expands it
 * into per-side CSS declarations.
 */
final class BoxSpacingResolver implements StyleResolverInterface
{
    public function resolve(string $property, mixed $value): ?array
    {
        if (!in_array($property, ['padding', 'margin'], true)) {
            return null;
        }

        if (!is_array($value)) {
            return null;
        }

        $declarations = [];

        foreach (['top', 'right', 'bottom', 'left'] as $side) {
            $sideValue = $value[$side] ?? null;
            if ($sideValue !== null && $sideValue !== '' && is_scalar($sideValue)) {
                $declarations[] = $property . '-' . $side . ': ' . $sideValue;
            }
        }

        return $declarations;
    }
}
