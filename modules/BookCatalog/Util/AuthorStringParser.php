<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Util;

/**
 * Parse chuỗi tác giả có định dạng: "Tên (Vai trò), Tên2, Tên3 (Vai trò 3)"
 *
 * Ví dụ:
 *   "Đoàn Quỳnh (Chủ biên), Doãn Minh Cường, Nguyễn Khắc Minh, Phạm Đức Tài"
 *   → [
 *       ['name' => 'Đoàn Quỳnh', 'role' => 'Chủ biên'],
 *       ['name' => 'Doãn Minh Cường', 'role' => 'tác giả'],
 *       ['name' => 'Nguyễn Khắc Minh', 'role' => 'tác giả'],
 *       ['name' => 'Phạm Đức Tài', 'role' => 'tác giả'],
 *     ]
 */
final class AuthorStringParser
{
    public const DEFAULT_ROLE = 'tác giả';

    /**
     * Parse chuỗi tác giả thành mảng các phần tử có name và role.
     */
    public static function parse(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $parts = self::splitByComma($raw);
        $authors = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            $role = self::DEFAULT_ROLE;
            $name = $part;

            // Kiểm tra có role trong ngoặc đơn không: "Tên (Role)"
            if (preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/u', $part, $m)) {
                $name = trim($m[1]);
                $role = trim($m[2]);
            }

            if ($name === '') {
                continue;
            }

            $authors[] = [
                'name' => $name,
                'role' => $role,
            ];
        }

        return $authors;
    }

    /**
     * Tách chuỗi theo dấu phẩy, nhưng không tách nếu phẩy nằm trong ngoặc đơn.
     */
    private static function splitByComma(string $raw): array
    {
        $parts = [];
        $current = '';
        $depth = 0;
        $len = mb_strlen($raw);

        for ($i = 0; $i < $len; $i++) {
            $char = mb_substr($raw, $i, 1);

            if ($char === '(') {
                $depth++;
                $current .= $char;
            } elseif ($char === ')') {
                $depth = max(0, $depth - 1);
                $current .= $char;
            } elseif ($char === ',' && $depth === 0) {
                $parts[] = $current;
                $current = '';
            } else {
                $current .= $char;
            }
        }

        if ($current !== '') {
            $parts[] = $current;
        }

        return $parts;
    }
}
