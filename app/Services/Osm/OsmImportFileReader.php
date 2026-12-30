<?php

namespace App\Services\Osm;

use JsonException;

class OsmImportFileReader
{
    private const ALLOWED_MIME_TYPES = [
        'application/json',
        'application/x-json',
        'text/json',
        'text/plain',
    ];

    /**
     * @return list<mixed>
     */
    public function read(string $path): array
    {
        $resolvedPath = $this->resolvePath($path);
        $maxBytes = max(1, (int) config('osm.import.max_bytes', 10 * 1024 * 1024));
        $size = filesize($resolvedPath);

        if ($size === false || $size === 0) {
            throw new OsmImportFileException('File impor kosong atau ukurannya tidak dapat dibaca.');
        }

        if ($size > $maxBytes) {
            throw new OsmImportFileException("Ukuran file impor melebihi batas {$maxBytes} byte.");
        }

        $this->assertMimeType($resolvedPath);

        $contents = file_get_contents($resolvedPath);

        if ($contents === false) {
            throw new OsmImportFileException('File impor tidak dapat dibaca.');
        }

        if (strlen($contents) > $maxBytes) {
            throw new OsmImportFileException("Ukuran file impor melebihi batas {$maxBytes} byte.");
        }

        try {
            $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new OsmImportFileException('Isi file impor bukan JSON yang valid.');
        }

        if (! is_array($decoded) || ! array_key_exists('elements', $decoded)) {
            throw new OsmImportFileException('Struktur JSON impor harus memiliki properti elements.');
        }

        if (! is_array($decoded['elements']) || ! array_is_list($decoded['elements'])) {
            throw new OsmImportFileException('Properti elements pada file impor harus berupa array.');
        }

        return $decoded['elements'];
    }

    private function resolvePath(string $path): string
    {
        $path = trim($path);

        if ($path === '' || str_contains($path, "\0")) {
            throw new OsmImportFileException('Path file impor tidak valid.');
        }

        $segments = preg_split('/[\\\\\/]+/', $path) ?: [];

        if (in_array('..', $segments, true)) {
            throw new OsmImportFileException('Path traversal tidak diizinkan pada path file impor.');
        }

        $directory = realpath((string) config('osm.import.directory', storage_path('app/imports')));

        if ($directory === false || ! is_dir($directory)) {
            throw new OsmImportFileException('Direktori impor storage/app/imports belum tersedia.');
        }

        $candidate = $this->isAbsolutePath($path) ? $path : base_path($path);
        $resolved = realpath($candidate);

        if ($resolved === false || ! is_file($resolved)) {
            throw new OsmImportFileException('File impor tidak ditemukan.');
        }

        if (! $this->isWithinDirectory($resolved, $directory)) {
            throw new OsmImportFileException('File impor harus berada di dalam storage/app/imports.');
        }

        if (strtolower(pathinfo($resolved, PATHINFO_EXTENSION)) !== 'json') {
            throw new OsmImportFileException('File impor harus berekstensi .json.');
        }

        return $resolved;
    }

    private function assertMimeType(string $resolvedPath): void
    {
        if (! function_exists('finfo_open')) {
            return;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            throw new OsmImportFileException('Tipe file impor tidak dapat diperiksa.');
        }

        try {
            $mimeType = finfo_file($finfo, $resolvedPath);
        } finally {
            finfo_close($finfo);
        }

        if (! is_string($mimeType) || $mimeType === '') {
            throw new OsmImportFileException('Tipe file impor tidak dapat diperiksa.');
        }

        $mimeType = strtolower(trim(explode(';', $mimeType)[0]));

        if (! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new OsmImportFileException("Tipe file impor tidak didukung: {$mimeType}.");
        }
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\\\')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }

    private function isWithinDirectory(string $path, string $directory): bool
    {
        $normalizedPath = $this->normalizeForComparison($path);
        $normalizedDirectory = rtrim($this->normalizeForComparison($directory), DIRECTORY_SEPARATOR);

        return str_starts_with($normalizedPath, $normalizedDirectory.DIRECTORY_SEPARATOR);
    }

    private function normalizeForComparison(string $path): string
    {
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

        return DIRECTORY_SEPARATOR === '\\' ? strtolower($normalized) : $normalized;
    }
}
