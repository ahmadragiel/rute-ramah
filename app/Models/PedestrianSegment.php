<?php

namespace App\Models;

use App\Casts\GeoJson;
use App\Enums\OsmFeatureClassification;
use App\Enums\SegmentSource;
use App\Enums\SourceElementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class PedestrianSegment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'source',
        'source_type',
        'source_id',
        'name',
        'highway_type',
        'feature_classification',
        'geometry_geojson',
        'bbox_min_lng',
        'bbox_min_lat',
        'bbox_max_lng',
        'bbox_max_lat',
        'source_tags',
        'source_updated_at',
        'last_synced_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'source' => SegmentSource::class,
            'source_type' => SourceElementType::class,
            'feature_classification' => OsmFeatureClassification::class,
            'geometry_geojson' => GeoJson::class,
            'bbox_min_lng' => 'decimal:7',
            'bbox_min_lat' => 'decimal:7',
            'bbox_max_lng' => 'decimal:7',
            'bbox_max_lat' => 'decimal:7',
            'source_tags' => 'array',
            'source_updated_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PedestrianSegment $segment): void {
            $sourceId = $segment->source_id;

            if ($segment->source === SegmentSource::Osm && ($segment->source_type === null || $sourceId === null || trim((string) $sourceId) === '')) {
                throw new InvalidArgumentException('OSM segments require source_type and source_id.');
            }
        });
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(SegmentAssessment::class);
    }

    public function accessibilityReports(): HasMany
    {
        return $this->hasMany(AccessibilityReport::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
