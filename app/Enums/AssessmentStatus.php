<?php

namespace App\Enums;

enum AssessmentStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Outdated = 'outdated';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
