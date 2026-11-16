<?php

declare(strict_types=1);

/**
 * Global shim functions for the legacy action/filter API.
 *
 * `add_action` / `do_action` / `add_filter` / `apply_filters` are provided by
 * the Witals framework (framework/witals/src/Module/helpers.php) and route
 * through `HookInterface`. The read-side shims below were missing, so code
 * (and tests) calling `did_action()`, `has_action()`, `current_action()` or
 * `remove_all_actions()` died with "Call to undefined function".
 *
 * We implement them on top of `LegacyState` — the same state the
 * `LegacyHook` adapter writes to — instead of adding methods to
 * `HookInterface` (which would force every implementor to change).
 *
 * Loaded via composer `autoload.files`.
 */

use PrestoWorld\Core\Legacy\LegacyRegistry;
use PrestoWorld\Core\Legacy\LegacyState;

if (!function_exists('has_action')) {
    function has_action(string $hook): bool
    {
        return LegacyState::registry()->has($hook, null, LegacyRegistry::HOOK_ACTION) !== false;
    }
}

if (!function_exists('has_filter')) {
    function has_filter(string $hook): bool
    {
        return LegacyState::registry()->has($hook, null, LegacyRegistry::HOOK_FILTER) !== false;
    }
}

if (!function_exists('did_action')) {
    function did_action(string $hook): int
    {
        return LegacyState::invoker()->did($hook);
    }
}

if (!function_exists('current_action')) {
    function current_action(): ?string
    {
        return LegacyState::invoker()->current();
    }
}

if (!function_exists('current_filter')) {
    function current_filter(): ?string
    {
        return LegacyState::invoker()->current();
    }
}

if (!function_exists('doing_action')) {
    function doing_action(?string $hook = null): bool
    {
        return LegacyState::invoker()->doing($hook);
    }
}

if (!function_exists('doing_filter')) {
    function doing_filter(?string $hook = null): bool
    {
        return LegacyState::invoker()->doing($hook);
    }
}

if (!function_exists('remove_all_actions')) {
    function remove_all_actions(string $hook, int $priority = 0): bool
    {
        return LegacyState::registry()->removeAll(
            $hook,
            $priority > 0 ? $priority : null,
            LegacyRegistry::HOOK_ACTION,
        );
    }
}

if (!function_exists('remove_all_filters')) {
    function remove_all_filters(string $hook, int $priority = 0): bool
    {
        return LegacyState::registry()->removeAll(
            $hook,
            $priority > 0 ? $priority : null,
            LegacyRegistry::HOOK_FILTER,
        );
    }
}