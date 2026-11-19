<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Vietnamese-aware slug helper.
 *
 * Produces lowercase ASCII slugs: diacritics are stripped (đ → d), runs of
 * disallowed characters collapse to a single dash, leading/trailing dashes
 * are trimmed.
 *
 * The transliteration table is hardcoded on purpose — iconv's //TRANSLIT
 * output differs between platforms (macOS vs Linux), which would make the
 * same title produce different slugs depending on where it was generated.
 */
final class Slug
{
    /**
     * Convert arbitrary text to a clean ASCII slug.
     *
     * `Slug::make(Slug::make($s)) === Slug::make($s)` — safe to re-run on
     * already-normalized slugs (used by the data migration).
     */
    public static function make(string $text): string
    {
        $slug = mb_strtolower(trim($text), 'UTF-8');
        $slug = strtr($slug, self::map());
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);

        return trim($slug, '-');
    }

    /**
     * Deduplicate a slug against already-taken keys, appending -2, -3, …
     *
     * @param array<string, true> $used Taken slugs (modified in place).
     */
    public static function unique(string $slug, array &$used): string
    {
        $base = $slug;
        $n = 1;
        while (isset($used[$slug])) {
            $n++;
            $slug = $base . '-' . $n;
        }
        $used[$slug] = true;

        return $slug;
    }

    /**
     * Character map applied after mb_strtolower(), so only lowercase keys.
     *
     * @return array<string, string>
     */
    private static function map(): array
    {
        static $map = null;

        if ($map !== null) {
            return $map;
        }

        // Vietnamese (fully decomposed by hand — đ/Đ have no NFD form) plus
        // a few common Latin-1 extras so mixed-language titles stay readable.
        $groups = [
            'a' => 'àáảãạăằắẳẵặâầấẩẫậ',
            'e' => 'èéẻẽẹêềếểễệ',
            'i' => 'ìíỉĩị',
            'o' => 'òóỏõọôồốổỗộơờớởỡợö',
            'u' => 'ùúủũụưừứửữựü',
            'y' => 'ỳýỷỹỵÿ',
            'd' => 'đ',
            'c' => 'ç',
            'n' => 'ñ',
        ];

        $map = [];
        foreach ($groups as $ascii => $chars) {
            foreach (mb_str_split($chars, 1, 'UTF-8') as $char) {
                $map[$char] = $ascii;
            }
        }

        return $map;
    }
}
