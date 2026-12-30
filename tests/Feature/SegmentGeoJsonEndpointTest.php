<?php

namespace Tests\Feature;

use App\Enums\AssessmentStatus;
use App\Enums\OsmFeatureClassification;
use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use App\Enums\SegmentSource;
use App\Enums\SourceElementType;
use App\Models\AccessibilityReport;
use App\Models\PedestrianSegment;
use App\Models\SegmentAssessment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SegmentGeoJsonEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_valid_empty_feature_collection(): void
    {
        $response = $this->get('/api/segments');

        $response->assertOk();
        $this->assertStringContainsString('application/geo+json', (string) $response->headers->get('Content-Type'));
        $response->assertJsonPath('type', 'FeatureCollection');
        $response->assertJsonPath('features', []);
        $response->assertJsonPath('meta.count', 0);
        $response->assertJsonPath('meta.source', 'OpenStreetMap');
        $response->assertJsonPath('meta.license', 'ODbL 1.0');
        $response->assertJsonPath('meta.copyright_url', 'https://www.openstreetmap.org/copyright');
        $response->assertJsonPath('meta.disclaimer', 'Data komunitas OpenStreetMap belum diverifikasi RuteRamah dan bukan penilaian aksesibilitas.');
    }

    public function test_endpoint_returns_only_active_osm_segments_with_safe_public_properties(): void
    {
        $segment = $this->makeSegment([
            'source_id' => '7001',
            'name' => 'Trotoar Melati',
            'highway_type' => 'footway',
            'feature_classification' => OsmFeatureClassification::Sidewalk,
            'source_tags' => [
                'highway' => 'footway',
                'footway' => 'sidewalk',
                'name' => 'Trotoar Melati',
                'surface' => 'paving_stones',
                'wheelchair' => 'yes',
                'sidewalk' => 'both',
                'note' => 'catatan internal tidak relevan',
                'phone' => '+6200000000',
            ],
            'source_updated_at' => now()->subDay()->startOfSecond(),
            'last_synced_at' => now()->startOfSecond(),
        ]);

        $manual = $this->makeSegment([
            'source' => SegmentSource::Manual,
            'source_type' => null,
            'source_id' => null,
            'name' => 'Segmen manual',
        ]);
        $inactive = $this->makeSegment([
            'source_id' => '7002',
            'is_active' => false,
        ]);
        $deleted = $this->makeSegment([
            'source_id' => '7003',
        ]);
        $deleted->delete();
        $withoutClassification = $this->makeSegment([
            'source_id' => '7004',
            'feature_classification' => null,
        ]);

        SegmentAssessment::create([
            'pedestrian_segment_id' => $segment->id,
            'source' => 'field_survey',
            'observed_at' => now()->subDay(),
            'status' => AssessmentStatus::Pending,
            'notes' => 'catatan penilaian privat',
        ]);
        AccessibilityReport::create([
            'pedestrian_segment_id' => $segment->id,
            'category' => ReportCategory::BlockedSidewalk,
            'description' => 'laporan masyarakat privat',
            'observed_at' => now()->subDay(),
            'status' => ReportStatus::Pending,
        ]);

        $response = $this->get('/api/segments');

        $response->assertOk();
        $response->assertJsonPath('type', 'FeatureCollection');
        $response->assertJsonCount(1, 'features');
        $response->assertJsonPath('meta.count', 1);

        $feature = $response->json('features.0');
        $this->assertSame('Feature', $feature['type']);
        $this->assertSame($segment->id, $feature['id']);
        $this->assertSame('LineString', $feature['geometry']['type']);
        $this->assertSame([
            [106.8170, -6.4050],
            [106.8180, -6.4060],
        ], $feature['geometry']['coordinates']);
        $this->assertSame('osm', $feature['properties']['source']);
        $this->assertSame('way', $feature['properties']['source_type']);
        $this->assertSame('7001', $feature['properties']['source_id']);
        $this->assertSame('https://www.openstreetmap.org/way/7001', $feature['properties']['source_url']);
        $this->assertSame('Trotoar Melati', $feature['properties']['name']);
        $this->assertSame('footway', $feature['properties']['highway_type']);
        $this->assertSame('sidewalk', $feature['properties']['classification']);
        $this->assertSame('Trotoar', $feature['properties']['classification_label']);
        $this->assertSame('osm_unverified', $feature['properties']['data_status']);
        $this->assertSame([
            'name' => 'Trotoar Melati',
            'highway' => 'footway',
            'footway' => 'sidewalk',
            'surface' => 'paving_stones',
            'wheelchair' => 'yes',
            'sidewalk' => 'both',
        ], $feature['properties']['tags']);
        $this->assertArrayNotHasKey('note', $feature['properties']['tags']);
        $this->assertArrayNotHasKey('phone', $feature['properties']['tags']);
        $this->assertArrayNotHasKey('assessments', $feature['properties']);
        $this->assertArrayNotHasKey('reports', $feature['properties']);

        $content = $response->getContent();
        $this->assertStringNotContainsString('catatan penilaian privat', $content);
        $this->assertStringNotContainsString('laporan masyarakat privat', $content);
        $this->assertStringNotContainsString('catatan internal tidak relevan', $content);
        $this->assertStringNotContainsString('+6200000000', $content);
        $this->assertStringNotContainsString('Segmen manual', $content);
        $this->assertStringNotContainsString('"source_id":"7002"', $content);
        $this->assertStringNotContainsString('"source_id":"7003"', $content);
        $this->assertStringNotContainsString('"source_id":"7004"', $content);
    }

    public function test_endpoint_skips_segments_whose_geometry_is_not_a_linestring(): void
    {
        $this->makeSegment(['source_id' => '7051']);
        $this->makeSegment([
            'source_id' => '7052',
            'geometry_geojson' => [
                'type' => 'Point',
                'coordinates' => [106.8170, -6.4050],
            ],
        ]);

        $response = $this->get('/api/segments');

        $response->assertOk();
        $response->assertJsonCount(1, 'features');
        $response->assertJsonPath('features.0.properties.source_id', '7051');
        $response->assertJsonPath('meta.count', 1);
    }

    public function test_endpoint_filters_by_one_or_more_classifications_and_rejects_unknown_values(): void
    {
        $this->makeSegment(['source_id' => '8001', 'feature_classification' => OsmFeatureClassification::Sidewalk]);
        $this->makeSegment(['source_id' => '8002', 'feature_classification' => OsmFeatureClassification::Crossing]);
        $this->makeSegment(['source_id' => '8003', 'feature_classification' => OsmFeatureClassification::Steps]);

        $this->get('/api/segments?classification=sidewalk')
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.classification', 'sidewalk');

        $this->get('/api/segments?classification=sidewalk,steps')
            ->assertOk()
            ->assertJsonCount(2, 'features');

        $this->get('/api/segments?classification=Sidewalk')
            ->assertOk()
            ->assertJsonCount(1, 'features');

        $this->get('/api/segments?classification=unknown')
            ->assertStatus(422)
            ->assertJsonPath('error.message', 'Klasifikasi tidak dikenal: unknown.');

        $this->get('/api/segments?classification='.urlencode(','))
            ->assertStatus(422);

        $this->get('/api/segments?classification[]=sidewalk')
            ->assertStatus(422);
    }

    public function test_endpoint_filters_by_bbox_and_validates_bbox_input(): void
    {
        $inside = $this->makeSegment([
            'source_id' => '8101',
            'geometry_geojson' => [
                'type' => 'LineString',
                'coordinates' => [[106.8170, -6.4050], [106.8180, -6.4060]],
            ],
            'bbox_min_lng' => 106.8170,
            'bbox_min_lat' => -6.4060,
            'bbox_max_lng' => 106.8180,
            'bbox_max_lat' => -6.4050,
        ]);
        $outside = $this->makeSegment([
            'source_id' => '8102',
            'geometry_geojson' => [
                'type' => 'LineString',
                'coordinates' => [[106.9000, -6.3900], [106.9010, -6.3910]],
            ],
            'bbox_min_lng' => 106.9000,
            'bbox_min_lat' => -6.3910,
            'bbox_max_lng' => 106.9010,
            'bbox_max_lat' => -6.3900,
        ]);

        $response = $this->get('/api/segments?bbox=106.81,-6.41,106.83,-6.40');

        $response->assertOk();
        $response->assertJsonCount(1, 'features');
        $response->assertJsonPath('features.0.properties.source_id', $inside->source_id);
        $response->assertJsonPath('features.0.properties.source_id', '8101');
        $this->assertEquals([106.81, -6.41, 106.83, -6.40], $response->json('meta.bbox'));
        $this->assertNotSame($outside->source_id, $response->json('features.0.properties.source_id'));

        $invalidBboxes = [
            'bbox=1,2,3',
            'bbox=abc,2,3,4',
            'bbox=181,0,182,1',
            'bbox=10,91,11,92',
            'bbox=10,20,5,6',
            'bbox=10,20,10,30',
            'bbox[]=1,2,3,4',
        ];

        foreach ($invalidBboxes as $query) {
            $this->get('/api/segments?'.$query)
                ->assertStatus(422)
                ->assertJsonStructure(['error' => ['message']]);
        }
    }

    public function test_endpoint_enforces_default_and_maximum_limits_and_rejects_invalid_limits(): void
    {
        config()->set('osm.endpoint.default_limit', 2);
        config()->set('osm.endpoint.max_limit', 3);

        foreach (range(1, 5) as $index) {
            $this->makeSegment(['source_id' => (string) (8200 + $index)]);
        }

        $this->get('/api/segments')
            ->assertOk()
            ->assertJsonCount(2, 'features')
            ->assertJsonPath('meta.limit', 2)
            ->assertJsonPath('meta.max_limit', 3);

        $this->get('/api/segments?limit=3')
            ->assertOk()
            ->assertJsonCount(3, 'features')
            ->assertJsonPath('meta.limit', 3);

        $this->get('/api/segments?limit=99')
            ->assertOk()
            ->assertJsonCount(3, 'features')
            ->assertJsonPath('meta.limit', 3);

        foreach (['limit=0', 'limit=-1', 'limit=abc', 'limit[]=1'] as $query) {
            $this->get('/api/segments?'.$query)
                ->assertStatus(422)
                ->assertJsonStructure(['error' => ['message']]);
        }
    }

    public function test_endpoint_returns_safe_error_when_database_fails(): void
    {
        Log::spy();

        Schema::rename('pedestrian_segments', 'pedestrian_segments_broken');

        try {
            $response = $this->get('/api/segments');

            $response->assertStatus(503);
            $response->assertJsonPath('error.message', 'Data jalur belum dapat dimuat saat ini. Coba lagi beberapa saat lagi.');
            $this->assertStringNotContainsString('pedestrian_segments', $response->getContent());
            $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
            Log::shouldHaveReceived('error')->atLeast()->once();
        } finally {
            Schema::rename('pedestrian_segments_broken', 'pedestrian_segments');
        }
    }

    public function test_endpoint_route_is_named_and_read_only(): void
    {
        $this->assertSame(url('/api/segments'), route('api.segments.index'));

        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->{$method}('/api/segments')->assertStatus(405);
        }
    }

    private function makeSegment(array $overrides = []): PedestrianSegment
    {
        return PedestrianSegment::create(array_merge([
            'source' => SegmentSource::Osm,
            'source_type' => SourceElementType::Way,
            'source_id' => (string) random_int(10000, 99999),
            'name' => 'Segmen uji',
            'highway_type' => 'footway',
            'feature_classification' => OsmFeatureClassification::Footway,
            'geometry_geojson' => [
                'type' => 'LineString',
                'coordinates' => [[106.8170, -6.4050], [106.8180, -6.4060]],
            ],
            'bbox_min_lng' => 106.8170,
            'bbox_min_lat' => -6.4060,
            'bbox_max_lng' => 106.8180,
            'bbox_max_lat' => -6.4050,
            'source_tags' => ['highway' => 'footway', 'surface' => 'concrete'],
            'source_updated_at' => now()->subDay(),
            'last_synced_at' => now(),
            'is_active' => true,
        ], $overrides));
    }
}
