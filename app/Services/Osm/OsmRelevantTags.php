<?php

namespace App\Services\Osm;

class OsmRelevantTags
{
    private const KEYS = [
        'name',
        'highway',
        'footway',
        'surface',
        'smoothness',
        'width',
        'est_width',
        'incline',
        'kerb',
        'wheelchair',
        'tactile_paving',
        'access',
        'foot',
        'sidewalk',
        'sidewalk:left',
        'sidewalk:right',
        'sidewalk:both',
        'crossing',
        'lit',
        'segregated',
        'step_count',
        'handrail',
        'ramp',
        'opening',
        'check_date',
        'survey:date',
    ];

    /**
     * @param  array<string, mixed>|null  $tags
     * @return array<string, string>
     */
    public static function filter(?array $tags): array
    {
        if ($tags === null) {
            return [];
        }

        $filtered = [];

        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $tags)) {
                continue;
            }

            $value = $tags[$key];

            if (is_bool($value)) {
                $value = $value ? 'yes' : 'no';
            }

            if (! is_scalar($value)) {
                continue;
            }

            $filtered[$key] = trim((string) $value);
        }

        return $filtered;
    }
}
