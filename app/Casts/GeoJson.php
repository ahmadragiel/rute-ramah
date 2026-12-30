<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use JsonException;

/**
 * @implements CastsAttributes<array<string, mixed>|null, array<string, mixed>|string|null>
 */
class GeoJson implements CastsAttributes
{
    private const TYPES = [
        'Point',
        'MultiPoint',
        'LineString',
        'MultiLineString',
        'Polygon',
        'MultiPolygon',
        'GeometryCollection',
    ];

    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Stored GeoJSON is not valid JSON.', 0, $exception);
        }

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Stored GeoJSON must decode to an object.');
        }

        return $decoded;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            try {
                $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new InvalidArgumentException('GeoJSON must be valid JSON.', 0, $exception);
            }
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException('GeoJSON must be an array.');
        }

        self::assertValidGeometry($value);

        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function assertValidGeometry(array $geometry): void
    {
        $type = $geometry['type'] ?? null;

        if (! is_string($type) || ! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('GeoJSON type must be a supported geometry type.');
        }

        if ($type === 'GeometryCollection') {
            $geometries = $geometry['geometries'] ?? null;

            if (! is_array($geometries) || ! array_is_list($geometries) || $geometries === []) {
                throw new InvalidArgumentException('GeometryCollection requires a non-empty geometries array.');
            }

            foreach ($geometries as $child) {
                if (! is_array($child)) {
                    throw new InvalidArgumentException('GeometryCollection entries must be geometry objects.');
                }

                self::assertValidGeometry($child);
            }

            return;
        }

        $coordinates = $geometry['coordinates'] ?? null;

        if (! is_array($coordinates) || ! array_is_list($coordinates) || $coordinates === []) {
            throw new InvalidArgumentException("{$type} requires a non-empty coordinates array.");
        }

        switch ($type) {
            case 'Point':
                self::assertPosition($coordinates);
                break;
            case 'MultiPoint':
                self::assertPositions($coordinates, 1);
                break;
            case 'LineString':
                self::assertPositions($coordinates, 2);
                break;
            case 'MultiLineString':
                self::assertMultiLineString($coordinates);
                break;
            case 'Polygon':
                self::assertPolygon($coordinates);
                break;
            case 'MultiPolygon':
                self::assertMultiPolygon($coordinates);
                break;
        }
    }

    private static function assertMultiLineString(mixed $lines): void
    {
        if (! is_array($lines) || ! array_is_list($lines) || $lines === []) {
            throw new InvalidArgumentException('MultiLineString requires at least one line.');
        }

        foreach ($lines as $line) {
            self::assertPositions($line, 2);
        }
    }

    private static function assertPolygon(mixed $polygon): void
    {
        if (! is_array($polygon) || ! array_is_list($polygon) || $polygon === []) {
            throw new InvalidArgumentException('Polygon requires at least one linear ring.');
        }

        foreach ($polygon as $ring) {
            self::assertLinearRing($ring);
        }
    }

    private static function assertMultiPolygon(mixed $polygons): void
    {
        if (! is_array($polygons) || ! array_is_list($polygons) || $polygons === []) {
            throw new InvalidArgumentException('MultiPolygon requires at least one polygon.');
        }

        foreach ($polygons as $polygon) {
            self::assertPolygon($polygon);
        }
    }

    private static function assertLinearRing(mixed $ring): void
    {
        self::assertPositions($ring, 4);

        $first = $ring[0];
        $last = $ring[array_key_last($ring)];

        if ((float) $first[0] !== (float) $last[0] || (float) $first[1] !== (float) $last[1]) {
            throw new InvalidArgumentException('GeoJSON polygon rings must be closed.');
        }
    }

    private static function assertPositions(mixed $positions, int $minimum): void
    {
        if (! is_array($positions) || ! array_is_list($positions) || count($positions) < $minimum) {
            throw new InvalidArgumentException("GeoJSON coordinates must contain at least {$minimum} position(s).");
        }

        foreach ($positions as $position) {
            self::assertPosition($position);
        }
    }

    private static function assertPosition(mixed $position): void
    {
        if (! is_array($position) || ! array_is_list($position) || count($position) < 2) {
            throw new InvalidArgumentException('GeoJSON positions must contain longitude and latitude.');
        }

        foreach ($position as $coordinate) {
            if (! is_int($coordinate) && ! is_float($coordinate)) {
                throw new InvalidArgumentException('GeoJSON coordinates must be numeric.');
            }

            if (! is_finite((float) $coordinate)) {
                throw new InvalidArgumentException('GeoJSON coordinates must be finite numbers.');
            }
        }

        $longitude = (float) $position[0];
        $latitude = (float) $position[1];

        if ($longitude < -180 || $longitude > 180) {
            throw new InvalidArgumentException('GeoJSON longitude must be between -180 and 180.');
        }

        if ($latitude < -90 || $latitude > 90) {
            throw new InvalidArgumentException('GeoJSON latitude must be between -90 and 90.');
        }
    }
}
