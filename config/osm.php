<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Local OSM Import
    |--------------------------------------------------------------------------
    |
    | Import files are read from storage/app/imports only. The size limit and
    | chunk size keep memory use bounded on modest local machines.
    |
    */

    'import' => [
        'directory' => storage_path('app/imports'),
        'max_bytes' => (int) env('OSM_IMPORT_MAX_BYTES', 10 * 1024 * 1024),
        'chunk_size' => (int) env('OSM_IMPORT_CHUNK_SIZE', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | GeoJSON Endpoint
    |--------------------------------------------------------------------------
    |
    | The read-only map endpoint always applies a limit. Callers may request
    | a smaller limit, but never more than max_limit.
    |
    */

    'endpoint' => [
        'default_limit' => (int) env('OSM_ENDPOINT_DEFAULT_LIMIT', 500),
        'max_limit' => (int) env('OSM_ENDPOINT_MAX_LIMIT', 2000),
    ],

];
