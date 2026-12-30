<?php

namespace App\Enums;

enum SourceElementType: string
{
    case Node = 'node';
    case Way = 'way';
    case Relation = 'relation';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
