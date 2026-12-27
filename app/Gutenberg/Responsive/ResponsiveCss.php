<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

use PrestoWorld\Gutenberg\Gutenberg;

/**
 * Responsive editor extension for gutenberg-core.
 *
 * gutenberg-core stays untouched: this listens to its existing `render_block`
 * filter, collects the CSS of blocks that carry `responsiveStyles`, and lets
 * the host prepend the stylesheet once per root render. Blocks without
 * responsive data add nothing, so their output stays the WordPress output.
 */
final class ResponsiveCss
{
    private static ?ResponsiveStyleSheet $sheet = null;

    /**
     * Register the collector on the shared gutenberg-core hook manager.
     * Call once during application boot, before the first block render.
     */
    public static function register(): void
    {
        Gutenberg::hooks()->addFilter('render_block', [self::class, 'collect'], 10, 3);
    }

    /**
     * `render_block` filter: collect responsive data from the block attributes.
     *
     * @param array<string, mixed> $parsedBlock
     */
    public static function collect(string $content, array $parsedBlock = [], mixed $block = null): string
    {
        $name = $parsedBlock['blockName'] ?? null;
        if (!is_string($name) || $name === '') {
            return $content;
        }

        $attributes = $parsedBlock['attrs'] ?? null;
        $attributes = is_array($attributes) ? $attributes : [];

        self::sheet()->addBlock(ResponsiveBlockData::fromAttributes($name, $attributes));

        return $content;
    }

    /**
     * Render one root block tree and prepend its responsive stylesheet.
     *
     * @param callable(): string $render
     */
    public static function render(callable $render): string
    {
        try {
            $html = (string) $render();
            $css = self::sheet()->flush();

            if ($css === '') {
                return $html;
            }

            return "<style class=\"wp-responsive-styles\">\n" . $css . "\n</style>\n" . $html;
        } finally {
            self::sheet()->reset();
        }
    }

    public static function reset(): void
    {
        self::sheet()->reset();
    }

    private static function sheet(): ResponsiveStyleSheet
    {
        return self::$sheet ??= new ResponsiveStyleSheet();
    }
}
