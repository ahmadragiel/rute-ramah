<?php

namespace App\Services\Osm;

use App\Enums\OsmFeatureClassification;

class OsmFeatureClassifier
{
    /**
     * @param  array<string, mixed>  $tags
     */
    public static function classify(?string $highwayType, array $tags): ?OsmFeatureClassification
    {
        $highway = strtolower(trim((string) $highwayType));
        $footway = strtolower(trim((string) ($tags['footway'] ?? '')));
        $foot = strtolower(trim((string) ($tags['foot'] ?? '')));

        return match (true) {
            $highway === 'footway' && $footway === 'sidewalk' => OsmFeatureClassification::Sidewalk,
            $highway === 'footway' && $footway === 'crossing' => OsmFeatureClassification::Crossing,
            $highway === 'footway' => OsmFeatureClassification::Footway,
            $highway === 'pedestrian' => OsmFeatureClassification::Pedestrian,
            $highway === 'steps' => OsmFeatureClassification::Steps,
            $highway === 'path' && in_array($foot, ['yes', 'designated', 'permissive'], true) => OsmFeatureClassification::Path,
            default => null,
        };
    }
}
