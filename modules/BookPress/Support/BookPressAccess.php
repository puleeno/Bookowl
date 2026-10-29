<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Support;

use PrestoWorld\AccessControl\AccessControlManager;
use Witals\Framework\Container\Container;

final class BookPressAccess
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function isRootUser(array $payload): bool
    {
        $subject = trim((string) ($payload['user_id'] ?? ''));
        $container = Container::getInstance();

        if ($subject === '' || $container === null || !$container->has(AccessControlManager::class)) {
            return false;
        }

        /** @var AccessControlManager $access */
        $access = $container->make(AccessControlManager::class);

        return $access->hasRole($subject, 'root');
    }
}
