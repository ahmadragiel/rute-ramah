<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Anonymous Report Submission
    |--------------------------------------------------------------------------
    | Limits for public accessibility reports submitted from /peta. Reports
    | always start as pending and never store reporter identity fields.
    |
    */

    'submission' => [
        'rate_limit_attempts' => (int) env('REPORT_RATE_LIMIT_ATTEMPTS', 5),
        'rate_limit_decay_minutes' => (int) env('REPORT_RATE_LIMIT_DECAY_MINUTES', 10),
    ],

    'description' => [
        'min' => 10,
        'max' => 1500,
    ],

    'photos' => [
        'max_files' => 3,
        'max_kb' => 5120,
        'max_bytes' => 5 * 1024 * 1024,
        'max_dimension' => 10000,
        'max_pixels' => 40000000,
        'allowed_mime_types' => [
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
        'disk' => 'local',
        'directory' => 'report-attachments',
    ],

    'request' => [
        'max_bytes' => 18 * 1024 * 1024,
    ],

];
