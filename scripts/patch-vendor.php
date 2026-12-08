<?php

declare(strict_types=1);

/**
 * Applies the minimal vendor fixes required by this local setup.
 *
 * Composer reinstalls vendor/ on every install/update, so the patches are
 * applied again from the post-install-cmd / post-update-cmd hooks declared in
 * composer.json. Each patch is idempotent.
 */

$root = dirname(__DIR__);
$patched = 0;
$skipped = 0;

$patch = static function (string $file, string $search, string $replace, string $label) use ($root, &$patched, &$skipped): void {
    $path = $root . '/' . $file;

    if (!is_file($path)) {
        fwrite(STDERR, "[patch-vendor] missing: {$file}\n");

        return;
    }

    $code = file_get_contents($path);
    if ($code === false) {
        fwrite(STDERR, "[patch-vendor] unreadable: {$file}\n");

        return;
    }

    if (str_contains($code, $label)) {
        $skipped++;

        return;
    }

    if (!str_contains($code, $search)) {
        fwrite(STDERR, "[patch-vendor] pattern not found in {$file}\n");

        return;
    }

    file_put_contents($path, str_replace($search, $replace, $code));
    $patched++;
    echo "[patch-vendor] patched {$file}\n";
};

// 1. prestoworld/wp-bridge forces DB_CONNECTION=mysql whenever wp-config.php
//    exists. Keep pgsql (or any explicitly configured driver).
$patch(
    'vendor/prestoworld/wp-bridge/src/BridgeServiceProvider.php',
    "            // Switch to MySQL when WordPress config is present\n            putenv('DB_CONNECTION=mysql');\n            \$_ENV['DB_CONNECTION'] = 'mysql';",
    "            // Switch to MySQL when WordPress config is present, unless an\n"
    . "            // explicit non-MySQL driver (e.g. pgsql) was configured in\n"
    . "            // wp-config.php or .env.\n"
    . "            \$connection = strtolower(trim((string) (\$wpConfig['DB_CONNECTION'] ?? (getenv('DB_CONNECTION') ?: ''))));\n"
    . "            if (\$connection === '' || in_array(\$connection, ['mysql', 'mariadb'], true)) {\n"
    . "                putenv('DB_CONNECTION=mysql');\n"
    . "                \$_ENV['DB_CONNECTION'] = 'mysql';\n"
    . "            }",
    'explicit non-MySQL driver',
);

// 2. wordpress-shim: PHP 8.4 deprecates implicitly nullable parameters. The
//    framework error handler turns the deprecations into boot failures.
$patch(
    'vendor/prestoworld/wordpress-shim/src/functions/wp-shims.php',
    'function media_handle_sideload(array $file_array, int $post_id = 0, string $desc = null): int|WP_Error {',
    'function media_handle_sideload(array $file_array, int $post_id = 0, ?string $desc = null): int|WP_Error {',
    '?string $desc = null',
);

$patch(
    'vendor/prestoworld/wordpress-shim/src/functions/wp-shims.php',
    'function get_home_url(int $blog_id = null, string $path = \'\', string|null $scheme = null): string {',
    'function get_home_url(?int $blog_id = null, string $path = \'\', string|null $scheme = null): string {',
    '?int $blog_id = null',
);

echo "[patch-vendor] done: {$patched} patched, {$skipped} already applied\n";
