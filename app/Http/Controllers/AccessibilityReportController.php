<?php

namespace App\Http\Controllers;

use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use App\Http\Requests\StoreAccessibilityReportRequest;
use App\Models\AccessibilityReport;
use App\Services\Reports\ProcessedReportPhoto;
use App\Services\Reports\ReportPhotoProcessingException;
use App\Services\Reports\ReportPhotoProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AccessibilityReportController extends Controller
{
    public function store(StoreAccessibilityReportRequest $request, ReportPhotoProcessor $photoProcessor): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $diskName = (string) config('reports.photos.disk', 'local');
        $disk = Storage::disk($diskName);
        $baseDirectory = trim((string) config('reports.photos.directory', 'report-attachments'), '/');

        /** @var list<ProcessedReportPhoto> $processedPhotos */
        $processedPhotos = [];
        /** @var list<string> $storedPaths */
        $storedPaths = [];

        try {
            $photos = $request->file('photos', []);

            if (is_array($photos)) {
                foreach ($photos as $photo) {
                    $processedPhotos[] = $photoProcessor->process($photo);
                }
            }

            try {
                $report = DB::transaction(function () use ($validated, $processedPhotos, $disk, $baseDirectory, &$storedPaths): AccessibilityReport {
                    $report = AccessibilityReport::create([
                        'pedestrian_segment_id' => $validated['pedestrian_segment_id'] ?? null,
                        'latitude' => $validated['latitude'] ?? null,
                        'longitude' => $validated['longitude'] ?? null,
                        'category' => ReportCategory::from((string) $validated['category']),
                        'description' => (string) $validated['description'],
                        'observed_at' => Carbon::createFromFormat('Y-m-d', (string) $validated['observed_at'])->startOfDay(),
                        'status' => ReportStatus::Pending,
                        'verified_at' => null,
                        'verified_by' => null,
                    ]);

                    $directory = $baseDirectory.'/'.now()->format('Y/m');

                    foreach ($processedPhotos as $processed) {
                        $path = $directory.'/'.Str::uuid()->toString().'.'.$processed->extension;
                        $contents = file_get_contents($processed->temporaryPath);

                        if (! is_string($contents) || $contents === '') {
                            throw new RuntimeException('Sanitized photo is empty.');
                        }

                        if (! $disk->put($path, $contents)) {
                            if ($disk->exists($path)) {
                                $disk->delete($path);
                            }

                            throw new RuntimeException('Photo could not be stored.');
                        }

                        $storedPaths[] = $path;

                        $report->attachments()->create([
                            'file_path' => $path,
                            'mime_type' => $processed->mimeType,
                            'file_size' => $processed->size,
                            'alt_text' => null,
                        ]);
                    }

                    return $report;
                });
            } catch (Throwable $exception) {
                foreach ($storedPaths as $path) {
                    $disk->delete($path);
                }

                Log::error('Accessibility report submission failed.', [
                    'exception' => $exception::class,
                ]);

                $message = 'Laporan belum dapat disimpan saat ini. Coba lagi beberapa saat lagi.';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 503);
                }

                return redirect()->route('map.index')->with('report_error', $message);
            }
        } catch (ReportPhotoProcessingException) {
            throw ValidationException::withMessages([
                'photos' => ['Foto tidak dapat diproses dengan aman. Kirim laporan tanpa foto atau coba foto lain.'],
            ]);
        } finally {
            foreach ($processedPhotos as $processed) {
                $processed->cleanup();
            }
        }

        $payload = [
            'message' => 'Laporan berhasil dikirim dan menunggu peninjauan.',
            'public_reference' => $report->public_reference,
            'status' => $report->status->value,
            'status_label' => 'Menunggu peninjauan',
            'attachments_count' => count($processedPhotos),
        ];

        if ($request->expectsJson()) {
            return response()->json($payload, 201);
        }

        return redirect()->route('map.index')->with('report_success', $payload);
    }
}
