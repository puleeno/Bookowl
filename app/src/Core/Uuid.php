<?php

declare(strict_types=1);

namespace PrestoWorld\Core;

/**
 * UUID v4 / v5 helper.
 *
 * Dùng cho các bảng Social Feed: PK là UUID string thay vì số tự tăng,
 * id trả ra qua API/feed luôn là UUID, không lộ integer nội bộ.
 */
final class Uuid
{
    /** Namespace chuẩn RFC 4122 "URL", dùng cho v5 deterministic. */
    public const NS_URL = '6ba7b810-9dad-11d1-80b4-00c04fd430c8';

    private function __construct() {}

    /** UUID v4 ngẫu nhiên. */
    public static function v4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return self::format(bin2hex($bytes));
    }

    /**
     * UUID v5 deterministic theo (namespace, name).
     * Cùng input luôn cho cùng output — dùng để backfill id cho bản ghi cũ.
     */
    public static function v5(string $namespace, string $name): string
    {
        $hash = sha1(self::toBytes($namespace) . $name, true);
        $hash[6] = chr((ord($hash[6]) & 0x0f) | 0x40);
        $hash[8] = chr((ord($hash[8]) & 0x3f) | 0x80);

        return self::format(bin2hex($hash));
    }

    /** Kiểm tra chuỗi có đúng định dạng UUID (8-4-4-4-12 hex) không. */
    public static function is(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value) === 1;
    }

    private static function format(string $hex): string
    {
        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }

    private static function toBytes(string $uuid): string
    {
        $hex = str_replace('-', '', $uuid);
        if (strlen($hex) !== 32 || !ctype_xdigit($hex)) {
            throw new \InvalidArgumentException('UUID namespace phải có dạng 8-4-4-4-12.');
        }

        $bytes = hex2bin($hex);
        if ($bytes === false) {
            throw new \InvalidArgumentException('UUID namespace không hợp lệ.');
        }

        return $bytes;
    }
}
