<?php

declare(strict_types=1);

namespace Bookowl\Demo;

/**
 * Cấu hình runtime — mirror bảng biến môi trường trong specs/overview.md §9.
 * Demo đọc từ getenv() với fallback, không cần file .env để chạy.
 */
final class Config
{
    public const PW_PREFIX = 'pw_';
    public const BOW_PREFIX = 'bow_';

    public static function string(string $key, string $default): string
    {
        $value = getenv($key);

        return ($value === false || $value === '') ? $default : $value;
    }

    public static function int(string $key, int $default): int
    {
        $value = getenv($key);

        return ($value === false || $value === '') ? $default : (int) $value;
    }

    public static function float(string $key, float $default): float
    {
        $value = getenv($key);

        return ($value === false || $value === '') ? $default : (float) $value;
    }

    /** DB_CONNECTION — 'mysql' (chính) hoặc 'sqlite' (fallback) */
    public static function driver(): string
    {
        $driver = strtolower(self::string('DB_CONNECTION', 'mysql'));

        return in_array($driver, ['mysql', 'sqlite'], true) ? $driver : 'mysql';
    }

    public static function dbHost(): string
    {
        return self::string('DB_HOST', '127.0.0.1');
    }

    public static function dbPort(): int
    {
        return self::int('DB_PORT', 3306);
    }

    public static function dbName(): string
    {
        return self::string('DB_DATABASE', 'bookowl');
    }

    public static function dbUser(): string
    {
        return self::string('DB_USERNAME', 'root');
    }

    public static function dbPassword(): string
    {
        return self::string('DB_PASSWORD', '');
    }

    public static function dbCharset(): string
    {
        return self::string('DB_CHARSET', 'utf8mb4');
    }

    public static function sqlitePath(): string
    {
        return self::string('BOW_DB_PATH', dirname(__DIR__) . '/storage/bookowl.sqlite');
    }

    /** BOW_RENDER_DEFAULT_TIER — mặc định 'enhance' */
    public static function defaultTier(): string
    {
        $tier = self::string('BOW_RENDER_DEFAULT_TIER', 'enhance');

        return in_array($tier, ['ssr', 'enhance', 'island', 'live'], true) ? $tier : 'enhance';
    }

    /** BOW_AI_RULESET_VERSION — khoá cache engine rule/template */
    public static function rulesetVersion(): string
    {
        return self::string('BOW_AI_RULESET_VERSION', '1.0.0');
    }

    /** BOW_AI_MIN_CONFIDENCE — ngưỡng để auto-fill trường đơn nháp */
    public static function minConfidence(): float
    {
        return self::float('BOW_AI_MIN_CONFIDENCE', 0.65);
    }

    /** BOW_STREAM_POLL_INTERVAL — chu kỳ poll (ms) phía client */
    public static function pollInterval(): int
    {
        return self::int('BOW_STREAM_POLL_INTERVAL', 4000);
    }

    /** Ngưỡng chấp nhận của BookMatcher (architecture.md §4.3) */
    public const MATCH_ACCEPT = 0.72;
    public const MATCH_VAGUE = 0.55;

    /** Số dòng lịch sử đặt giá hiển thị */
    public const BID_HISTORY_LIMIT = 12;

    public static function minBidStepDefault(): int
    {
        return 10000;
    }
}
