<?php

namespace App\Models;

use App\Enums\ReportCategory;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccessibilityReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'public_reference',
        'pedestrian_segment_id',
        'latitude',
        'longitude',
        'category',
        'description',
        'observed_at',
        'status',
        'verified_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'category' => ReportCategory::class,
            'observed_at' => 'datetime',
            'status' => ReportStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AccessibilityReport $report): void {
            if (blank($report->public_reference)) {
                $report->public_reference = (string) Str::uuid();
            }
        });

        static::saving(function (AccessibilityReport $report): void {
            $rawLatitude = $report->getAttributes()['latitude'] ?? null;
            $rawLongitude = $report->getAttributes()['longitude'] ?? null;

            $hasLatitude = $rawLatitude !== null;
            $hasLongitude = $rawLongitude !== null;

            if ($hasLatitude !== $hasLongitude) {
                throw new InvalidArgumentException('Latitude and longitude must be provided together.');
            }

            if ($report->pedestrian_segment_id === null && ! ($hasLatitude && $hasLongitude)) {
                throw new InvalidArgumentException('A report must reference a pedestrian segment or provide coordinates.');
            }

            if ($hasLatitude && $hasLongitude) {
                if (! is_numeric($rawLatitude) || (float) $rawLatitude < -90 || (float) $rawLatitude > 90) {
                    throw new InvalidArgumentException('Latitude must be between -90 and 90.');
                }

                if (! is_numeric($rawLongitude) || (float) $rawLongitude < -180 || (float) $rawLongitude > 180) {
                    throw new InvalidArgumentException('Longitude must be between -180 and 180.');
                }
            }

            if ($report->status === ReportStatus::Verified && $report->verified_at === null) {
                throw new InvalidArgumentException('Verified reports require verified_at.');
            }
        });
    }

    public function pedestrianSegment(): BelongsTo
    {
        return $this->belongsTo(PedestrianSegment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReportAttachment::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Pending);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Verified)
            ->whereNotNull('verified_at');
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Rejected);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Resolved);
    }

    public function scopeOutdated(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Outdated);
    }
}
