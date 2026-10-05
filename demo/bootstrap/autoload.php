<?php

declare(strict_types=1);

/**
 * Autoloader PSR-4 tối giản cho namespace Bookowl\Demo\ → demo/app/
 * Không dùng Composer để demo chạy được chỉ với PHP + PDO.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'Bookowl\\Demo\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});