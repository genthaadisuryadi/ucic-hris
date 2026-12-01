<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_USER = 'super_user';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_USER => 'SUPER USER',
        };
    }
}