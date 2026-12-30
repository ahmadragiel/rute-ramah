<?php

namespace Tests\Unit;

use App\Services\Reports\ReportPhotoProcessingException;
use App\Services\Reports\ReportPhotoProcessor;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ReportPhotoProcessorTest extends TestCase
{
    public function test_it_strips_metadata_from_jpeg_png_and_webp_and_keeps_image_valid(): void
    {
        $processor = new ReportPhotoProcessor;

        $fixtures = [
            'sample-with-metadata.jpg' => ['image/jpeg', 'jpg'],
            'sample-with-metadata.png' => ['image/png', 'png'],
            'sample-with-metadata.webp' => ['image/webp', 'webp'],
        ];

        $forbidden = ['Exif', 'GPSLatitude', 'rahasia@example.test', 'RuteRamah Photographer', 'xmpmeta', 'ICCP'];

        foreach ($fixtures as $fixture => [$expectedMime, $expectedExtension]) {
            $path = base_path('tests/Fixtures/reports/'.$fixture);
            $upload = new UploadedFile($path, $fixture, $expectedMime, null, true);

            $processed = $processor->process($upload);

            try {
                $this->assertSame($expectedMime, $processed->mimeType);
                $this->assertSame($expectedExtension, $processed->extension);
                $this->assertSame(4, $processed->width);
                $this->assertSame(4, $processed->height);
                $this->assertFileExists($processed->temporaryPath);
                $this->assertSame(filesize($processed->temporaryPath), $processed->size);

                $contents = file_get_contents($processed->temporaryPath);
                $this->assertIsString($contents);

                foreach ($forbidden as $needle) {
                    $this->assertStringNotContainsString($needle, $contents);
                }

                $info = getimagesize($processed->temporaryPath);
                $this->assertIsArray($info);
                $this->assertSame($expectedMime, $info['mime']);
                $this->assertSame(4, $info[0]);
                $this->assertSame(4, $info[1]);
            } finally {
                $processed->cleanup();
            }

            $this->assertFileDoesNotExist($processed->temporaryPath);
        }
    }

    public function test_it_rejects_non_image_content_and_corrupt_images(): void
    {
        $processor = new ReportPhotoProcessor;

        $fake = UploadedFile::fake()->createWithContent('fake.jpg', 'not an image at all');

        try {
            $processor->inspect((string) $fake->getRealPath());
            $this->fail('Non-image content was accepted.');
        } catch (ReportPhotoProcessingException) {
            $this->addToAssertionCount(1);
        }

        $corruptPath = tempnam(sys_get_temp_dir(), 'rr-corrupt-');
        $this->assertIsString($corruptPath);
        file_put_contents($corruptPath, "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00");
        $corrupt = new UploadedFile($corruptPath, 'corrupt.jpg', 'image/jpeg', null, true);

        try {
            $processor->process($corrupt);
            $this->fail('Corrupt JPEG was processed.');
        } catch (ReportPhotoProcessingException) {
            $this->addToAssertionCount(1);
        } finally {
            @unlink($corruptPath);
        }
    }

    public function test_it_rejects_images_over_dimension_limits(): void
    {
        config()->set('reports.photos.max_dimension', 2);

        $processor = new ReportPhotoProcessor;
        $path = base_path('tests/Fixtures/reports/sample.png');

        $this->expectException(ReportPhotoProcessingException::class);
        $processor->inspect($path);
    }
}
