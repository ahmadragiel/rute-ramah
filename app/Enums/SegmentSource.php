<?php

namespace App\Enums;

enum SegmentSource: string
{
    case Osm = 'osm';
    case Manual = 'manual';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
