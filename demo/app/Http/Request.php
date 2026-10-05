<?php

declare(strict_types=1);

namespace Bookowl\Demo\Http;

/**
 * Request — bọc siêu toàn cục. Trong repo thật là Witals\Framework\Http\Request.
 */
final class Request
{
    private function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $body,
        public readonly array $headers,
        public readonly array $cookies,
        public readonly string $rawBody,
    ) {
    }

    public static function capture(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';
        $path = '/' . trim(rawurldecode($path), '/');

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $raw = '';
        $body = [];

        if ($method !== 'GET' && $method !== 'HEAD') {
            $raw = file_get_contents('php://input') ?: '';
            $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';

            if (str_contains($contentType, 'application/json')) {
                $decoded = json_decode($raw, true);
                $body = is_array($decoded) ? $decoded : [];
            } else {
                parse_str($raw, $body);
            }
        }

        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with((string) $key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr((string) $key, 5)));
                $headers[$name] = (string) $value;
            }
        }

        return new self($method, $path, $_GET, $body, $headers, $_COOKIE, $raw);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function str(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->input($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->input($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
        }

        return $value === null ? $default : (bool) $value;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    /** Yêu cầu partial swap — trả HTML fragment thay vì document */
    public function wantsFragment(): bool
    {
        return $this->header('x-bookowl-fragment') === '1';
    }

    /** Seller Center API bắt buộc header này (architecture.md §5.2) */
    public function isSellerApi(): bool
    {
        return $this->header('x-bookowl-api') === '1';
    }

    public function cookie(string $name, ?string $default = null): ?string
    {
        return $this->cookies[$name] ?? $default;
    }
}
