<?php

namespace App\Enums;

enum ReportCategory: string
{
    case BlockedSidewalk = 'blocked_sidewalk';
    case DamagedSurface = 'damaged_surface';
    case MissingRamp = 'missing_ramp';
    case DangerousCrossing = 'dangerous_crossing';
    case MissingTactilePaving = 'missing_tactile_paving';
    case Other = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::BlockedSidewalk => 'Trotoar terhalang',
            self::DamagedSurface => 'Permukaan jalur rusak',
            self::MissingRamp => 'Ramp tidak ada',
            self::DangerousCrossing => 'Penyeberangan berbahaya',
            self::MissingTactilePaving => 'Ubin pemandu tidak ada',
            self::Other => 'Kondisi lain',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::BlockedSidewalk => 'Ada penghalang di trotoar atau jalur pejalan kaki, misalnya kendaraan, gerobak, atau bangunan.',
            self::DamagedSurface => 'Permukaan trotoar berlubang, retak, tidak rata, atau rusak.',
            self::MissingRamp => 'Jalur tidak memiliki ramp atau pemotongan kerb yang memadai.',
            self::DangerousCrossing => 'Penyeberangan sulit atau berisiko dilalui, misalnya marka pudar atau kendaraan tidak berhenti.',
            self::MissingTactilePaving => 'Ubin pemandu atau penanda taktil tidak tersedia atau rusak.',
            self::Other => 'Kondisi lain yang perlu dilaporkan.',
        };
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $category): array => [
                'value' => $category->value,
                'label' => $category->label(),
                'description' => $category->description(),
            ],
            self::cases(),
        );
    }
}
