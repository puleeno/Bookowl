<?php

declare(strict_types=1);

namespace App\Gutenberg\Responsive;

/**
 * Breakpoint catalog shared with the responsive editor
 * (gutenberg-remake: packages/editor-config/src/index.js).
 *
 * Values mirror the JS BREAKPOINTS list so PHP renders the same media
 * queries the editor previews.
 */
final class Breakpoints
{
    public const MOBILE = 'mobile';
    public const TABLET = 'tablet';
    public const DESKTOP = 'desktop';
    public const ULTRAWIDE = 'ultrawide';
    public const ALL = 'all';

    /**
     * Media query per export scope. `all` is unconditional.
     *
     * @var array<string, string>
     */
    public const MEDIA_QUERIES = [
        self::ALL => '',
        self::DESKTOP => '(min-width: 1024px) and (max-width: 1919px)',
        self::TABLET => '(min-width: 600px) and (max-width: 1023px)',
        self::MOBILE => '(max-width: 599px)',
        self::ULTRAWIDE => '(min-width: 1920px)',
    ];

    /**
     * Emission order of scopes in the generated stylesheet.
     *
     * @var list<string>
     */
    public const EXPORT_ORDER = [
        self::ALL,
        self::DESKTOP,
        self::TABLET,
        self::MOBILE,
        self::ULTRAWIDE,
    ];

    /**
     * Per-breakpoint scopes (no `all`).
     *
     * @var list<string>
     */
    public const SCOPES = [
        self::MOBILE,
        self::TABLET,
        self::DESKTOP,
        self::ULTRAWIDE,
    ];

    /**
     * Inheritance chain used when a field is unlinked from `all`.
     *
     * @var array<string, list<string>>
     */
    public const CASCADE = [
        self::MOBILE => [self::MOBILE, self::TABLET, self::DESKTOP],
        self::TABLET => [self::TABLET, self::DESKTOP],
        self::DESKTOP => [self::DESKTOP],
        self::ULTRAWIDE => [self::ULTRAWIDE, self::DESKTOP],
    ];

    public static function mediaQuery(string $scope): string
    {
        return self::MEDIA_QUERIES[$scope] ?? '';
    }
}
