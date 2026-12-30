<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class SegmentAssessment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'pedestrian_segment_id',
        'sidewalk_presence',
        'surface_type',
        'width_cm',
        'incline_percent',
        'curb_ramp',
        'tactile_paving',
        'obstruction_status',
        'crossing_type',
        'notes',
        'source',
        'observed_at',
        'status',
        'verified_at',
        'verified_by',
        'valid_until',
    ];

    protected function casts(): array
    {
        return [
            'sidewalk_presence' => 'boolean',
            'width_cm' => 'decimal:1',
            'incline_percent' => 'decimal:2',
            'curb_ramp' => 'boolean',
            'tactile_paving' => 'boolean',
            'observed_at' => 'datetime',
            'status' => AssessmentStatus::class,
            'verified_at' => 'datetime',
            'valid_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SegmentAssessment $assessment): void {
            if ($assessment->status === AssessmentStatus::Verified && $assessment->verified_at === null) {
                throw new InvalidArgumentException('Verified assessments require verified_at.');
            }
        });
    }

    public function pedestrianSegment(): BelongsTo
    {
        return $this->belongsTo(PedestrianSegment::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', AssessmentStatus::Pending);
    }

    public function scopeVerified(Builder $query): Builder
    {
        $now = now();

        return $query->where('status', AssessmentStatus::Verified)
            ->whereNotNull('verified_at')
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>', $now);
            });
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', AssessmentStatus::Rejected);
    }

    public function scopeOutdated(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $query) use ($now): void {
            $query->where('status', AssessmentStatus::Outdated)
                ->orWhere(function (Builder $query) use ($now): void {
                    $query->where('status', AssessmentStatus::Verified)
                        ->whereNotNull('valid_until')
                        ->where('valid_until', '<=', $now);
                });
        });
    }

    public function isCurrentlyVerified(): bool
    {
        return $this->status === AssessmentStatus::Verified
            && $this->verified_at !== null
            && ($this->valid_until === null || $this->valid_until->isFuture());
    }
}
