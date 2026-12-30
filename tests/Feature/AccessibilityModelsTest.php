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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class AccessibilityModelsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_segment_assessment_report_and_attachment_relationships_work(): void
    {
        $segment = $this->makeSegment([
            'source' => SegmentSource::Osm,
            'source_type' => SourceElementType::Way,
            'source_id' => '987654',
            'source_tags' => ['highway' => 'footway', 'name' => 'Jalan Uji'],
            'source_updated_at' => now()->subDays(2),
            'last_synced_at' => now()->subDay(),
        ]);

        $pending = $this->makeAssessment($segment);
        $verified = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => now(),
        ]);
        $report = $this->makeReport(['pedestrian_segment_id' => $segment->id, 'latitude' => null, 'longitude' => null]);
        $attachment = $this->makeAttachment($report);

        $this->assertCount(2, $segment->assessments);
        $this->assertCount(1, $segment->accessibilityReports);
        $this->assertTrue($pending->pedestrianSegment->is($segment));
        $this->assertTrue($verified->pedestrianSegment->is($segment));
        $this->assertTrue($report->pedestrianSegment->is($segment));
        $this->assertCount(1, $report->attachments);
        $this->assertTrue($attachment->accessibilityReport->is($report));
        $this->assertTrue($segment->accessibilityReports->first()->is($report));
    }

    public function test_casts_convert_enums_booleans_decimals_timestamps_and_json(): void
    {
        $segment = $this->makeSegment([
            'source' => SegmentSource::Osm,
            'source_type' => SourceElementType::Way,
            'source_id' => '555',
            'source_tags' => ['highway' => 'footway'],
            'source_updated_at' => now()->subDays(2),
            'last_synced_at' => now()->subDay(),
        ]);

        $assessment = $this->makeAssessment($segment, [
            'sidewalk_presence' => true,
            'width_cm' => 150.5,
            'incline_percent' => 2.25,
            'curb_ramp' => false,
            'tactile_paving' => true,
            'observed_at' => now()->subDay(),
        ]);
        $report = $this->makeReport(['latitude' => -6.4025, 'longitude' => 106.8225]);

        $freshSegment = $segment->fresh();
        $freshAssessment = $assessment->fresh();
        $freshReport = $report->fresh();

        $this->assertSame(SegmentSource::Osm, $freshSegment->source);
        $this->assertSame(SourceElementType::Way, $freshSegment->source_type);
        $this->assertSame($this->lineString(), $freshSegment->geometry_geojson);
        $this->assertSame(['highway' => 'footway'], $freshSegment->source_tags);
        $this->assertTrue($freshSegment->is_active);
        $this->assertInstanceOf(Carbon::class, $freshSegment->source_updated_at);
        $this->assertInstanceOf(Carbon::class, $freshSegment->last_synced_at);

        $this->assertTrue($freshAssessment->sidewalk_presence);
        $this->assertFalse($freshAssessment->curb_ramp);
        $this->assertTrue($freshAssessment->tactile_paving);
        $this->assertSame('150.5', $freshAssessment->width_cm);
        $this->assertSame('2.25', $freshAssessment->incline_percent);
        $this->assertSame(AssessmentStatus::Pending, $freshAssessment->status);
        $this->assertInstanceOf(Carbon::class, $freshAssessment->observed_at);

        $this->assertSame('-6.4025000', $freshReport->latitude);
        $this->assertSame('106.8225000', $freshReport->longitude);
        $this->assertSame(ReportCategory::BlockedSidewalk, $freshReport->category);
        $this->assertSame(ReportStatus::Pending, $freshReport->status);
        $this->assertInstanceOf(Carbon::class, $freshReport->observed_at);
    }

    public function test_moderator_relationships_link_users_to_verified_records(): void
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

        $this->assertTrue($assessment->verifiedBy->is($moderator));
        $this->assertTrue($report->verifiedBy->is($moderator));
        $this->assertCount(1, $moderator->verifiedAssessments);
        $this->assertCount(1, $moderator->verifiedAccessibilityReports);
        $this->assertTrue($moderator->verifiedAssessments->first()->is($assessment));
        $this->assertTrue($moderator->verifiedAccessibilityReports->first()->is($report));
    }

    public function test_osm_segments_require_source_identity_and_do_not_create_verified_assessments(): void
    {
        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'source' => SegmentSource::Osm,
            'source_type' => null,
            'source_id' => '123',
        ]));
        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'source' => SegmentSource::Osm,
            'source_type' => SourceElementType::Way,
            'source_id' => null,
        ]));

        $segment = $this->makeSegment([
            'source' => SegmentSource::Osm,
            'source_type' => SourceElementType::Way,
            'source_id' => '777',
            'source_tags' => ['highway' => 'footway', 'sidewalk' => 'yes', 'wheelchair' => 'yes'],
        ]);

        $this->assertSame(0, $segment->assessments()->count());
        $this->assertSame(0, $segment->assessments()->verified()->count());
        $this->assertSame(0, SegmentAssessment::verified()->count());

        $pending = $this->makeAssessment($segment);

        $this->assertFalse($pending->isCurrentlyVerified());
        $this->assertSame(0, $segment->assessments()->verified()->count());
        $this->assertSame(1, $segment->assessments()->pending()->count());
    }

    public function test_reports_start_pending_and_do_not_create_verified_assessments(): void
    {
        $report = $this->makeReport();

        $this->assertSame(ReportStatus::Pending, $report->fresh()->status);
        $this->assertSame(0, AccessibilityReport::verified()->count());
        $this->assertSame(0, SegmentAssessment::count());
        $this->assertSame(1, AccessibilityReport::pending()->count());
    }

    public function test_verified_status_requires_verified_at(): void
    {
        $segment = $this->makeSegment();

        $this->assertInvalidArgument(fn () => $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => null,
        ]));
        $this->assertInvalidArgument(fn () => $this->makeReport([
            'status' => ReportStatus::Verified,
            'verified_at' => null,
        ]));

        $assessment = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => now(),
        ]);
        $report = $this->makeReport([
            'status' => ReportStatus::Verified,
            'verified_at' => now(),
        ]);

        $this->assertTrue($assessment->isCurrentlyVerified());
        $this->assertSame(AssessmentStatus::Verified, $assessment->status);
        $this->assertSame(ReportStatus::Verified, $report->status);
    }

    public function test_assessment_scopes_separate_pending_verified_rejected_and_outdated_records(): void
    {
        Carbon::setTestNow('2026-12-30 12:00:00');

        $segment = $this->makeSegment();
        $pending = $this->makeAssessment($segment);
        $verified = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => now()->subDay(),
        ]);
        $verifiedWithFutureValidity = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => now()->subDay(),
            'valid_until' => now()->addMonth(),
        ]);
        $expired = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => now()->subMonth(),
            'valid_until' => now()->subDay(),
        ]);
        $explicitOutdated = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Outdated,
        ]);
        $rejected = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Rejected,
        ]);

        $this->assertSame([$pending->id], SegmentAssessment::pending()->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [$verified->id, $verifiedWithFutureValidity->id],
            SegmentAssessment::verified()->pluck('id')->all()
        );
        $this->assertSame([$rejected->id], SegmentAssessment::rejected()->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [$expired->id, $explicitOutdated->id],
            SegmentAssessment::outdated()->pluck('id')->all()
        );

        $this->assertTrue($verified->fresh()->isCurrentlyVerified());
        $this->assertTrue($verifiedWithFutureValidity->fresh()->isCurrentlyVerified());
        $this->assertFalse($expired->fresh()->isCurrentlyVerified());
        $this->assertFalse($explicitOutdated->fresh()->isCurrentlyVerified());
        $this->assertFalse($pending->fresh()->isCurrentlyVerified());
    }

    public function test_verified_scopes_ignore_records_without_verified_at_even_when_inserted_directly(): void
    {
        $segment = $this->makeSegment();

        $assessmentId = DB::table('segment_assessments')->insertGetId([
            'pedestrian_segment_id' => $segment->id,
            'source' => 'field_survey',
            'observed_at' => now()->subDay(),
            'status' => AssessmentStatus::Verified->value,
            'verified_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reportId = DB::table('accessibility_reports')->insertGetId([
            'pedestrian_segment_id' => $segment->id,
            'category' => ReportCategory::Other->value,
            'description' => 'Laporan tanpa verified_at.',
            'observed_at' => now()->subDay(),
            'status' => ReportStatus::Verified->value,
            'verified_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessment = SegmentAssessment::findOrFail($assessmentId);
        $report = AccessibilityReport::findOrFail($reportId);

        $this->assertFalse($assessment->isCurrentlyVerified());
        $this->assertSame(0, SegmentAssessment::verified()->count());
        $this->assertSame(0, AccessibilityReport::verified()->count());
    }

    public function test_report_scopes_separate_all_report_statuses(): void
    {
        $pending = $this->makeReport();
        $verified = $this->makeReport(['status' => ReportStatus::Verified, 'verified_at' => now()]);
        $rejected = $this->makeReport(['status' => ReportStatus::Rejected]);
        $resolved = $this->makeReport(['status' => ReportStatus::Resolved]);
        $outdated = $this->makeReport(['status' => ReportStatus::Outdated]);

        $this->assertSame([$pending->id], AccessibilityReport::pending()->pluck('id')->all());
        $this->assertSame([$verified->id], AccessibilityReport::verified()->pluck('id')->all());
        $this->assertSame([$rejected->id], AccessibilityReport::rejected()->pluck('id')->all());
        $this->assertSame([$resolved->id], AccessibilityReport::resolved()->pluck('id')->all());
        $this->assertSame([$outdated->id], AccessibilityReport::outdated()->pluck('id')->all());
    }

    public function test_assessment_history_is_kept_when_new_assessments_are_added_and_soft_deleted(): void
    {
        $segment = $this->makeSegment();
        $first = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Verified,
            'verified_at' => now()->subMonth(),
            'valid_until' => now()->subDay(),
            'notes' => 'Penilaian lama.',
        ]);
        $second = $this->makeAssessment($segment, [
            'status' => AssessmentStatus::Pending,
            'notes' => 'Penilaian baru.',
        ]);

        $this->assertSame(2, SegmentAssessment::count());
        $this->assertDatabaseHas('segment_assessments', ['id' => $first->id, 'notes' => 'Penilaian lama.']);
        $this->assertDatabaseHas('segment_assessments', ['id' => $second->id, 'notes' => 'Penilaian baru.']);

        $first->delete();

        $this->assertSoftDeleted('segment_assessments', ['id' => $first->id]);
        $this->assertSame(1, SegmentAssessment::count());
        $this->assertNotNull(SegmentAssessment::withTrashed()->find($first->id));

        $segment->delete();

        $this->assertSoftDeleted('pedestrian_segments', ['id' => $segment->id]);
        $this->assertSame(1, SegmentAssessment::count());
        $this->assertNotNull(SegmentAssessment::find($second->id));
        $this->assertNotNull(PedestrianSegment::withTrashed()->find($segment->id));
    }

    public function test_report_coordinates_are_validated_and_require_a_segment_or_location(): void
    {
        $valid = $this->makeReport(['latitude' => -6.4025, 'longitude' => 106.8225]);
        $this->assertSame('-6.4025000', $valid->fresh()->latitude);
        $this->assertSame('106.8225000', $valid->fresh()->longitude);

        $segment = $this->makeSegment();
        $segmentOnly = $this->makeReport([
            'pedestrian_segment_id' => $segment->id,
            'latitude' => null,
            'longitude' => null,
        ]);
        $this->assertNull($segmentOnly->fresh()->latitude);

        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => -6.4025, 'longitude' => null]));
        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => null, 'longitude' => 106.8225]));
        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => null, 'longitude' => null]));
        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => 90.0001, 'longitude' => 106.8225]));
        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => -90.0001, 'longitude' => 106.8225]));
        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => -6.4025, 'longitude' => 180.0001]));
        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => -6.4025, 'longitude' => -180.0001]));
        $this->assertInvalidArgument(fn () => $this->makeReport(['latitude' => 'bukan-angka', 'longitude' => 106.8225]));

        $boundary = $this->makeReport(['latitude' => -90, 'longitude' => 180]);
        $this->assertSame('-90.0000000', $boundary->fresh()->latitude);
        $this->assertSame('180.0000000', $boundary->fresh()->longitude);
    }

    public function test_geojson_cast_validates_geometry_and_round_trips_json(): void
    {
        $segment = $this->makeSegment();
        $raw = DB::table('pedestrian_segments')->where('id', $segment->id)->value('geometry_geojson');

        $this->assertIsString($raw);
        $this->assertSame($this->lineString(), json_decode($raw, true, 512, JSON_THROW_ON_ERROR));

        $point = $this->makeSegment([
            'geometry_geojson' => ['type' => 'Point', 'coordinates' => [106.817308, -6.405031]],
        ]);
        $this->assertSame('Point', $point->fresh()->geometry_geojson['type']);

        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'geometry_geojson' => ['type' => 'Point', 'coordinates' => [181, -6.405031]],
        ]));
        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'geometry_geojson' => ['type' => 'Point', 'coordinates' => [106.817308, -91]],
        ]));
        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'geometry_geojson' => ['type' => 'Feature', 'geometry' => $this->lineString()],
        ]));
        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'geometry_geojson' => ['type' => 'LineString', 'coordinates' => [[106.817308, -6.405031]]],
        ]));
        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'geometry_geojson' => ['type' => 'Polygon', 'coordinates' => [[[106.8, -6.4], [106.9, -6.4], [106.9, -6.5], [106.8, -6.45]]]],
        ]));
        $this->assertInvalidArgument(fn () => $this->makeSegment([
            'geometry_geojson' => ['type' => 'Point', 'coordinates' => ['106.8', -6.4]],
        ]));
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

    private function makeAssessment(PedestrianSegment $segment, array $overrides = []): SegmentAssessment
    {
        return SegmentAssessment::create(array_merge([
            'pedestrian_segment_id' => $segment->id,
            'sidewalk_presence' => true,
            'surface_type' => 'concrete',
            'width_cm' => 150.5,
            'incline_percent' => 2.25,
            'curb_ramp' => true,
            'tactile_paving' => false,
            'obstruction_status' => 'clear',
            'crossing_type' => 'zebra',
            'notes' => 'Catatan uji.',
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
            'description' => 'Trotoar tertutup gerobak.',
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
            'file_size' => 2048,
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

    private function assertInvalidArgument(callable $callback, string $message = 'Expected InvalidArgumentException was not thrown.'): void
    {
        try {
            $callback();
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail($message);
    }
}
