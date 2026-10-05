<?php

declare(strict_types=1);

namespace Bookowl\Demo\Http;

/**
 * Router tối giản: hỗ trợ tham số dạng {slug}. Ưu tiên route đặc biệt (chứa
 * tham số) hơn route tĩnh — cùng hành vi với router ưu tiên module trong
 * specs/architecture.md §3.3 (①).
 */
final class Router
{
    /** @var list<array{method:string,segments:list<string>,handler:callable,name:string}> */
    private array $routes = [];

    public function get(string $path, callable $handler, string $name = ''): void
    {
        $this->add('GET', $path, $handler, $name);
    }

    public function post(string $path, callable $handler, string $name = ''): void
    {
        $this->add('POST', $path, $handler, $name);
    }

    public function patch(string $path, callable $handler, string $name = ''): void
    {
        $this->add('PATCH', $path, $handler, $name);
    }

    private function add(string $method, string $path, callable $handler, string $name): void
    {
        $this->routes[] = [
            'method' => $method,
            'segments' => self::segments($path),
            'handler' => $handler,
            'name' => $name !== '' ? $name : $method . ' ' . $path,
        ];
    }

    /**
     * @return array{handler:callable,params:array<string,string>}|null
     */
    public function match(string $method, string $path): ?array
    {
        $segments = self::segments($path);

        // Route có tham số được thử trước: /dau-gia/{slug} hơn /dau-gia
        $ordered = $this->routes;
        usort($ordered, static function (array $a, array $b): int {
            $aParam = count(array_filter($a['segments'], static fn (string $s): bool => str_starts_with($s, '{')));
            $bParam = count(array_filter($b['segments'], static fn (string $s): bool => str_starts_with($s, '{')));

            return $bParam <=> $aParam;
        });

        foreach ($ordered as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = self::compare($route['segments'], $segments);

            if ($params !== null) {
                return ['handler' => $route['handler'], 'params' => $params];
            }
        }

        return null;
    }

    public function hasPath(string $path): bool
    {
        $segments = self::segments($path);

        foreach ($this->routes as $route) {
            if (self::compare($route['segments'], $segments) !== null) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string,string>|null */
    private static function compare(array $pattern, array $actual): ?array
    {
        if (count($pattern) !== count($actual)) {
            return null;
        }

        $params = [];

        foreach ($pattern as $i => $segment) {
            if (str_starts_with($segment, '{') && str_ends_with($segment, '}')) {
                $name = substr($segment, 1, -1);
                $params[$name] = $actual[$i];

                continue;
            }

            if ($segment !== $actual[$i]) {
                return null;
            }
        }

        return $params;
    }

    /** @return list<string> */
    private static function segments(string $path): array
    {
        $trimmed = trim($path, '/');

        return $trimmed === '' ? [] : explode('/', $trimmed);
    }
}
