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
        foreach (['role', 'roles'] as $key) {
            $roles = $payload[$key] ?? [];
            if (is_string($roles)) {
                $roles = [$roles];
            }

            if (!is_array($roles)) {
                continue;
            }

            foreach ($roles as $role) {
                if (is_string($role) && strtolower($role) === 'root') {
                    return true;
                }
            }
        }

        return false;
    }
}
