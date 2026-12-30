<?php

namespace App\Http\Controllers;

use App\Enums\OsmFeatureClassification;
use App\Enums\SegmentSource;
use App\Enums\SourceElementType;
use App\Models\PedestrianSegment;
use App\Services\Osm\OsmRelevantTags;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class SegmentGeoJsonController extends Controller
{
    public function index(Request $request): Response|JsonResponse
    {
        try {
            $limit = $this->parseLimit($request);
            $bbox = $this->parseBbox($request);
            $classifications = $this->parseClassifications($request);
        } catch (InvalidArgumentException $exception) {
            return $this->errorResponse($exception->getMessage(), 422);
        }

        try {
            $query = PedestrianSegment::query()
                ->where('source', SegmentSource::Osm->value)
                ->where('is_active', true)
                ->whereNotNull('feature_classification')
                ->orderBy('id');

            if ($classifications !== []) {
                $query->whereIn('feature_classification', $classifications);
            }

            if ($bbox !== null) {
                [$minLng, $minLat, $maxLng, $maxLat] = $bbox;

                $query->whereNotNull('bbox_min_lng')
                    ->where('bbox_min_lat', '<=', $maxLat)
                    ->where('bbox_max_lat', '>=', $minLat)
                    ->where('bbox_min_lng', '<=', $maxLng)
                    ->where('bbox_max_lng', '>=', $minLng);
            }

            $features = $query
                ->limit($limit)
                ->get()
                ->map(fn (PedestrianSegment $segment): ?array => $this->toFeature($segment))
                ->filter()
                ->values()
                ->all();
        } catch (Throwable $exception) {
            Log::error('GeoJSON segment endpoint failed.', [
                'message' => $exception->getMessage(),
            ]);

            return $this->errorResponse('Data jalur belum dapat dimuat saat ini. Coba lagi beberapa saat lagi.', 503);
        }

        $payload = [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'count' => count($features),
                'limit' => $limit,
                'max_limit' => $this->maxLimit(),
                'bbox' => $bbox,
                'classifications' => $classifications,
                'source' => 'OpenStreetMap',
                'attribution' => '© kontributor OpenStreetMap',
                'license' => 'ODbL 1.0',
                'license_url' => 'https://opendatacommons.org/licenses/odbl/',
                'copyright_url' => 'https://www.openstreetmap.org/copyright',
                'disclaimer' => 'Data komunitas OpenStreetMap belum diverifikasi RuteRamah dan bukan penilaian aksesibilitas.',
            ],
        ];

        return response()
            ->json($payload, 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ->header('Content-Type', 'application/geo+json; charset=UTF-8');
    }

    private function parseLimit(Request $request): int
    {
        $raw = $request->query('limit');
        $maxLimit = $this->maxLimit();
        $defaultLimit = min($maxLimit, max(1, (int) config('osm.endpoint.default_limit', 500)));

        if ($raw === null || $raw === '') {
            return $defaultLimit;
        }

        if (! is_string($raw) || ! ctype_digit($raw) || (int) $raw < 1) {
            throw new InvalidArgumentException('Parameter limit harus berupa bilangan bulat positif.');
        }

        return min((int) $raw, $maxLimit);
    }

    private function maxLimit(): int
    {
        return max(1, (int) config('osm.endpoint.max_limit', 2000));
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    private function parseBbox(Request $request): ?array
    {
        $raw = $request->query('bbox');

        if ($raw === null || $raw === '') {
            return null;
        }

        if (! is_string($raw)) {
            throw new InvalidArgumentException('Parameter bbox harus berupa empat angka dipisahkan koma.');
        }

        $parts = explode(',', $raw);

        if (count($parts) !== 4) {
            throw new InvalidArgumentException('Parameter bbox harus berisi minLng,minLat,maxLng,maxLat.');
        }

        $values = [];

        foreach ($parts as $part) {
            $part = trim($part);

            if ($part === '' || ! is_numeric($part)) {
                throw new InvalidArgumentException('Parameter bbox harus berisi angka yang valid.');
            }

            $value = (float) $part;

            if (! is_finite($value)) {
                throw new InvalidArgumentException('Parameter bbox harus berisi angka yang valid.');
            }

            $values[] = $value;
        }

        [$minLng, $minLat, $maxLng, $maxLat] = $values;

        if ($minLng < -180 || $minLng > 180 || $maxLng < -180 || $maxLng > 180) {
            throw new InvalidArgumentException('Bujur bbox harus berada di antara -180 dan 180.');
        }

        if ($minLat < -90 || $minLat > 90 || $maxLat < -90 || $maxLat > 90) {
            throw new InvalidArgumentException('Lintang bbox harus berada di antara -90 dan 90.');
        }

        if ($minLng >= $maxLng || $minLat >= $maxLat) {
            throw new InvalidArgumentException('Nilai minimum bbox harus lebih kecil dari nilai maksimum.');
        }

        return [$minLng, $minLat, $maxLng, $maxLat];
    }

    /**
     * @return list<string>
     */
    private function parseClassifications(Request $request): array
    {
        $raw = $request->query('classification');

        if ($raw === null || $raw === '') {
            return [];
        }

        if (! is_string($raw)) {
            throw new InvalidArgumentException('Parameter classification harus berupa teks.');
        }

        $values = array_values(array_unique(array_filter(
            array_map(static fn (string $value): string => strtolower(trim($value)), explode(',', $raw)),
            static fn (string $value): bool => $value !== '',
        )));

        if ($values === []) {
            throw new InvalidArgumentException('Parameter classification harus berisi minimal satu klasifikasi.');
        }

        $allowed = OsmFeatureClassification::values();

        foreach ($values as $value) {
            if (! in_array($value, $allowed, true)) {
                throw new InvalidArgumentException("Klasifikasi tidak dikenal: {$value}.");
            }
        }

        return $values;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function toFeature(PedestrianSegment $segment): ?array
    {
        $classification = $segment->feature_classification;
        $geometry = $segment->geometry_geojson;

        if (! $classification instanceof OsmFeatureClassification) {
            return null;
        }

        if (! is_array($geometry) || ($geometry['type'] ?? null) !== 'LineString') {
            return null;
        }

        $sourceType = $segment->source_type instanceof SourceElementType
            ? $segment->source_type
            : SourceElementType::Way;
        $sourceId = (string) $segment->source_id;
        $tags = is_array($segment->source_tags) ? $segment->source_tags : [];

        return [
            'type' => 'Feature',
            'id' => $segment->id,
            'geometry' => $geometry,
            'properties' => [
                'source' => SegmentSource::Osm->value,
                'source_type' => $sourceType->value,
                'source_id' => $sourceId,
                'source_url' => "https://www.openstreetmap.org/{$sourceType->value}/{$sourceId}",
                'name' => $segment->name,
                'highway_type' => $segment->highway_type,
                'classification' => $classification->value,
                'classification_label' => $classification->label(),
                'source_updated_at' => $segment->source_updated_at?->toIso8601String(),
                'last_synced_at' => $segment->last_synced_at?->toIso8601String(),
                'tags' => OsmRelevantTags::filter($tags),
                'data_status' => 'osm_unverified',
            ],
        ];
    }

    private function errorResponse(string $message, int $status): JsonResponse
    {
        return response()->json([
            'error' => [
                'message' => $message,
            ],
        ], $status, [], JSON_UNESCAPED_UNICODE);
    }
}
