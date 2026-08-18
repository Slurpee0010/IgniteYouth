<?php

namespace App\Enums;

enum JenisBuku: string
{
    case PEMURIDAN_RESMI_GKKD = 'Pemuridan Resmi GKKD';
    case BUKU_LAINNYA = 'Buku Lainnya';

    public static function values(): array
    {
        return array_map(
            static fn (self $jenis) => $jenis->value,
            self::cases(),
        );
    }
}
