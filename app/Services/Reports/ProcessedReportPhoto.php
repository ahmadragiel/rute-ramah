<?php

namespace App\Services\Reports;

final class ProcessedReportPhoto
{
    public function __construct(
        public readonly string $temporaryPath,
        public readonly string $mimeType,
        public readonly string $extension,
        public readonly int $size,
        public readonly int $width,
        public readonly int $height,
    ) {}

    public function cleanup(): void
    {
        if (is_file($this->temporaryPath)) {
            @unlink($this->temporaryPath);
        }
    }
}
