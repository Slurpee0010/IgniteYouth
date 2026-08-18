<?php

namespace App\Enums;

enum BlesscomnStatus: string
{
    case AKTIF = 'aktif';
    case KURANG_AKTIF = 'kurang_aktif';
    case TIDAK_AKTIF = 'tidak_aktif';
    case DIHAPUS = 'dihapus';

    public static function values(): array
    {
        return array_map(
            static fn (self $status) => $status->value,
            self::cases(),
        );
    }

    public static function selectableValues(): array
    {
        return array_values(array_filter(
            self::values(),
            static fn (string $value) => $value !== self::DIHAPUS->value,
        ));
    }
}
