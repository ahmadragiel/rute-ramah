<?php

namespace App\Enums;

enum OsmFeatureClassification: string
{
    case Sidewalk = 'sidewalk';
    case Crossing = 'crossing';
    case Footway = 'footway';
    case Pedestrian = 'pedestrian';
    case Steps = 'steps';
    case Path = 'path';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Sidewalk => 'Trotoar',
            self::Crossing => 'Penyeberangan',
            self::Footway => 'Jalur pejalan kaki',
            self::Pedestrian => 'Area pedestrian',
            self::Steps => 'Tangga',
            self::Path => 'Path untuk pejalan kaki',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Sidewalk => 'Objek OSM dengan highway=footway dan footway=sidewalk.',
            self::Crossing => 'Objek OSM dengan highway=footway dan footway=crossing.',
            self::Footway => 'Objek OSM dengan highway=footway tanpa subtype sidewalk atau crossing.',
            self::Pedestrian => 'Objek OSM dengan highway=pedestrian.',
            self::Steps => 'Objek OSM dengan highway=steps.',
            self::Path => 'Objek OSM dengan highway=path dan foot=yes, designated, atau permissive.',
        };
    }

    /**
     * @return array{color: string, weight: int, dash_array: string|null}
     */
    public function style(): array
    {
        return match ($this) {
            self::Sidewalk => ['color' => '#123c35', 'weight' => 5, 'dash_array' => null],
            self::Crossing => ['color' => '#a63a20', 'weight' => 5, 'dash_array' => null],
            self::Footway => ['color' => '#4f625c', 'weight' => 4, 'dash_array' => null],
            self::Pedestrian => ['color' => '#123c35', 'weight' => 5, 'dash_array' => '10 6'],
            self::Steps => ['color' => '#a63a20', 'weight' => 5, 'dash_array' => '3 5'],
            self::Path => ['color' => '#4f625c', 'weight' => 4, 'dash_array' => '2 7'],
        };
    }

    /**
     * @return array<string, array{label: string, description: string, color: string, weight: int, dash_array: string|null}>
     */
    public static function styles(): array
    {
        $styles = [];

        foreach (self::cases() as $case) {
            $styles[$case->value] = [
                'label' => $case->label(),
                'description' => $case->description(),
                ...$case->style(),
            ];
        }

        return $styles;
    }
}
