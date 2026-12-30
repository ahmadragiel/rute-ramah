<?php

namespace Tests\Feature;

use App\Enums\AssessmentStatus;
use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use App\Enums\SegmentSource;
use App\Enums\SourceElementType;
use App\Models\AccessibilityReport;
use App\Models\PedestrianSegment;
use App\Models\ReportAttachment;
use App\Models\SegmentAssessment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_accessibility_tables_and_expected_columns_exist(): void
    {
        $this->assertTrue(Schema::hasTable('users'));

        $expectedColumns = [
            'pedestrian_segments' => [
                'id',
                'source',
                'source_type',
                'source_id',
                'name',
                'highway_type',
                'geometry_geojson',
                'source_tags',
                'source_updated_at',
                'last_synced_at',
                'is_active',
                'created_at',
                'updated_at',
                'deleted_at',
            ],
            'segment_assessments' => [
                'id',
                'pedestrian_segment_id',
                'sidewalk_presence',
                'surface_type',
                'width_cm',
                'incline_percent',
                'curb_ramp',
                'tactile_paving',
                'obstruction_status',
                'crossing_type',
                'notes',
                'source',
                'observed_at',
                'status',
                'verified_at',
                'verified_by',
                'valid_until',
                'created_at',
                'updated_at',
                'deleted_at',
            ],
            'accessibility_reports' => [
                'id',
                'pedestrian_segment_id',
                'latitude',
                'longitude',
                'category',
                'description',
                'observed_at',
                'status',
                'verified_at',
                'verified_by',
                'created_at',
                'updated_at',
                'deleted_at',
            ],
            'report_attachments' => [
                'id',
                'accessibility_report_id',
                'file_path',
                'mime_type',
                'file_size',
                'alt_text',
                'created_at',
                'updated_at',
                'deleted_at',
            ],
        ];

        foreach ($expectedColumns as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} is missing.");

            foreach ($columns as $column) {
                $this->assertTrue(Schema::hasColumn($table, $column), "Column {$table}.{$column} is missing.");
            }
        }

        foreach (['reporter_name', 'reporter_email', 'reporter_phone', 'ip_address', 'user_agent'] as $column) {
            $this->assertFalse(Schema::hasColumn('accessibility_reports', $column));
        }
    }

    public function test_osm_source_identity_is_unique_while_manual_segments_can_repeat_without_source_identity(): void
    {
        $this->makeOsmSegment('way', '123456');

        $this->assertDatabaseCount('pedestrian_segments', 1);

        $this->assertQueryException(fn () => $this->makeOsmSegment('way', '123456'), 'Duplicate OSM source identity was accepted.');

        $this->makeSegment(['source' => SegmentSource::Manual, 'source_type' => null, 'source_id' => null]);
        $this->makeSegment(['source' => SegmentSource::Manual, 'source_type' => null, 'source_id' => null]);

        $this->assertDatabaseCount('pedestrian_segments', 3);
    }

    public function test_foreign_keys_reject_missing_parents_and_protect_history_from_hard_delete(): void
    {
        $segment = $this->makeSegment();
        $assessment = $this->makeAssessment($segment);
        $report = $this->makeReport(['pedestrian_segment_id' => $segment->id]);
        $attachment = $this->makeAttachment($report);

        $this->assertNotNull($assessment->id);
        $this->assertNotNull($attachment->id);

        $this->assertQueryException(fn () => $this->makeAssessment($segment, ['pedestrian_segment_id' => 999999]));
        $this->assertQueryException(fn () => $this->makeReport(['pedestrian_segment_id' => 999999]));
        $this->assertQueryException(fn () => $this->makeReport(['verified_by' => 999999]));
        $this->assertQueryException(fn () => $this->makeAttachment($report, ['accessibility_report_id' => 999999]));

        $this->assertQueryException(fn () => DB::table('pedestrian_segments')->where('id', $segment->id)->delete());
        $this->assertQueryException(fn () => DB::table('accessibility_reports')->where('id', $report->id)->delete());

        $this->assertDatabaseHas('pedestrian_segments', ['id' => $segment->id]);
        $this->assertDatabaseHas('segment_assessments', ['id' => $assessment->id]);
        $this->assertDatabaseHas('accessibility_reports', ['id' => $report->id]);
        $this->assertDatabaseHas('report_attachments', ['id' => $attachment->id]);
    }

    public function test_status_category_and_source_columns_reject_invalid_values(): void
    {
        $segment = $this->makeSegment();

        $this->assertQueryException(fn () => DB::table('pedestrian_segments')->insert([
            'source' => 'imported',
            'geometry_geojson' => json_encode($this->lineString()),
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertQueryException(fn () => DB::table('segment_assessments')->insert([
            'pedestrian_segment_id' => $segment->id,
            'source' => 'field_survey',
            'observed_at' => now(),
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertQueryException(fn () => DB::table('accessibility_reports')->insert([
            'pedestrian_segment_id' => $segment->id,
            'category' => 'unknown_category',
            'description' => 'Laporan tidak valid.',
            'observed_at' => now(),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertQueryException(fn () => DB::table('accessibility_reports')->insert([
            'pedestrian_segment_id' => $segment->id,
            'category' => 'other',
            'description' => 'Laporan tidak valid.',
            'observed_at' => now(),
            'status' => 'closed',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function test_all_allowed_enum_values_can_be_stored(): void
    {
        foreach (SegmentSource::cases() as $source) {
            if ($source === SegmentSource::Osm) {
                $segment = $this->makeOsmSegment('node', 'node-'.$source->value);
            } else {
                $segment = $this->makeSegment(['source' => $source]);
            }

            $this->assertSame($source, $segment->fresh()->source);
        }

        foreach (SourceElementType::cases() as $sourceType) {
            $segment = $this->makeOsmSegment($sourceType->value, 'type-'.$sourceType->value);
            $this->assertSame($sourceType, $segment->fresh()->source_type);
        }

        $segment = $this->makeSegment();

        foreach (AssessmentStatus::cases() as $status) {
            $assessment = $this->makeAssessment($segment, [
                'status' => $status,
                'verified_at' => $status === AssessmentStatus::Verified ? now() : null,
            ]);

            $this->assertSame($status, $assessment->fresh()->status);
        }

        foreach (ReportStatus::cases() as $status) {
            $report = $this->makeReport([
                'status' => $status,
                'verified_at' => $status === ReportStatus::Verified ? now() : null,
            ]);

            $this->assertSame($status, $report->fresh()->status);
        }

        foreach (ReportCategory::cases() as $category) {
            $report = $this->makeReport(['category' => $category]);
            $this->assertSame($category, $report->fresh()->category);
        }
    }

    public function test_deleting_a_moderator_keeps_verification_history_and_clears_the_user_reference(): void
    {
        $moderator = User::factory()->create();
        $segment = $this->makeSegment();
        $assessment = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => now(),
            'verified_by' => $moderator->id,
        ]);
        $report = $this->makeReport([
            'pedestrian_segment_id' => $segment->id,
            'status' => ReportStatus::Verified,
            'verified_at' => now(),
            'verified_by' => $moderator->id,
        ]);

        $moderator->delete();

        $this->assertNull($assessment->fresh()->verified_by);
        $this->assertNotNull($assessment->fresh()->verified_at);
        $this->assertNull($report->fresh()->verified_by);
        $this->assertNotNull($report->fresh()->verified_at);
    }

    private function makeSegment(array $overrides = []): PedestrianSegment
    {
        return PedestrianSegment::create(array_merge([
            'source' => SegmentSource::Manual,
            'name' => 'Segmen uji',
            'highway_type' => 'footway',
            'geometry_geojson' => $this->lineString(),
            'is_active' => true,
        ], $overrides));
    }

    private function makeOsmSegment(string $sourceType, string $sourceId): PedestrianSegment
    {
        return $this->makeSegment([
            'source' => SegmentSource::Osm,
            'source_type' => SourceElementType::from($sourceType),
            'source_id' => $sourceId,
            'source_tags' => ['highway' => 'footway'],
        ]);
    }

    private function makeAssessment(PedestrianSegment $segment, array $overrides = []): SegmentAssessment
    {
        return SegmentAssessment::create(array_merge([
            'pedestrian_segment_id' => $segment->id,
            'source' => 'field_survey',
            'observed_at' => now()->subDay(),
            'status' => AssessmentStatus::Pending,
        ], $overrides));
    }

    private function makeReport(array $overrides = []): AccessibilityReport
    {
        return AccessibilityReport::create(array_merge([
            'pedestrian_segment_id' => null,
            'latitude' => -6.4025,
            'longitude' => 106.8225,
            'category' => ReportCategory::BlockedSidewalk,
            'description' => 'Laporan uji.',
            'observed_at' => now()->subDay(),
            'status' => ReportStatus::Pending,
        ], $overrides));
    }

    private function makeAttachment(AccessibilityReport $report, array $overrides = []): ReportAttachment
    {
        return ReportAttachment::create(array_merge([
            'accessibility_report_id' => $report->id,
            'file_path' => 'reports/contoh.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'alt_text' => 'Contoh lampiran laporan.',
        ], $overrides));
    }

    private function lineString(): array
    {
        return [
            'type' => 'LineString',
            'coordinates' => [
                [106.8170, -6.4050],
                [106.8180, -6.4060],
            ],
        ];
    }

    private function assertQueryException(callable $callback, string $message = 'Expected QueryException was not thrown.'): void
    {
        try {
            $callback();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail($message);
    }
}
