<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN_PUSAT = 'admin_pusat';
    case ADMIN_WILAYAH = 'admin_wilayah';
    case OPERATOR_INPUT = 'operator_input';
    case VIEWER = 'viewer';

    public static function values(): array
    {
        return array_map(
            static fn (self $role) => $role->value,
            self::cases(),
        );
    }
}
