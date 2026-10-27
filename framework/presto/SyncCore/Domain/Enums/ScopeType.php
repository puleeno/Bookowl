<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Domain\Enums;

enum ScopeType: string
{
    case GLOBAL = 'global';
    case ACCOUNT = 'account';

    public function label(): string
    {
        return match ($this) {
            self::GLOBAL => 'Toàn trang',
            self::ACCOUNT => 'Theo tài khoản',
        };
    }
}
