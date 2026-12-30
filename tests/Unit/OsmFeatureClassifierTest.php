<?php

namespace Tests\Unit;

use App\Enums\OsmFeatureClassification;
use App\Services\Osm\OsmFeatureClassifier;
use App\Services\Osm\OsmRelevantTags;
use PHPUnit\Framework\TestCase;

class OsmFeatureClassifierTest extends TestCase
{
    public function test_classifier_maps_supported_highway_and_footway_combinations(): void
    {
        $this->assertSame(OsmFeatureClassification::Sidewalk, OsmFeatureClassifier::classify('footway', ['footway' => 'sidewalk']));
        $this->assertSame(OsmFeatureClassification::Crossing, OsmFeatureClassifier::classify('footway', ['footway' => 'crossing']));
        $this->assertSame(OsmFeatureClassification::Footway, OsmFeatureClassifier::classify('footway', []));
        $this->assertSame(OsmFeatureClassification::Footway, OsmFeatureClassifier::classify('footway', ['footway' => 'traffic_island']));
        $this->assertSame(OsmFeatureClassification::Pedestrian, OsmFeatureClassifier::classify('pedestrian', []));
        $this->assertSame(OsmFeatureClassification::Steps, OsmFeatureClassifier::classify('steps', []));
        $this->assertSame(OsmFeatureClassification::Path, OsmFeatureClassifier::classify('path', ['foot' => 'yes']));
        $this->assertSame(OsmFeatureClassification::Path, OsmFeatureClassifier::classify('PATH', ['foot' => ' DESIGNATED ']));
        $this->assertSame(OsmFeatureClassification::Path, OsmFeatureClassifier::classify('path', ['foot' => 'permissive']));
    }

    public function test_classifier_rejects_unsupported_combinations_and_does_not_infer_sidewalks_from_road_metadata(): void
    {
        $this->assertNull(OsmFeatureClassifier::classify('path', []));
        $this->assertNull(OsmFeatureClassifier::classify('path', ['foot' => 'no']));
        $this->assertNull(OsmFeatureClassifier::classify('path', ['foot' => 'private']));
        $this->assertNull(OsmFeatureClassifier::classify('residential', ['sidewalk' => 'both']));
        $this->assertSame(OsmFeatureClassification::Footway, OsmFeatureClassifier::classify('footway', ['sidewalk' => 'both', 'sidewalk:left' => 'yes']));
    }

    public function test_classification_styles_cover_all_values_without_safety_labels(): void
    {
        $styles = OsmFeatureClassification::styles();

        $this->assertSame(OsmFeatureClassification::values(), array_keys($styles));

        foreach ($styles as $style) {
            $this->assertNotSame('', $style['label']);
            $this->assertNotSame('', $style['description']);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $style['color']);
            $this->assertGreaterThan(0, $style['weight']);
            $this->assertTrue($style['dash_array'] === null || is_string($style['dash_array']));
            $this->assertStringNotContainsStringIgnoringCase('aman', $style['label']);
            $this->assertStringNotContainsStringIgnoringCase('ramah', $style['label']);
        }
    }

    public function test_relevant_tags_filter_returns_only_whitelisted_metadata(): void
    {
        $filtered = OsmRelevantTags::filter([
            'highway' => 'footway',
            'surface' => 'paving_stones',
            'sidewalk' => 'both',
            'wheelchair' => 'yes',
            'note' => 'tidak relevan untuk endpoint publik',
            'phone' => '+6200000',
        ]);

        $this->assertSame([
            'highway' => 'footway',
            'surface' => 'paving_stones',
            'wheelchair' => 'yes',
            'sidewalk' => 'both',
        ], $filtered);
        $this->assertSame([], OsmRelevantTags::filter(null));
    }
}
