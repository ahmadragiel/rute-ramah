<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

class LimitReportSubmissionSize
{
    public function handle(Request $request, Closure $next): Response
    {
        $maxBytes = max(1, (int) config('reports.request.max_bytes', 18 * 1024 * 1024));
        $contentLength = (int) ($request->header('Content-Length') ?? $request->server('CONTENT_LENGTH', 0));

        if ($contentLength > $maxBytes) {
            return $this->tooLargeResponse($request);
        }

        $uploadedBytes = $this->uploadedBytes($request->allFiles());

        if ($uploadedBytes > $maxBytes) {
            return $this->tooLargeResponse($request);
        }

        return $next($request);
    }

    /**
     * @param  array<string|int, mixed>  $files
     */
    private function uploadedBytes(array $files): int
    {
        $total = 0;

        foreach ($files as $file) {
            if (is_array($file)) {
                $total += $this->uploadedBytes($file);

                continue;
            }

            if ($file instanceof UploadedFile) {
                $size = $file->getSize();
                $total += is_int($size) && $size > 0 ? $size : 0;
            }
        }

        return $total;
    }

    private function tooLargeResponse(Request $request): Response
    {
        $message = 'Ukuran kiriman terlalu besar. Maksimal 3 foto dengan ukuran 5 MB per foto.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => [
                    'photos' => [$message],
                ],
            ], 413);
        }

        return response($message, 413, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
