<?php

namespace App\Enums;

enum BlesscomnCreationSource: string
{
    case MANUAL = 'manual';
    case SPLIT = 'split';

    public static function values(): array
    {
        return array_map(
            static fn (self $source) => $source->value,
            self::cases(),
        );
    }
}
