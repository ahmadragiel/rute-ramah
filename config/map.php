<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Initial Map View
    |--------------------------------------------------------------------------
    |
    | Default view for the interactive map on /peta. Coordinates point to
    | Kota Depok, Jawa Barat. Override them through the local .env file.
    |
    */

    'center' => [
        'lat' => (float) env('MAP_DEFAULT_LATITUDE', -6.405031),
        'lng' => (float) env('MAP_DEFAULT_LONGITUDE', 106.817308),
    ],

    'zoom' => (int) env('MAP_DEFAULT_ZOOM', 12),
    'min_zoom' => 3,

    /*
    |--------------------------------------------------------------------------
    | Raster Tile Provider
    |--------------------------------------------------------------------------
    |
    | Standard OpenStreetMap tiles are the initial provider. Replace the URL,
    | attribution, and maximum zoom together when switching providers.
    | Review the OSM tile usage policy before production use.
    |
    */

    'tile' => [
        'url' => (string) env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => (string) env('MAP_TILE_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        'max_zoom' => (int) env('MAP_TILE_MAX_ZOOM', 19),
    ],

];
