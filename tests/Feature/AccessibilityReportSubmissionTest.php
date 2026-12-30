<?php

namespace Tests\Feature;

use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use App\Enums\SegmentSource;
use App\Http\Middleware\LimitReportSubmissionSize;
use App\Models\AccessibilityReport;
use App\Models\PedestrianSegment;
use App\Models\ReportAttachment;
use App\Models\SegmentAssessment;
use App\Services\Reports\ReportPhotoProcessingException;
use App\Services\Reports\ReportPhotoProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\TestCase;

class AccessibilityReportSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_valid_submission_with_coordinates_creates_pending_report_with_public_reference(): void
    {
        $response = $this->postReport($this->validPayload());

        $response->assertCreated();
        $response->assertJsonPath('status', 'pending');
        $response->assertJsonPath('status_label', 'Menunggu peninjauan');
        $response->assertJsonPath('attachments_count', 0);

        $report = AccessibilityReport::query()->sole();

        $this->assertTrue(Str::isUuid((string) $report->public_reference));
        $this->assertSame($report->public_reference, $response->json('public_reference'));
        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertNull($report->verified_at);
        $this->assertNull($report->verified_by);
        $this->assertSame(ReportCategory::BlockedSidewalk, $report->category);
        $this->assertSame('Trotoar tertutup gerobak di depan pasar.', $report->description);
        $this->assertSame(now()->toDateString(), $report->observed_at->toDateString());
        $this->assertSame(0, SegmentAssessment::count());
        $this->assertSame(0, AccessibilityReport::verified()->count());
        $this->assertSame(1, AccessibilityReport::pending()->count());
    }

    public function test_valid_submission_can_reference_an_active_segment_without_modifying_segment_or_assessments(): void
    {
        $segment = $this->makeSegment();
        $original = $segment->only(['name', 'highway_type', 'is_active', 'source', 'source_id']);

        $response = $this->postReport($this->validPayload([
            'pedestrian_segment_id' => $segment->id,
            'latitude' => null,
            'longitude' => null,
        ]));

        $response->assertCreated();

        $report = AccessibilityReport::query()->sole();

        $this->assertTrue($report->pedestrianSegment->is($segment));
        $this->assertNull($report->latitude);
        $this->assertNull($report->longitude);
        $this->assertSame(0, SegmentAssessment::count());
        $this->assertSame($original, $segment->fresh()->only(['name', 'highway_type', 'is_active', 'source', 'source_id']));
    }

    public function test_invalid_categories_are_rejected(): void
    {
        foreach (['', 'unknown_category', 'blocked-sidewalk'] as $category) {
            $response = $this->postReport($this->validPayload(['category' => $category]));

            $response->assertUnprocessable();
            $response->assertJsonValidationErrors('category');
        }

        $this->assertSame(0, AccessibilityReport::count());
    }

    public function test_description_is_required_and_bounded(): void
    {
        $min = (int) config('reports.description.min', 10);
        $max = (int) config('reports.description.max', 1500);

        foreach (['', '   ', str_repeat('a', $min - 1), str_repeat('a', $max + 1)] as $description) {
            $response = $this->postReport($this->validPayload(['description' => $description]));

            $response->assertUnprocessable();
            $response->assertJsonValidationErrors('description');
        }

        $this->assertSame(0, AccessibilityReport::count());
    }

    public function test_coordinates_are_required_in_valid_pairs_and_within_range(): void
    {
        config()->set('reports.submission.rate_limit_attempts', 50);

        $invalidPayloads = [
            ['latitude' => null, 'longitude' => null],
            ['latitude' => '91', 'longitude' => '106.8'],
            ['latitude' => '-91', 'longitude' => '106.8'],
            ['latitude' => '-6.4', 'longitude' => '181'],
            ['latitude' => '-6.4', 'longitude' => '-181'],
            ['latitude' => 'bukan-angka', 'longitude' => '106.8'],
            ['latitude' => '-6.4', 'longitude' => null],
            ['latitude' => null, 'longitude' => '106.8'],
        ];

        foreach ($invalidPayloads as $coordinates) {
            $response = $this->postReport($this->validPayload($coordinates));

            $response->assertUnprocessable();
            $errors = $response->json('errors');
            $this->assertIsArray($errors);
            $this->assertTrue(isset($errors['latitude']) || isset($errors['longitude']));
        }

        $this->assertSame(0, AccessibilityReport::count());
    }

    public function test_observed_at_cannot_be_in_the_future_and_is_required(): void
    {
        foreach (['', now()->addDay()->toDateString(), '31-12-2026', 'bukan-tanggal'] as $date) {
            $response = $this->postReport($this->validPayload(['observed_at' => $date]));

            $response->assertUnprocessable();
            $response->assertJsonValidationErrors('observed_at');
        }

        $this->assertSame(0, AccessibilityReport::count());
    }

    public function test_consent_is_required(): void
    {
        $response = $this->postReport($this->validPayload(['consent' => '']));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('consent');
        $this->assertSame(0, AccessibilityReport::count());
    }

    public function test_invalid_inactive_or_deleted_segment_is_rejected(): void
    {
        $inactive = $this->makeSegment(['is_active' => false]);
        $deleted = $this->makeSegment(['name' => 'Segmen terhapus']);
        $deleted->delete();

        foreach ([999999, $inactive->id, $deleted->id] as $segmentId) {
            $response = $this->postReport($this->validPayload([
                'pedestrian_segment_id' => $segmentId,
                'latitude' => null,
                'longitude' => null,
            ]));

            $response->assertUnprocessable();
            $response->assertJsonValidationErrors('pedestrian_segment_id');
        }

        $this->assertSame(0, AccessibilityReport::count());
    }

    public function test_honeypot_rejects_submission_without_creating_report_or_storing_files(): void
    {
        $response = $this->postReport($this->validPayload(['website' => 'https://spam.example']), [
            $this->photoUpload('sample.jpg'),
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('website');
        $this->assertSame(0, AccessibilityReport::count());
        $this->assertSame(0, ReportAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_valid_photo_uploads_are_sanitized_stored_privately_and_linked_to_report(): void
    {
        $response = $this->postReport($this->validPayload(), [
            $this->photoUpload('sample-with-metadata.jpg', 'sample-with-metadata.jpg'),
            $this->photoUpload('sample-with-metadata.png', 'sample-with-metadata.png'),
            $this->photoUpload('sample-with-metadata.webp', 'sample-with-metadata.webp'),
        ]);

        $response->assertCreated();
        $response->assertJsonPath('attachments_count', 3);

        $report = AccessibilityReport::query()->sole();
        $attachments = $report->attachments()->orderBy('id')->get();

        $this->assertCount(3, $attachments);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertCount(3, Storage::disk('local')->allFiles());

        $expectedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $expectedExtensions = ['jpg', 'png', 'webp'];
        $forbiddenStrings = ['Exif', 'GPSLatitude', 'rahasia@example.test', 'RuteRamah Photographer', 'xmpmeta', 'ICCP'];

        foreach ($attachments as $index => $attachment) {
            $this->assertMatchesRegularExpression(
                '/^report-attachments\/\d{4}\/\d{2}\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.'.preg_quote($expectedExtensions[$index], '/').'$/',
                $attachment->file_path
            );
            $this->assertStringNotContainsString('..', $attachment->file_path);
            $this->assertStringNotContainsString('sample-with-metadata', $attachment->file_path);
            $this->assertSame($expectedMimes[$index], $attachment->mime_type);
            $this->assertTrue(Storage::disk('local')->exists($attachment->file_path));
            $this->assertSame(Storage::disk('local')->size($attachment->file_path), $attachment->file_size);

            $contents = Storage::disk('local')->get($attachment->file_path);
            $this->assertIsString($contents);

            foreach ($forbiddenStrings as $forbidden) {
                $this->assertStringNotContainsString($forbidden, $contents, "Metadata {$forbidden} remained in {$attachment->mime_type}.");
            }

            $temp = tempnam(sys_get_temp_dir(), 'rr-test-');
            $this->assertIsString($temp);
            file_put_contents($temp, $contents);
            $info = getimagesize($temp);
            @unlink($temp);

            $this->assertIsArray($info);
            $this->assertSame($expectedMimes[$index], $info['mime']);
            $this->assertSame(4, $info[0]);
            $this->assertSame(4, $info[1]);
        }
    }

    public function test_fake_mime_type_is_rejected_without_creating_report_or_files(): void
    {
        $fakePath = tempnam(sys_get_temp_dir(), 'rr-fake-');
        $this->assertIsString($fakePath);
        file_put_contents($fakePath, '<?php echo "not an image";');

        $upload = new UploadedFile($fakePath, 'fake.jpg', 'image/jpeg', null, true);

        try {
            $response = $this->postReport($this->validPayload(), [$upload]);
        } finally {
            @unlink($fakePath);
        }

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('photos.0');
        $this->assertSame(0, AccessibilityReport::count());
        $this->assertSame(0, ReportAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_oversized_photo_is_rejected(): void
    {
        $upload = UploadedFile::fake()->create('besar.jpg', 5121, 'image/jpeg');

        $response = $this->postReport($this->validPayload(), [$upload]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('photos.0');
        $this->assertSame(0, AccessibilityReport::count());
        $this->assertSame(0, ReportAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_more_than_three_photos_are_rejected(): void
    {
        $uploads = [
            $this->photoUpload('1.jpg', 'sample.jpg'),
            $this->photoUpload('2.jpg', 'sample.jpg'),
            $this->photoUpload('3.jpg', 'sample.jpg'),
            $this->photoUpload('4.jpg', 'sample.jpg'),
        ];

        $response = $this->postReport($this->validPayload(), $uploads);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('photos');
        $this->assertSame(0, AccessibilityReport::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_database_rollback_removes_stored_attachments_and_leaves_no_orphan_files(): void
    {
        DB::statement("CREATE TRIGGER fail_report_attachment_insert BEFORE INSERT ON report_attachments BEGIN SELECT RAISE(ABORT, 'forced failure'); END;");

        $response = $this->postReport($this->validPayload(), [
            $this->photoUpload('sample.jpg'),
        ]);

        $response->assertStatus(503);
        $response->assertJsonPath('message', 'Laporan belum dapat disimpan saat ini. Coba lagi beberapa saat lagi.');
        $this->assertSame(0, AccessibilityReport::count());
        $this->assertSame(0, ReportAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_photo_processing_failure_is_rejected_safely_without_report_or_files(): void
    {
        $mock = Mockery::mock(ReportPhotoProcessor::class);
        $mock->shouldReceive('inspect')->andReturn([
            'mime' => 'image/jpeg',
            'extension' => 'jpg',
            'width' => 4,
            'height' => 4,
            'size' => 806,
        ]);
        $mock->shouldReceive('process')->andThrow(new ReportPhotoProcessingException('Metadata tidak dapat dihapus.'));
        $this->app->instance(ReportPhotoProcessor::class, $mock);

        $response = $this->postReport($this->validPayload(), [
            $this->photoUpload('sample.jpg'),
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('photos');
        $this->assertSame(0, AccessibilityReport::count());
        $this->assertSame(0, ReportAttachment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_submissions_are_rate_limited_for_anonymous_clients(): void
    {
        $attempts = (int) config('reports.submission.rate_limit_attempts', 5);

        for ($i = 0; $i < $attempts; $i++) {
            $this->postReport($this->validPayload([
                'description' => 'Laporan kondisi trotoar nomor '.($i + 1).' untuk pengujian.',
            ]))->assertCreated();
        }

        $response = $this->postReport($this->validPayload([
            'description' => 'Laporan kondisi trotoar tambahan setelah batas.',
        ]));

        $response->assertStatus(429);
        $response->assertJsonPath('message', 'Terlalu banyak laporan yang dikirim dari jaringan ini. Coba lagi beberapa saat lagi.');
        $this->assertSame($attempts, AccessibilityReport::count());
    }

    public function test_public_reference_is_unique_for_each_submission(): void
    {
        $first = $this->postReport($this->validPayload())->assertCreated();
        $second = $this->postReport($this->validPayload([
            'description' => 'Laporan kedua tentang permukaan jalur yang rusak.',
        ]))->assertCreated();

        $firstReference = $first->json('public_reference');
        $secondReference = $second->json('public_reference');

        $this->assertNotSame($firstReference, $secondReference);
        $this->assertTrue(Str::isUuid($firstReference));
        $this->assertTrue(Str::isUuid($secondReference));
        $this->assertSame(2, AccessibilityReport::query()->distinct()->count('public_reference'));
    }

    public function test_reporter_identity_and_request_metadata_are_not_stored(): void
    {
        $response = $this->withHeader('User-Agent', 'RuteRamahTestAgent/9.9')
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
            ->postReport($this->validPayload());

        $response->assertCreated();

        $report = AccessibilityReport::query()->sole();
        $serialized = json_encode($report->getAttributes(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('203.0.113.77', $serialized);
        $this->assertStringNotContainsString('RuteRamahTestAgent', $serialized);

        foreach (['reporter_name', 'reporter_email', 'reporter_phone', 'ip_address', 'user_agent', 'email', 'phone'] as $column) {
            $this->assertFalse(Schema::hasColumn('accessibility_reports', $column));
        }
    }

    public function test_description_with_script_markup_is_stored_as_plain_text_and_not_echoed_unescaped(): void
    {
        $description = '<script>alert("xss")</script> Trotoar tertutup.';

        $response = $this->postReport($this->validPayload(['description' => $description]));

        $response->assertCreated();
        $this->assertStringNotContainsString('<script>alert', (string) $response->getContent());

        $report = AccessibilityReport::query()->sole();
        $this->assertSame($description, $report->description);
    }

    public function test_request_size_limit_rejects_oversized_submission(): void
    {
        $response = $this->withServerVariables([
            'CONTENT_LENGTH' => (string) (config('reports.request.max_bytes') + 1),
        ])->postReport($this->validPayload());

        $response->assertStatus(413);
        $this->assertSame(0, AccessibilityReport::count());
    }

    public function test_non_javascript_submission_redirects_with_flash_confirmation(): void
    {
        $response = $this->post(route('reports.store'), $this->validPayload());

        $response->assertRedirect(route('map.index'));
        $response->assertSessionHas('report_success');

        $report = AccessibilityReport::query()->sole();
        $this->assertSame($report->public_reference, session('report_success.public_reference'));
        $this->assertSame(ReportStatus::Pending, $report->status);
    }

    public function test_report_submission_route_uses_web_csrf_size_limit_and_throttle_middleware(): void
    {
        $route = app('router')->getRoutes()->getByName('reports.store');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertContains(LimitReportSubmissionSize::class, $route->gatherMiddleware());
        $this->assertContains('throttle:report-submissions', $route->gatherMiddleware());
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'latitude' => '-6.405031',
            'longitude' => '106.817308',
            'category' => ReportCategory::BlockedSidewalk->value,
            'description' => 'Trotoar tertutup gerobak di depan pasar.',
            'observed_at' => now()->toDateString(),
            'consent' => '1',
        ], $overrides);
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    private function postReport(array $payload, array $photos = []): TestResponse
    {
        $data = $payload;

        if ($photos !== []) {
            $data['photos'] = $photos;
        }

        return $this->post(route('reports.store'), $data, [
            'Accept' => 'application/json',
        ]);
    }

    private function photoUpload(string $name, ?string $fixture = null): UploadedFile
    {
        $fixturePath = base_path('tests/Fixtures/reports/'.($fixture ?? $name));
        $tempPath = tempnam(sys_get_temp_dir(), 'rr-upload-');
        $this->assertIsString($tempPath);
        copy($fixturePath, $tempPath);

        $this->beforeApplicationDestroyed(function () use ($tempPath): void {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        });

        $mime = match (pathinfo($fixturePath, PATHINFO_EXTENSION)) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return new UploadedFile($tempPath, $name, $mime, null, true);
    }

    private function makeSegment(array $overrides = []): PedestrianSegment
    {
        return PedestrianSegment::create(array_merge([
            'source' => SegmentSource::Manual,
            'name' => 'Segmen uji laporan',
            'highway_type' => 'footway',
            'geometry_geojson' => [
                'type' => 'LineString',
                'coordinates' => [
                    [106.8170, -6.4050],
                    [106.8180, -6.4060],
                ],
            ],
            'is_active' => true,
        ], $overrides));
    }
}
