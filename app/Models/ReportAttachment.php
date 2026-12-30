<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReportAttachment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'accessibility_report_id',
        'file_path',
        'mime_type',
        'file_size',
        'alt_text',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function accessibilityReport(): BelongsTo
    {
        return $this->belongsTo(AccessibilityReport::class);
    }
}
