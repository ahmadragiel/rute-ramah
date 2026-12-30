<?php

namespace App\Services\Osm;

use App\Enums\OsmFeatureClassification;
use App\Enums\SegmentSource;
use App\Enums\SourceElementType;
use App\Models\PedestrianSegment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class OsmImporter
{
    public function __construct(private readonly OsmImportFileReader $reader) {}

    public function import(string $path, bool $dryRun = false, bool $force = false, ?int $limit = null): OsmImportResult
    {
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException('Limit harus berupa bilangan bulat positif.');
        }

        $elements = $this->reader->read($path);

        if ($limit !== null) {
            $elements = array_slice($elements, 0, $limit);
        }

        $result = new OsmImportResult;
        $result->total = count($elements);
        $chunkSize = max(1, min(1000, (int) config('osm.import.chunk_size', 100)));
        $seenKeys = [];

        foreach (array_chunk($elements, $chunkSize, true) as $chunk) {
            if ($dryRun) {
                $this->processChunk($chunk, true, $force, $seenKeys, $result);

                continue;
            }

            DB::transaction(function () use ($chunk, $force, &$seenKeys, $result): void {
                $this->processChunk($chunk, false, $force, $seenKeys, $result);
            });
        }

        return $result;
    }

    /**
     * @param  array<int|string, mixed>  $chunk
     * @param  array<string, bool>  $seenKeys
     */
    private function processChunk(array $chunk, bool $dryRun, bool $force, array &$seenKeys, OsmImportResult $result): void
    {
        foreach ($chunk as $key => $element) {
            $index = is_int($key) ? $key + 1 : count($result->issues) + 1;
            $type = is_array($element) && isset($element['type']) && is_string($element['type']) ? $element['type'] : null;
            $rawId = is_array($element) ? ($element['id'] ?? null) : null;
            $idLabel = is_int($rawId) || is_string($rawId) ? (string) $rawId : null;

            try {
                if ($dryRun) {
                    $this->processElement($element, $index, true, $force, $seenKeys, $result);

                    continue;
                }

                DB::transaction(function () use ($element, $index, $force, &$seenKeys, $result): void {
                    $this->processElement($element, $index, false, $force, $seenKeys, $result);
                });
            } catch (Throwable $exception) {
                Log::error('OSM element import failed.', [
                    'index' => $index,
                    'type' => $type,
                    'id' => $idLabel,
                    'message' => $exception->getMessage(),
                ]);

                $result->fail($index, $type, $idLabel, 'Gagal disimpan ke database. Periksa log aplikasi.');
            }
        }
    }

    /**
     * @param  array<string, bool>  $seenKeys
     */
    private function processElement(
        mixed $element,
        int $index,
        bool $dryRun,
        bool $force,
        array &$seenKeys,
        OsmImportResult $result
    ): void {
        $normalized = $this->validateElement($element, $index, $result);

        if ($normalized === null) {
            return;
        }

        $seenKey = $normalized['source_type']->value.':'.$normalized['source_id'];

        if (isset($seenKeys[$seenKey])) {
            $result->skip($index, 'way', $normalized['source_id'], 'Elemen duplikat dalam file impor yang sama.');

            return;
        }

        $seenKeys[$seenKey] = true;

        $existing = PedestrianSegment::withTrashed()
            ->where('source', SegmentSource::Osm->value)
            ->where('source_type', SourceElementType::Way->value)
            ->where('source_id', $normalized['source_id'])
            ->first();

        $attributes = [
            'source' => SegmentSource::Osm,
            'source_type' => SourceElementType::Way,
            'source_id' => $normalized['source_id'],
            'name' => $normalized['name'],
            'highway_type' => $normalized['highway_type'],
            'feature_classification' => $normalized['classification'],
            'geometry_geojson' => $normalized['geometry'],
            'bbox_min_lng' => $normalized['bounds']['min_lng'],
            'bbox_min_lat' => $normalized['bounds']['min_lat'],
            'bbox_max_lng' => $normalized['bounds']['max_lng'],
            'bbox_max_lat' => $normalized['bounds']['max_lat'],
            'source_tags' => $normalized['tags'],
            'source_updated_at' => $normalized['source_updated_at'],
            'last_synced_at' => now(),
        ];

        if ($existing !== null) {
            if ($existing->trashed() && ! $force) {
                $result->skip($index, 'way', $normalized['source_id'], 'Segmen OSM pernah dihapus. Gunakan --force untuk memulihkan.');

                return;
            }

            if (
                ! $force
                && $existing->source_updated_at !== null
                && $normalized['source_updated_at']->lessThan($existing->source_updated_at)
            ) {
                $result->skip($index, 'way', $normalized['source_id'], 'Timestamp sumber lebih lama dari data tersimpan. Gunakan --force untuk menimpa.');

                return;
            }

            if ($dryRun) {
                $result->updated++;

                return;
            }

            $existing->deleted_at = null;
            $existing->fill($attributes);

            if ($force) {
                $existing->is_active = true;
            }

            $existing->save();
            $result->updated++;

            return;
        }

        if ($dryRun) {
            $result->imported++;

            return;
        }

        PedestrianSegment::create([...$attributes, 'is_active' => true]);
        $result->imported++;
    }

    /**
     * @return array{
     *     source_type: SourceElementType,
     *     source_id: string,
     *     name: string|null,
     *     highway_type: string,
     *     classification: OsmFeatureClassification,
     *     geometry: array{type: string, coordinates: list<array{0: float, 1: float}>},
     *     bounds: array{min_lng: float, min_lat: float, max_lng: float, max_lat: float},
     *     tags: array<string, string>,
     *     source_updated_at: Carbon
     * }|null
     */
    private function validateElement(mixed $element, int $index, OsmImportResult $result): ?array
    {
        $type = is_array($element) && isset($element['type']) && is_string($element['type']) ? $element['type'] : null;
        $rawId = is_array($element) ? ($element['id'] ?? null) : null;
        $idLabel = is_int($rawId) || is_string($rawId) ? (string) $rawId : null;

        if (! is_array($element)) {
            return $this->skip($result, $index, $type, $idLabel, 'Elemen bukan objek JSON.');
        }

        if ($type === null || trim($type) === '') {
            return $this->skip($result, $index, $type, $idLabel, 'Tipe elemen OSM tidak tersedia.');
        }

        if ($type !== 'way') {
            return $this->skip($result, $index, $type, $idLabel, "Tipe elemen {$type} tidak didukung. Impor hanya menerima way.");
        }

        $sourceId = $this->normalizeId($rawId);

        if ($sourceId === null) {
            return $this->skip($result, $index, $type, $idLabel, 'ID elemen OSM harus berupa bilangan bulat positif.');
        }

        $rawTags = $element['tags'] ?? [];

        if (! is_array($rawTags) || ($rawTags !== [] && array_is_list($rawTags))) {
            return $this->skip($result, $index, $type, $sourceId, 'Tags OSM harus berupa objek.');
        }

        $tags = [];

        foreach ($rawTags as $tagKey => $tagValue) {
            if (! is_string($tagKey) || trim($tagKey) === '' || ! is_scalar($tagValue)) {
                return $this->skip($result, $index, $type, $sourceId, 'Tags OSM harus berisi pasangan kunci dan nilai teks yang valid.');
            }

            $tags[$tagKey] = is_bool($tagValue) ? ($tagValue ? 'true' : 'false') : (string) $tagValue;
        }

        $rawHighway = $tags['highway'] ?? null;

        if (! is_string($rawHighway) || trim($rawHighway) === '') {
            return $this->skip($result, $index, $type, $sourceId, 'Tag highway tidak tersedia.');
        }

        $highwayType = strtolower(trim($rawHighway));
        $classification = OsmFeatureClassifier::classify($highwayType, $tags);

        if ($classification === null) {
            return $this->skip($result, $index, $type, $sourceId, "Tag highway={$highwayType} atau kombinasi foot tidak termasuk cakupan impor.");
        }

        $rawGeometry = $element['geometry'] ?? null;

        if (! is_array($rawGeometry) || ! array_is_list($rawGeometry) || count($rawGeometry) < 2) {
            return $this->skip($result, $index, $type, $sourceId, 'Geometri way harus memiliki minimal dua titik.');
        }

        $coordinates = [];
        $minLng = INF;
        $maxLng = -INF;
        $minLat = INF;
        $maxLat = -INF;

        foreach ($rawGeometry as $pointIndex => $point) {
            $pointNumber = $pointIndex + 1;

            if (! is_array($point)) {
                return $this->skip($result, $index, $type, $sourceId, "Titik geometri ke-{$pointNumber} bukan objek yang valid.");
            }

            $latitude = $point['lat'] ?? null;
            $longitude = $point['lon'] ?? null;

            if (
                (! is_int($latitude) && ! is_float($latitude))
                || (! is_int($longitude) && ! is_float($longitude))
                || ! is_finite((float) $latitude)
                || ! is_finite((float) $longitude)
            ) {
                return $this->skip($result, $index, $type, $sourceId, "Titik geometri ke-{$pointNumber} harus memiliki lat dan lon berupa angka.");
            }

            $latitude = (float) $latitude;
            $longitude = (float) $longitude;

            if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                return $this->skip($result, $index, $type, $sourceId, "Koordinat titik ke-{$pointNumber} berada di luar rentang yang valid.");
            }

            $coordinates[] = [$longitude, $latitude];
            $minLng = min($minLng, $longitude);
            $maxLng = max($maxLng, $longitude);
            $minLat = min($minLat, $latitude);
            $maxLat = max($maxLat, $latitude);
        }

        if ($minLng === $maxLng && $minLat === $maxLat) {
            return $this->skip($result, $index, $type, $sourceId, 'Geometri way tidak memiliki variasi titik.');
        }

        $rawTimestamp = $element['timestamp'] ?? null;

        if (! is_string($rawTimestamp) || trim($rawTimestamp) === '') {
            return $this->skip($result, $index, $type, $sourceId, 'Timestamp sumber tidak tersedia.');
        }

        $rawTimestamp = trim($rawTimestamp);

        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})$/', $rawTimestamp) !== 1) {
            return $this->skip($result, $index, $type, $sourceId, 'Timestamp sumber tidak valid.');
        }

        try {
            $sourceUpdatedAt = Carbon::parse($rawTimestamp)->utc();
        } catch (Throwable) {
            return $this->skip($result, $index, $type, $sourceId, 'Timestamp sumber tidak valid.');
        }

        $name = isset($tags['name']) && trim($tags['name']) !== '' ? mb_substr(trim($tags['name']), 0, 255) : null;

        return [
            'source_type' => SourceElementType::Way,
            'source_id' => $sourceId,
            'name' => $name,
            'highway_type' => $highwayType,
            'classification' => $classification,
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => $coordinates,
            ],
            'bounds' => [
                'min_lng' => $minLng,
                'min_lat' => $minLat,
                'max_lng' => $maxLng,
                'max_lat' => $maxLat,
            ],
            'tags' => $tags,
            'source_updated_at' => $sourceUpdatedAt,
        ];
    }

    private function normalizeId(mixed $rawId): ?string
    {
        if (is_int($rawId) && $rawId > 0) {
            return (string) $rawId;
        }

        if (is_string($rawId) && ctype_digit($rawId) && (int) $rawId > 0) {
            return $rawId;
        }

        return null;
    }

    private function skip(OsmImportResult $result, int $index, ?string $type, ?string $id, string $reason): ?array
    {
        $result->skip($index, $type, $id, $reason);

        return null;
    }
}
