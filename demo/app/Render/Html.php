<?php

declare(strict_types=1);

namespace Bookowl\Demo\Render;

/** Escape helper — dùng ở mọi view để tránh XSS */
final class Html
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string,mixed> $attrs */
    public static function attrs(array $attrs): string
    {
        $parts = [];

        foreach ($attrs as $name => $value) {
            if ($value === false || $value === null) {
                continue;
            }

            if ($value === true) {
                $parts[] = self::e($name);

                continue;
            }

            $parts[] = sprintf('%s="%s"', self::e($name), self::e((string) $value));
        }

        return $parts === [] ? '' : ' ' . implode(' ', $parts);
    }

    /** Ảnh bìa: demo dùng data URI gradient nên không cần file ngoài (CSP img-src 'self' data:) */
    public static function cover(int $seed, string $label = ''): string
    {
        $palette = [
            ['#f43f5e', '#fb7185'], ['#8b5cf6', '#a78bfa'], ['#0ea5e9', '#38bdf8'],
            ['#f59e0b', '#fbbf24'], ['#10b981', '#34d399'], ['#ec4899', '#f472b6'],
            ['#6366f1', '#818cf8'], ['#ef4444', '#f87171'], ['#14b8a6', '#2dd4bf'],
            ['#7c3aed', '#a78bfa'],
        ];

        [$from, $to] = $palette[abs($seed) % count($palette)];
        $initials = self::initials($label);
        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 160">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="%s"/><stop offset="1" stop-color="%s"/>'
            . '</linearGradient></defs>'
            . '<rect width="120" height="160" fill="url(#g)"/>'
            . '<text x="60" y="92" font-family="Georgia,serif" font-size="34" font-weight="700"'
            . ' fill="rgba(255,255,255,.95)" text-anchor="middle">%s</text>'
            . '<text x="60" y="116" font-family="system-ui,sans-serif" font-size="9"'
            . ' fill="rgba(255,255,255,.75)" text-anchor="middle">BOOKOWL</text>'
            . '</svg>',
            $from,
            $to,
            self::e($initials)
        );

        return 'data:image/svg+xml;base64,' . base64_encode((string) $svg);
    }

    public static function avatar(string $name, int $seed = 0): string
    {
        $palette = ['#f43f5e', '#8b5cf6', '#0ea5e9', '#10b981', '#f59e0b', '#6366f1'];
        $color = $palette[abs($seed) % count($palette)];
        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="32" fill="%s"/>'
            . '<text x="32" y="41" font-family="system-ui,sans-serif" font-size="24" font-weight="600"'
            . ' fill="#fff" text-anchor="middle">%s</text></svg>',
            $color,
            self::e(self::initials($name))
        );

        return 'data:image/svg+xml;base64,' . base64_encode((string) $svg);
    }

    private static function initials(string $label): string
    {
        $words = preg_split('/\s+/u', trim($label)) ?: [];
        $words = array_values(array_filter($words, static fn (string $w): bool => $w !== ''));

        if ($words === []) {
            return 'B';
        }

        if (count($words) === 1) {
            return mb_strtoupper(mb_substr($words[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[count($words) - 1], 0, 1));
    }
}
