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
use App\Services\Osm\OsmImporter;
use App\Services\Osm\OsmImportFileException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OsmImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var list<string>
     */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        foreach ($this->temporaryFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_imports_repository_fixture_into_database_with_all_classifications(): void
    {
        $fixture = file_get_contents(base_path('tests/Fixtures/osm/depok-pilot-sample.json'));
        $this->assertIsString($fixture);

        $path = $this->writeImportFile('fixture-'.bin2hex(random_bytes(4)).'.json', $fixture);
        $result = app(OsmImporter::class)->import($path);

        $this->assertSame(6, $result->total);
        $this->assertSame(6, $result->imported);
        $this->assertSame(0, $result->updated);
        $this->assertSame(0, $result->skipped);
        $this->assertSame(0, $result->failed);
        $this->assertDatabaseCount('pedestrian_segments', 6);

        $classifications = PedestrianSegment::query()
            ->orderBy('source_id')
            ->pluck('feature_classification')
            ->map(fn (OsmFeatureClassification $classification): string => $classification->value)
            ->all();

        $this->assertSame([
            'sidewalk',
            'crossing',
            'footway',
            'pedestrian',
            'steps',
            'path',
        ], $classifications);

        $segment = PedestrianSegment::query()->where('source_id', '900001')->firstOrFail();

        $this->assertSame(SegmentSource::Osm, $segment->source);
        $this->assertSame(SourceElementType::Way, $segment->source_type);
        $this->assertSame('Trotoar Uji A', $segment->name);
        $this->assertSame('footway', $segment->highway_type);
        $this->assertSame(OsmFeatureClassification::Sidewalk, $segment->feature_classification);
        $this->assertSame('LineString', $segment->geometry_geojson['type']);
        $this->assertSame([
            [106.8170, -6.4050],
            [106.8175, -6.4055],
            [106.8180, -6.4060],
        ], $segment->geometry_geojson['coordinates']);
        $this->assertSame([
            'highway' => 'footway',
            'footway' => 'sidewalk',
            'name' => 'Trotoar Uji A',
            'surface' => 'paving_stones',
            'width' => '1.8',
        ], $segment->source_tags);
        $this->assertSame('2026-12-01T08:00:00+00:00', $segment->source_updated_at->toIso8601String());
        $this->assertNotNull($segment->last_synced_at);
        $this->assertSame('-6.4060000', $segment->bbox_min_lat);
        $this->assertSame('106.8180000', $segment->bbox_max_lng);
    }

    public function test_valid_import_skips_unsupported_invalid_and_duplicate_elements_with_reasons(): void
    {
        $elements = [
            $this->way(101, ['footway' => 'sidewalk', 'name' => 'Trotoar', 'surface' => 'paving_stones', 'note' => 'tag tambahan']),
            $this->way(102, ['footway' => 'crossing', 'crossing' => 'zebra']),
            $this->way(103, ['sidewalk' => 'both']),
            $this->way(104, ['highway' => 'pedestrian']),
            $this->way(105, ['highway' => 'steps', 'step_count' => '8']),
            $this->way(106, ['highway' => 'path', 'foot' => 'designated']),
            $this->way(107, ['highway' => 'path', 'foot' => 'yes']),
            $this->way(108, ['highway' => 'path', 'foot' => 'permissive']),
            $this->way(109, ['highway' => 'path', 'foot' => 'no']),
            $this->way(110, ['highway' => 'residential', 'sidewalk' => 'both']),
            [
                'type' => 'node',
                'id' => 111,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => [['lat' => -6.4050, 'lon' => 106.8170]],
            ],
            $this->way(101, ['footway' => 'sidewalk', 'name' => 'Duplikat']),
            [
                'type' => 'way',
                'id' => 112,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
            ],
        ];

        $path = $this->writeImportFile('mixed-'.bin2hex(random_bytes(4)).'.json', $this->payload($elements));
        $result = app(OsmImporter::class)->import($path);

        $this->assertSame(13, $result->total);
        $this->assertSame(8, $result->imported);
        $this->assertSame(0, $result->updated);
        $this->assertSame(5, $result->skipped);
        $this->assertSame(0, $result->failed);
        $this->assertDatabaseCount('pedestrian_segments', 8);

        $this->assertSame([9, 10, 11, 12, 13], array_column($result->issues, 'index'));
        $this->assertStringContainsString('tidak termasuk cakupan impor', $result->issues[0]['reason']);
        $this->assertStringContainsString('tidak termasuk cakupan impor', $result->issues[1]['reason']);
        $this->assertStringContainsString('hanya menerima way', $result->issues[2]['reason']);
        $this->assertStringContainsString('duplikat', $result->issues[3]['reason']);
        $this->assertStringContainsString('minimal dua titik', $result->issues[4]['reason']);

        $sidewalk = PedestrianSegment::query()->where('source_id', '101')->firstOrFail();
        $this->assertSame(OsmFeatureClassification::Sidewalk, $sidewalk->feature_classification);
        $this->assertSame('tag tambahan', $sidewalk->source_tags['note']);
        $this->assertSame('paving_stones', $sidewalk->source_tags['surface']);
        $this->assertSame('Trotoar', $sidewalk->name);

        $footway = PedestrianSegment::query()->where('source_id', '103')->firstOrFail();
        $this->assertSame(OsmFeatureClassification::Footway, $footway->feature_classification);
        $this->assertSame('both', $footway->source_tags['sidewalk']);
        $this->assertDatabaseMissing('pedestrian_segments', ['source_id' => '110']);
        $this->assertDatabaseMissing('pedestrian_segments', ['source_id' => '109']);
        $this->assertDatabaseMissing('pedestrian_segments', ['source_id' => '111']);
        $this->assertDatabaseMissing('pedestrian_segments', ['source_id' => '112']);
    }

    public function test_reimport_is_idempotent_and_updates_geometry_tags_and_timestamp(): void
    {
        Carbon::setTestNow('2026-12-30 10:00:00');

        $path = $this->writeImportFile('update-'.bin2hex(random_bytes(4)).'.json', $this->payload([
            $this->way(201, ['footway' => 'sidewalk', 'name' => 'Lama', 'surface' => 'paving_stones'], [
                ['lat' => -6.4050, 'lon' => 106.8170],
                ['lat' => -6.4055, 'lon' => 106.8175],
            ], '2026-12-01T08:00:00Z'),
        ]));

        $result = app(OsmImporter::class)->import($path);
        $this->assertSame(1, $result->imported);

        $segment = PedestrianSegment::query()->where('source_id', '201')->firstOrFail();
        $originalId = $segment->id;
        $firstSyncedAt = $segment->last_synced_at;

        Carbon::setTestNow('2026-12-30 11:00:00');
        $sameResult = app(OsmImporter::class)->import($path);

        $this->assertSame(0, $sameResult->imported);
        $this->assertSame(1, $sameResult->updated);
        $this->assertSame(0, $sameResult->skipped);
        $this->assertSame(0, $sameResult->failed);
        $this->assertDatabaseCount('pedestrian_segments', 1);
        $this->assertSame($originalId, $segment->fresh()->id);
        $this->assertTrue($segment->fresh()->last_synced_at->greaterThan($firstSyncedAt));

        $this->writeImportFile(basename($path), $this->payload([
            $this->way(201, ['footway' => 'crossing', 'crossing' => 'zebra', 'name' => 'Baru', 'surface' => 'asphalt'], [
                ['lat' => -6.4100, 'lon' => 106.8200],
                ['lat' => -6.4105, 'lon' => 106.8205],
                ['lat' => -6.4110, 'lon' => 106.8210],
            ], '2026-12-10T08:00:00Z'),
        ]));

        Carbon::setTestNow('2026-12-30 12:00:00');
        $updateResult = app(OsmImporter::class)->import($path);

        $this->assertSame(0, $updateResult->imported);
        $this->assertSame(1, $updateResult->updated);
        $this->assertDatabaseCount('pedestrian_segments', 1);

        $updated = $segment->fresh();
        $this->assertSame($originalId, $updated->id);
        $this->assertSame(OsmFeatureClassification::Crossing, $updated->feature_classification);
        $this->assertSame('Baru', $updated->name);
        $this->assertSame('asphalt', $updated->source_tags['surface']);
        $this->assertSame('zebra', $updated->source_tags['crossing']);
        $this->assertSame([
            [106.8200, -6.4100],
            [106.8205, -6.4105],
            [106.8210, -6.4110],
        ], $updated->geometry_geojson['coordinates']);
        $this->assertSame('-6.4110000', $updated->bbox_min_lat);
        $this->assertSame('106.8210000', $updated->bbox_max_lng);
        $this->assertSame('2026-12-10T08:00:00+00:00', $updated->source_updated_at->toIso8601String());
        $this->assertSame('2026-12-30T12:00:00+00:00', $updated->last_synced_at->toIso8601String());

        $this->writeImportFile(basename($path), $this->payload([
            $this->way(201, ['footway' => 'sidewalk', 'name' => 'Lebih Lama'], [
                ['lat' => -6.4200, 'lon' => 106.8300],
                ['lat' => -6.4205, 'lon' => 106.8305],
            ], '2026-11-01T08:00:00Z'),
        ]));

        $staleResult = app(OsmImporter::class)->import($path);

        $this->assertSame(0, $staleResult->updated);
        $this->assertSame(1, $staleResult->skipped);
        $this->assertStringContainsString('lebih lama', $staleResult->issues[0]['reason']);
        $this->assertSame('Baru', $segment->fresh()->name);
        $this->assertSame('2026-12-10T08:00:00+00:00', $segment->fresh()->source_updated_at->toIso8601String());

        $forceResult = app(OsmImporter::class)->import($path, force: true);

        $this->assertSame(1, $forceResult->updated);
        $this->assertSame(0, $forceResult->skipped);
        $this->assertSame('Lebih Lama', $segment->fresh()->name);
        $this->assertSame('2026-11-01T08:00:00+00:00', $segment->fresh()->source_updated_at->toIso8601String());
    }

    public function test_reimport_preserves_manual_deactivation_until_force_is_used(): void
    {
        $path = $this->writeImportFile('active-'.bin2hex(random_bytes(4)).'.json', $this->payload([
            $this->way(251, ['footway' => 'sidewalk', 'name' => 'Trotoar nonaktif']),
        ]));

        app(OsmImporter::class)->import($path);
        $segment = PedestrianSegment::query()->where('source_id', '251')->firstOrFail();
        $segment->update(['is_active' => false]);

        $normalResult = app(OsmImporter::class)->import($path);

        $this->assertSame(1, $normalResult->updated);
        $this->assertFalse($segment->fresh()->is_active);

        $forceResult = app(OsmImporter::class)->import($path, force: true);

        $this->assertSame(1, $forceResult->updated);
        $this->assertTrue($segment->fresh()->is_active);
    }

    public function test_reimport_preserves_assessments_reports_and_manual_segments(): void
    {
        $path = $this->writeImportFile('preserve-'.bin2hex(random_bytes(4)).'.json', $this->payload([
            $this->way(301, ['footway' => 'sidewalk', 'name' => 'Awal'], [
                ['lat' => -6.4050, 'lon' => 106.8170],
                ['lat' => -6.4055, 'lon' => 106.8175],
            ]),
        ]));

        app(OsmImporter::class)->import($path);
        $segment = PedestrianSegment::query()->where('source_id', '301')->firstOrFail();

        $assessment = SegmentAssessment::create([
            'pedestrian_segment_id' => $segment->id,
            'source' => 'field_survey',
            'observed_at' => now()->subDay(),
            'status' => AssessmentStatus::Pending,
            'notes' => 'Catatan penilaian yang harus dipertahankan.',
        ]);
        $report = AccessibilityReport::create([
            'pedestrian_segment_id' => $segment->id,
            'category' => ReportCategory::BlockedSidewalk,
            'description' => 'Laporan masyarakat yang harus dipertahankan.',
            'observed_at' => now()->subDay(),
            'status' => ReportStatus::Pending,
        ]);
        $manual = PedestrianSegment::create([
            'source' => SegmentSource::Manual,
            'source_type' => SourceElementType::Way,
            'source_id' => '301',
            'name' => 'Segmen manual',
            'highway_type' => 'footway',
            'geometry_geojson' => [
                'type' => 'LineString',
                'coordinates' => [[106.9000, -6.4000], [106.9010, -6.4010]],
            ],
            'source_tags' => ['highway' => 'footway', 'catatan' => 'manual'],
            'is_active' => true,
        ]);

        $this->writeImportFile(basename($path), $this->payload([
            $this->way(301, ['footway' => 'crossing', 'name' => 'Diperbarui'], [
                ['lat' => -6.4060, 'lon' => 106.8180],
                ['lat' => -6.4065, 'lon' => 106.8185],
            ], '2026-12-20T08:00:00Z'),
        ]));

        $result = app(OsmImporter::class)->import($path);

        $this->assertSame(1, $result->updated);
        $this->assertDatabaseCount('pedestrian_segments', 2);
        $this->assertDatabaseCount('segment_assessments', 1);
        $this->assertDatabaseCount('accessibility_reports', 1);

        $updatedSegment = $segment->fresh();
        $this->assertSame('Diperbarui', $updatedSegment->name);
        $this->assertSame(1, $updatedSegment->assessments()->count());
        $this->assertSame(1, $updatedSegment->accessibilityReports()->count());
        $this->assertSame($assessment->id, $updatedSegment->assessments()->firstOrFail()->id);
        $this->assertSame($report->id, $updatedSegment->accessibilityReports()->firstOrFail()->id);
        $this->assertSame('Catatan penilaian yang harus dipertahankan.', $assessment->fresh()->notes);
        $this->assertSame('Laporan masyarakat yang harus dipertahankan.', $report->fresh()->description);

        $freshManual = $manual->fresh();
        $this->assertSame('Segmen manual', $freshManual->name);
        $this->assertSame(['highway' => 'footway', 'catatan' => 'manual'], $freshManual->source_tags);
        $this->assertSame([
            [106.9000, -6.4000],
            [106.9010, -6.4010],
        ], $freshManual->geometry_geojson['coordinates']);
    }

    public function test_soft_deleted_osm_segment_is_skipped_unless_force_is_used(): void
    {
        $path = $this->writeImportFile('restore-'.bin2hex(random_bytes(4)).'.json', $this->payload([
            $this->way(401, ['name' => 'Akan dihapus']),
        ]));

        app(OsmImporter::class)->import($path);
        $segment = PedestrianSegment::query()->where('source_id', '401')->firstOrFail();
        $segment->delete();
        $this->assertSoftDeleted('pedestrian_segments', ['id' => $segment->id]);

        $skipped = app(OsmImporter::class)->import($path);

        $this->assertSame(0, $skipped->updated);
        $this->assertSame(1, $skipped->skipped);
        $this->assertStringContainsString('pernah dihapus', $skipped->issues[0]['reason']);
        $this->assertSoftDeleted('pedestrian_segments', ['id' => $segment->id]);

        $restored = app(OsmImporter::class)->import($path, force: true);

        $this->assertSame(1, $restored->updated);
        $this->assertSame(0, $restored->skipped);
        $this->assertDatabaseCount('pedestrian_segments', 1);
        $this->assertNotNull(PedestrianSegment::find($segment->id));
        $this->assertNull($segment->fresh()->deleted_at);
        $this->assertTrue($segment->fresh()->is_active);
    }

    public function test_dry_run_limit_and_command_summary_do_not_write_unexpected_rows(): void
    {
        $path = $this->writeImportFile('dry-run-'.bin2hex(random_bytes(4)).'.json', $this->payload([
            $this->way(501),
            $this->way(502),
            $this->way(503),
        ]));

        $dryResult = app(OsmImporter::class)->import($path, dryRun: true, limit: 2);

        $this->assertSame(2, $dryResult->total);
        $this->assertSame(2, $dryResult->imported);
        $this->assertDatabaseCount('pedestrian_segments', 0);

        $this->artisan('osm:import', [
            'path' => $path,
            '--dry-run' => true,
            '--limit' => '1',
        ])
            ->expectsOutputToContain('Mode simulasi (--dry-run): database tidak diubah.')
            ->expectsOutputToContain('Elemen diproses: 1')
            ->expectsOutputToContain('imported')
            ->assertExitCode(0);

        $this->assertDatabaseCount('pedestrian_segments', 0);

        $this->artisan('osm:import', [
            'path' => $path,
            '--limit' => '2',
        ])
            ->expectsOutputToContain('Elemen diproses: 2')
            ->assertExitCode(0);

        $this->assertDatabaseCount('pedestrian_segments', 2);

        $rerunDry = app(OsmImporter::class)->import($path, dryRun: true);

        $this->assertSame(1, $rerunDry->imported);
        $this->assertSame(2, $rerunDry->updated);
        $this->assertSame(0, $rerunDry->skipped);
        $this->assertDatabaseCount('pedestrian_segments', 2);

        $this->artisan('osm:import', [
            'path' => $path,
            '--limit' => '0',
        ])
            ->expectsOutputToContain('Opsi --limit harus berupa bilangan bulat positif.')
            ->assertExitCode(1);
    }

    public function test_invalid_import_files_are_rejected_safely(): void
    {
        $suffix = bin2hex(random_bytes(4));

        $empty = $this->writeImportFile("empty-{$suffix}.json", '');
        $this->assertFileRejected(fn () => app(OsmImporter::class)->import($empty), 'kosong');

        $invalidJson = $this->writeImportFile("invalid-json-{$suffix}.json", '{"elements": [');
        $this->assertFileRejected(fn () => app(OsmImporter::class)->import($invalidJson), 'bukan JSON yang valid');

        $missingElements = $this->writeImportFile("missing-elements-{$suffix}.json", '{"version":0.6}');
        $this->assertFileRejected(fn () => app(OsmImporter::class)->import($missingElements), 'properti elements');

        $elementsNotList = $this->writeImportFile("elements-object-{$suffix}.json", '{"elements":{"way":1}}');
        $this->assertFileRejected(fn () => app(OsmImporter::class)->import($elementsNotList), 'harus berupa array');

        $wrongExtension = $this->writeImportFile("wrong-extension-{$suffix}.txt", $this->payload([]));
        $this->assertFileRejected(fn () => app(OsmImporter::class)->import($wrongExtension), 'berekstensi .json');

        $this->assertFileRejected(
            fn () => app(OsmImporter::class)->import('storage/app/imports/osm/../depok-pilot.json'),
            'traversal',
        );

        $this->assertFileRejected(
            fn () => app(OsmImporter::class)->import(base_path('composer.json')),
            'harus berada di dalam storage/app/imports',
        );

        $this->assertFileRejected(
            fn () => app(OsmImporter::class)->import("storage/app/imports/osm/tidak-ada-{$suffix}.json"),
            'tidak ditemukan',
        );

        config()->set('osm.import.max_bytes', 32);
        $oversized = $this->writeImportFile("oversized-{$suffix}.json", $this->payload([$this->way(601)]));
        $this->assertFileRejected(fn () => app(OsmImporter::class)->import($oversized), 'melebihi batas');

        config()->set('osm.import.max_bytes', 10 * 1024 * 1024);

        if (function_exists('finfo_open')) {
            $wrongMime = $this->writeImportFile("wrong-mime-{$suffix}.json", "\x89PNG\r\n\x1a\n".str_repeat("\0", 64));
            $this->assertFileRejected(fn () => app(OsmImporter::class)->import($wrongMime), 'Tipe file impor tidak didukung');
        }

        config()->set('osm.import.directory', storage_path('app/imports-missing'));
        $this->assertFileRejected(
            fn () => app(OsmImporter::class)->import('storage/app/imports/osm/fixture.json'),
            'belum tersedia',
        );
    }

    public function test_command_reports_invalid_import_file_with_failure_exit_code(): void
    {
        $this->artisan('osm:import', [
            'path' => 'storage/app/imports/osm/tidak-ada.json',
        ])
            ->expectsOutputToContain('File impor tidak ditemukan.')
            ->assertExitCode(1);
    }

    public function test_invalid_elements_are_skipped_with_traceable_reasons(): void
    {
        $validGeometry = [
            ['lat' => -6.4050, 'lon' => 106.8170],
            ['lat' => -6.4060, 'lon' => 106.8180],
        ];

        $elements = [
            'bukan objek',
            ['type' => 'way', 'id' => 1],
            [
                'type' => 'node',
                'id' => 2,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => $validGeometry,
            ],
            [
                'type' => 'way',
                'id' => 0,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => $validGeometry,
            ],
            [
                'type' => 'way',
                'id' => 'abc',
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => $validGeometry,
            ],
            [
                'type' => 'way',
                'id' => 3,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['footway', 'sidewalk'],
                'geometry' => $validGeometry,
            ],
            [
                'type' => 'way',
                'id' => 4,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => ['footway']],
                'geometry' => $validGeometry,
            ],
            $this->way(5, ['highway' => 'residential', 'sidewalk' => 'both']),
            $this->way(6, ['highway' => 'path', 'foot' => 'no']),
            [
                'type' => 'way',
                'id' => 7,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => [],
            ],
            [
                'type' => 'way',
                'id' => 8,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => [['lat' => -6.4050, 'lon' => 106.8170]],
            ],
            [
                'type' => 'way',
                'id' => 9,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => [
                    ['lat' => -6.4050, 'lon' => '106.8170'],
                    ['lat' => -6.4060, 'lon' => 106.8180],
                ],
            ],
            [
                'type' => 'way',
                'id' => 10,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => [
                    ['lat' => 91, 'lon' => 106.8170],
                    ['lat' => -6.4060, 'lon' => 106.8180],
                ],
            ],
            [
                'type' => 'way',
                'id' => 11,
                'timestamp' => '2026-12-01T08:00:00Z',
                'tags' => ['highway' => 'footway'],
                'geometry' => [
                    ['lat' => -6.4050, 'lon' => 106.8170],
                    ['lat' => -6.4050, 'lon' => 106.8170],
                ],
            ],
            [
                'type' => 'way',
                'id' => 12,
                'tags' => ['highway' => 'footway'],
                'geometry' => $validGeometry,
            ],
            [
                'type' => 'way',
                'id' => 13,
                'timestamp' => 'besok pagi',
                'tags' => ['highway' => 'footway'],
                'geometry' => $validGeometry,
            ],
        ];

        $path = $this->writeImportFile('invalid-elements-'.bin2hex(random_bytes(4)).'.json', $this->payload($elements));
        $result = app(OsmImporter::class)->import($path);

        $this->assertSame(count($elements), $result->total);
        $this->assertSame(0, $result->imported);
        $this->assertSame(0, $result->updated);
        $this->assertSame(count($elements), $result->skipped);
        $this->assertSame(0, $result->failed);
        $this->assertDatabaseCount('pedestrian_segments', 0);
        $this->assertSame(range(1, count($elements)), array_column($result->issues, 'index'));

        foreach ($result->issues as $issue) {
            $this->assertSame('skipped', $issue['status']);
            $this->assertNotSame('', $issue['reason']);
        }

        $reasons = array_column($result->issues, 'reason');
        $this->assertStringContainsString('bukan objek JSON', $reasons[0]);
        $this->assertStringContainsString('Tag highway tidak tersedia', $reasons[1]);
        $this->assertStringContainsString('hanya menerima way', $reasons[2]);
        $this->assertStringContainsString('bilangan bulat positif', $reasons[3]);
        $this->assertStringContainsString('bilangan bulat positif', $reasons[4]);
        $this->assertStringContainsString('Tags OSM harus berupa objek', $reasons[5]);
        $this->assertStringContainsString('pasangan kunci dan nilai', $reasons[6]);
        $this->assertStringContainsString('tidak termasuk cakupan impor', $reasons[7]);
        $this->assertStringContainsString('tidak termasuk cakupan impor', $reasons[8]);
        $this->assertStringContainsString('minimal dua titik', $reasons[9]);
        $this->assertStringContainsString('minimal dua titik', $reasons[10]);
        $this->assertStringContainsString('harus memiliki lat dan lon berupa angka', $reasons[11]);
        $this->assertStringContainsString('di luar rentang', $reasons[12]);
        $this->assertStringContainsString('tidak memiliki variasi titik', $reasons[13]);
        $this->assertStringContainsString('Timestamp sumber tidak tersedia', $reasons[14]);
        $this->assertStringContainsString('Timestamp sumber tidak valid', $reasons[15]);
    }

    private function writeImportFile(string $name, array|string $contents): string
    {
        $directory = storage_path('app/imports/osm');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $absolute = $directory.DIRECTORY_SEPARATOR.$name;
        $encoded = is_string($contents)
            ? $contents
            : json_encode($contents, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        file_put_contents($absolute, $encoded);
        $this->temporaryFiles[] = $absolute;

        return 'storage/app/imports/osm/'.$name;
    }

    /**
     * @param  list<mixed>  $elements
     * @return array<string, mixed>
     */
    private function payload(array $elements): array
    {
        return [
            'version' => 0.6,
            'generator' => 'Overpass API fixture',
            'elements' => $elements,
        ];
    }

    /**
     * @param  array<string, mixed>  $tags
     * @param  list<array{lat: float, lon: float}>|null  $geometry
     * @return array<string, mixed>
     */
    private function way(int $id, array $tags = [], ?array $geometry = null, string $timestamp = '2026-12-01T08:00:00Z'): array
    {
        return [
            'type' => 'way',
            'id' => $id,
            'timestamp' => $timestamp,
            'tags' => array_merge(['highway' => 'footway'], $tags),
            'geometry' => $geometry ?? [
                ['lat' => -6.4050, 'lon' => 106.8170],
                ['lat' => -6.4060, 'lon' => 106.8180],
            ],
        ];
    }

    private function assertFileRejected(callable $callback, string $needle): void
    {
        try {
            $callback();
        } catch (OsmImportFileException $exception) {
            $this->assertStringContainsString($needle, $exception->getMessage());

            return;
        }

        $this->fail("Expected OsmImportFileException containing: {$needle}");
    }
}
