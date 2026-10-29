<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Support;

final class BookPressAccess
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function isRootUser(array $payload): bool
    {
        $roles = $payload['roles'] ?? $payload['role'] ?? [];
        if (is_string($roles)) {
            $roles = [$roles];
        }

        return is_array($roles)
            && in_array('root', array_map(
                static fn (mixed $role): string => is_string($role) ? strtolower($role) : '',
                $roles,
            ), true);
    }
}
