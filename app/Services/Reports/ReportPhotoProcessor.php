<?php

namespace App\Services\Reports;

use Illuminate\Http\UploadedFile;
use Throwable;

class ReportPhotoProcessor
{
    private const ALLOWED_TYPES = [
        'image/jpeg' => ['extension' => 'jpg', 'image_type' => IMAGETYPE_JPEG],
        'image/png' => ['extension' => 'png', 'image_type' => IMAGETYPE_PNG],
        'image/webp' => ['extension' => 'webp', 'image_type' => IMAGETYPE_WEBP],
    ];

    private const PNG_KEEP_CHUNKS = ['IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS'];

    private const WEBP_KEEP_CHUNKS = ['VP8X', 'VP8 ', 'VP8L', 'ALPH'];

    /**
     * @return array{mime: string, extension: string, width: int, height: int, size: int}
     */
    public function inspect(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new ReportPhotoProcessingException('Berkas foto tidak dapat dibaca.');
        }

        $size = filesize($path);

        if ($size === false || $size < 1) {
            throw new ReportPhotoProcessingException('Berkas foto kosong.');
        }

        $maxBytes = $this->maxBytes();

        if ($size > $maxBytes) {
            throw new ReportPhotoProcessingException('Ukuran foto melebihi batas 5 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($path);

        if (! is_string($detectedMime) || ! isset(self::ALLOWED_TYPES[$detectedMime])) {
            throw new ReportPhotoProcessingException('Format foto harus JPEG, PNG, atau WebP.');
        }

        $imageInfo = @getimagesize($path);

        if (! is_array($imageInfo) || ! isset($imageInfo[0], $imageInfo[1], $imageInfo[2])) {
            throw new ReportPhotoProcessingException('Isi berkas bukan gambar yang valid.');
        }

        $expected = self::ALLOWED_TYPES[$detectedMime];

        if ((int) $imageInfo[2] !== $expected['image_type']) {
            throw new ReportPhotoProcessingException('Tipe berkas tidak sesuai dengan isi gambar.');
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        $maxDimension = max(1, (int) config('reports.photos.max_dimension', 10000));
        $maxPixels = max(1, (int) config('reports.photos.max_pixels', 40000000));

        if ($width < 1 || $height < 1 || $width > $maxDimension || $height > $maxDimension || ($width * $height) > $maxPixels) {
            throw new ReportPhotoProcessingException('Dimensi foto terlalu besar untuk diproses.');
        }

        return [
            'mime' => $detectedMime,
            'extension' => $expected['extension'],
            'width' => $width,
            'height' => $height,
            'size' => $size,
        ];
    }

    public function process(UploadedFile $file): ProcessedReportPhoto
    {
        $source = $file->getRealPath();

        if ($source === false) {
            throw new ReportPhotoProcessingException('Berkas foto sementara tidak ditemukan.');
        }

        $meta = $this->inspect($source);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'rr-photo-');

        if ($temporaryPath === false) {
            throw new ReportPhotoProcessingException('Berkas sementara untuk foto tidak dapat dibuat.');
        }

        $drivers = [];

        if (extension_loaded('imagick') && class_exists(\Imagick::class)) {
            $drivers[] = 'imagick';
        }

        if (extension_loaded('gd')) {
            $drivers[] = 'gd';
        }

        $drivers[] = 'pure';

        $lastError = null;

        foreach ($drivers as $driver) {
            try {
                $sanitized = match ($driver) {
                    'imagick' => $this->sanitizeWithImagick($source, $temporaryPath, $meta['mime']),
                    'gd' => $this->sanitizeWithGd($source, $temporaryPath, $meta['mime']),
                    default => $this->sanitizeWithPurePhp($source, $temporaryPath, $meta['mime']),
                };

                if (! $sanitized) {
                    continue;
                }

                $output = $this->inspect($temporaryPath);

                if (
                    $output['mime'] !== $meta['mime']
                    || $output['width'] !== $meta['width']
                    || $output['height'] !== $meta['height']
                ) {
                    throw new ReportPhotoProcessingException('Hasil pemrosesan foto tidak sesuai dengan gambar asli.');
                }

                $this->assertMetadataRemoved($temporaryPath, $meta['mime']);

                return new ProcessedReportPhoto(
                    temporaryPath: $temporaryPath,
                    mimeType: $meta['mime'],
                    extension: $meta['extension'],
                    size: $output['size'],
                    width: $output['width'],
                    height: $output['height'],
                );
            } catch (Throwable $exception) {
                $lastError = $exception;
            }
        }

        @unlink($temporaryPath);

        throw new ReportPhotoProcessingException(
            'Foto tidak dapat diproses dengan aman untuk menghapus metadata.',
            0,
            $lastError instanceof Throwable ? $lastError : null,
        );
    }

    private function maxBytes(): int
    {
        return max(1, (int) config('reports.photos.max_bytes', 5 * 1024 * 1024));
    }

    private function sanitizeWithImagick(string $inputPath, string $outputPath, string $mime): bool
    {
        if (! extension_loaded('imagick') || ! class_exists(\Imagick::class)) {
            return false;
        }

        $imagick = null;

        try {
            $imagick = new \Imagick;
            $imagick->readImage($inputPath);
            $imagick->setIteratorIndex(0);
            $imagick->stripImage();

            if ($mime === 'image/jpeg') {
                $imagick->setImageFormat('jpeg');
                $imagick->setImageCompressionQuality(86);
            } elseif ($mime === 'image/png') {
                $imagick->setImageFormat('png');
                $imagick->setOption('png:compression-level', '6');
            } elseif ($mime === 'image/webp') {
                $imagick->setImageFormat('webp');
                $imagick->setImageCompressionQuality(86);
            } else {
                return false;
            }

            $imagick->writeImage($outputPath);

            return is_file($outputPath) && filesize($outputPath) > 0;
        } catch (Throwable) {
            return false;
        } finally {
            if ($imagick instanceof \Imagick) {
                $imagick->clear();
                $imagick->destroy();
            }
        }
    }

    private function sanitizeWithGd(string $inputPath, string $outputPath, string $mime): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($inputPath),
            'image/png' => @imagecreatefrompng($inputPath),
            'image/webp' => function_exists('imagewebp') ? @imagecreatefromwebp($inputPath) : false,
            default => false,
        };

        if (! $image) {
            return false;
        }

        try {
            if ($mime !== 'image/jpeg' && ! imageistruecolor($image)) {
                imagepalettetotruecolor($image);
            }

            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }

            $written = match ($mime) {
                'image/jpeg' => @imagejpeg($image, $outputPath, 86),
                'image/png' => @imagepng($image, $outputPath, 6),
                'image/webp' => function_exists('imagewebp') ? @imagewebp($image, $outputPath, 86) : false,
                default => false,
            };

            return (bool) $written && is_file($outputPath) && filesize($outputPath) > 0;
        } finally {
            imagedestroy($image);
        }
    }

    private function sanitizeWithPurePhp(string $inputPath, string $outputPath, string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => $this->sanitizeJpeg($inputPath, $outputPath),
            'image/png' => $this->sanitizePng($inputPath, $outputPath),
            'image/webp' => $this->sanitizeWebp($inputPath, $outputPath),
            default => false,
        };
    }

    private function sanitizeJpeg(string $inputPath, string $outputPath): bool
    {
        $data = file_get_contents($inputPath);

        if (! is_string($data) || strlen($data) < 4 || substr($data, 0, 2) !== "\xFF\xD8") {
            return false;
        }

        $length = strlen($data);
        $position = 2;
        $output = "\xFF\xD8";
        $sawScan = false;
        $sawEnd = false;

        while ($position < $length) {
            if (ord($data[$position]) !== 0xFF) {
                return false;
            }

            while ($position < $length && ord($data[$position]) === 0xFF) {
                $position++;
            }

            if ($position >= $length) {
                return false;
            }

            $marker = ord($data[$position]);
            $position++;

            if ($marker === 0x00) {
                return false;
            }

            if ($marker === 0xD9) {
                $output .= "\xFF\xD9";
                $sawEnd = true;
                break;
            }

            if (($marker >= 0xD0 && $marker <= 0xD7) || $marker === 0x01) {
                $output .= "\xFF".chr($marker);

                continue;
            }

            if ($position + 2 > $length) {
                return false;
            }

            $segmentLength = (ord($data[$position]) << 8) | ord($data[$position + 1]);

            if ($segmentLength < 2 || $position + $segmentLength > $length) {
                return false;
            }

            $segment = "\xFF".chr($marker).substr($data, $position, $segmentLength);
            $position += $segmentLength;

            if ($marker === 0xDA) {
                $sawScan = true;
                $output .= $segment;
                $scanStart = $position;

                while ($position < $length) {
                    if (ord($data[$position]) !== 0xFF) {
                        $position++;

                        continue;
                    }

                    if ($position + 1 >= $length) {
                        $position = $length;
                        break;
                    }

                    $next = ord($data[$position + 1]);

                    if ($next === 0x00 || ($next >= 0xD0 && $next <= 0xD7)) {
                        $position += 2;

                        continue;
                    }

                    if ($next === 0xFF) {
                        $position++;

                        continue;
                    }

                    break;
                }

                $output .= substr($data, $scanStart, $position - $scanStart);

                continue;
            }

            if (($marker >= 0xE0 && $marker <= 0xEF) || $marker === 0xFE) {
                continue;
            }

            $output .= $segment;
        }

        if (! $sawScan || ! $sawEnd || $position !== $length) {
            return false;
        }

        return file_put_contents($outputPath, $output) !== false;
    }

    private function sanitizePng(string $inputPath, string $outputPath): bool
    {
        $data = file_get_contents($inputPath);

        if (! is_string($data) || strlen($data) < 33 || substr($data, 0, 8) !== "\x89PNG\r\n\x1A\n") {
            return false;
        }

        $length = strlen($data);
        $position = 8;
        $output = "\x89PNG\r\n\x1A\n";
        $sawHeader = false;
        $sawData = false;
        $sawEnd = false;

        while ($position + 12 <= $length) {
            $chunkLength = unpack('N', substr($data, $position, 4));

            if (! is_array($chunkLength) || ! isset($chunkLength[1])) {
                return false;
            }

            $chunkLength = (int) $chunkLength[1];
            $type = substr($data, $position + 4, 4);
            $chunkEnd = $position + 12 + $chunkLength;

            if ($chunkEnd > $length) {
                return false;
            }

            $chunkData = substr($data, $position + 8, $chunkLength);
            $storedCrc = substr($data, $position + 8 + $chunkLength, 4);

            if (! hash_equals(hash('crc32b', $type.$chunkData), bin2hex($storedCrc))) {
                return false;
            }

            $position = $chunkEnd;

            if ($type === 'IHDR') {
                if ($sawHeader || $chunkLength !== 13) {
                    return false;
                }

                $sawHeader = true;
            }

            if ($type === 'IDAT') {
                $sawData = true;
            }

            if ($type === 'IEND') {
                if ($chunkLength !== 0) {
                    return false;
                }

                $sawEnd = true;
            }

            if (in_array($type, self::PNG_KEEP_CHUNKS, true)) {
                $output .= substr($data, $position - 12 - $chunkLength, 12 + $chunkLength);

                continue;
            }

            $isCritical = (ord($type[0]) & 0x20) === 0;

            if ($isCritical) {
                return false;
            }
        }

        if (! $sawHeader || ! $sawData || ! $sawEnd || $position !== $length) {
            return false;
        }

        return file_put_contents($outputPath, $output) !== false;
    }

    private function sanitizeWebp(string $inputPath, string $outputPath): bool
    {
        $data = file_get_contents($inputPath);

        if (! is_string($data) || strlen($data) < 20 || substr($data, 0, 4) !== 'RIFF' || substr($data, 8, 4) !== 'WEBP') {
            return false;
        }

        $riffSize = unpack('V', substr($data, 4, 4));

        if (! is_array($riffSize) || ! isset($riffSize[1])) {
            return false;
        }

        $end = 8 + (int) $riffSize[1];

        if ($end > strlen($data) || $end < 20) {
            return false;
        }

        $position = 12;
        $chunks = '';
        $sawImage = false;

        while ($position + 8 <= $end) {
            $fourcc = substr($data, $position, 4);
            $sizeInfo = unpack('V', substr($data, $position + 4, 4));

            if (! is_array($sizeInfo) || ! isset($sizeInfo[1])) {
                return false;
            }

            $chunkSize = (int) $sizeInfo[1];
            $dataStart = $position + 8;

            if ($dataStart + $chunkSize > $end) {
                return false;
            }

            $chunkData = substr($data, $dataStart, $chunkSize);
            $position = $dataStart + $chunkSize + ($chunkSize % 2);

            if (in_array($fourcc, ['ANIM', 'ANMF'], true)) {
                return false;
            }

            if ($fourcc === 'VP8X') {
                if ($chunkSize < 10) {
                    return false;
                }

                $flags = ord($chunkData[0]) & ~(0x20 | 0x08 | 0x04);
                $chunks .= $this->webpChunk('VP8X', chr($flags).substr($chunkData, 1));

                continue;
            }

            if (! in_array($fourcc, self::WEBP_KEEP_CHUNKS, true)) {
                continue;
            }

            if ($fourcc === 'VP8 ' || $fourcc === 'VP8L') {
                $sawImage = true;
            }

            $chunks .= $this->webpChunk($fourcc, $chunkData);
        }

        if (! $sawImage || $position !== $end) {
            return false;
        }

        $body = 'WEBP'.$chunks;
        $output = 'RIFF'.pack('V', strlen($body)).$body;

        return file_put_contents($outputPath, $output) !== false;
    }

    private function webpChunk(string $fourcc, string $data): string
    {
        return $fourcc.pack('V', strlen($data)).$data.(strlen($data) % 2 === 1 ? "\x00" : '');
    }

    private function assertMetadataRemoved(string $path, string $mime): void
    {
        $data = file_get_contents($path);

        if (! is_string($data) || $data === '') {
            throw new ReportPhotoProcessingException('Berkas hasil pemrosesan foto tidak dapat dibaca.');
        }

        $clean = match ($mime) {
            'image/jpeg' => ! $this->jpegContainsMetadata($data),
            'image/png' => $this->pngHasOnlyAllowedChunks($data),
            'image/webp' => $this->webpHasOnlyAllowedChunks($data),
            default => false,
        };

        if (! $clean) {
            throw new ReportPhotoProcessingException('Metadata foto belum berhasil dihapus.');
        }
    }

    private function jpegContainsMetadata(string $data): bool
    {
        $length = strlen($data);
        $position = 2;

        if ($length < 4 || substr($data, 0, 2) !== "\xFF\xD8") {
            return true;
        }

        while ($position < $length) {
            if (ord($data[$position]) !== 0xFF) {
                return true;
            }

            while ($position < $length && ord($data[$position]) === 0xFF) {
                $position++;
            }

            if ($position >= $length) {
                return true;
            }

            $marker = ord($data[$position]);
            $position++;

            if ($marker === 0xD9) {
                return false;
            }

            if (($marker >= 0xE0 && $marker <= 0xEF) || $marker === 0xFE) {
                return true;
            }

            if (($marker >= 0xD0 && $marker <= 0xD7) || $marker === 0x01) {
                continue;
            }

            if ($position + 2 > $length) {
                return true;
            }

            $segmentLength = (ord($data[$position]) << 8) | ord($data[$position + 1]);

            if ($segmentLength < 2 || $position + $segmentLength > $length) {
                return true;
            }

            $position += $segmentLength;

            if ($marker === 0xDA) {
                while ($position < $length) {
                    if (ord($data[$position]) !== 0xFF) {
                        $position++;

                        continue;
                    }

                    if ($position + 1 >= $length) {
                        return true;
                    }

                    $next = ord($data[$position + 1]);

                    if ($next === 0x00 || ($next >= 0xD0 && $next <= 0xD7)) {
                        $position += 2;

                        continue;
                    }

                    if ($next === 0xFF) {
                        $position++;

                        continue;
                    }

                    break;
                }
            }
        }

        return true;
    }

    private function pngHasOnlyAllowedChunks(string $data): bool
    {
        if (strlen($data) < 33 || substr($data, 0, 8) !== "\x89PNG\r\n\x1A\n") {
            return false;
        }

        $length = strlen($data);
        $position = 8;

        while ($position + 12 <= $length) {
            $chunkLength = unpack('N', substr($data, $position, 4));

            if (! is_array($chunkLength) || ! isset($chunkLength[1])) {
                return false;
            }

            $chunkLength = (int) $chunkLength[1];
            $type = substr($data, $position + 4, 4);
            $position += 12 + $chunkLength;

            if ($position > $length || ! in_array($type, self::PNG_KEEP_CHUNKS, true)) {
                return false;
            }
        }

        return $position === $length;
    }

    private function webpHasOnlyAllowedChunks(string $data): bool
    {
        if (strlen($data) < 20 || substr($data, 0, 4) !== 'RIFF' || substr($data, 8, 4) !== 'WEBP') {
            return false;
        }

        $riffSize = unpack('V', substr($data, 4, 4));

        if (! is_array($riffSize) || ! isset($riffSize[1])) {
            return false;
        }

        $end = 8 + (int) $riffSize[1];

        if ($end !== strlen($data)) {
            return false;
        }

        $position = 12;

        while ($position + 8 <= $end) {
            $fourcc = substr($data, $position, 4);
            $sizeInfo = unpack('V', substr($data, $position + 4, 4));

            if (! is_array($sizeInfo) || ! isset($sizeInfo[1])) {
                return false;
            }

            $chunkSize = (int) $sizeInfo[1];
            $dataStart = $position + 8;

            if ($dataStart + $chunkSize > $end) {
                return false;
            }

            $chunkData = substr($data, $dataStart, $chunkSize);

            if (! in_array($fourcc, self::WEBP_KEEP_CHUNKS, true)) {
                return false;
            }

            if ($fourcc === 'VP8X' && (ord($chunkData[0]) & (0x20 | 0x08 | 0x04)) !== 0) {
                return false;
            }

            $position = $dataStart + $chunkSize + ($chunkSize % 2);
        }

        return $position === $end;
    }
}
