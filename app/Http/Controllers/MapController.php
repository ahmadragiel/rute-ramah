<?php

namespace App\Http\Controllers;

use App\Enums\OsmFeatureClassification;
use App\Enums\ReportCategory;
use Illuminate\Contracts\View\View;

class MapController extends Controller
{
    public function index(): View
    {
        return view('pages.map', [
            'mapConfig' => array_merge(config('map'), [
                'data' => [
                    'url' => route('api.segments.index', absolute: false),
                    'default_limit' => (int) config('osm.endpoint.default_limit', 500),
                    'max_limit' => (int) config('osm.endpoint.max_limit', 2000),
                    'classifications' => OsmFeatureClassification::styles(),
                    'attribution' => '© kontributor OpenStreetMap',
                    'license' => 'ODbL 1.0',
                    'license_url' => 'https://opendatacommons.org/licenses/odbl/',
                    'copyright_url' => 'https://www.openstreetmap.org/copyright',
                ],
            ]),
            'reportConfig' => [
                'endpoint' => route('reports.store', absolute: false),
                'min_description' => (int) config('reports.description.min', 10),
                'max_description' => (int) config('reports.description.max', 1500),
                'max_photos' => (int) config('reports.photos.max_files', 3),
                'max_photo_bytes' => (int) config('reports.photos.max_bytes', 5 * 1024 * 1024),
                'allowed_mime_types' => config('reports.photos.allowed_mime_types', ['image/jpeg', 'image/png', 'image/webp']),
                'categories' => ReportCategory::options(),
                'today' => now()->toDateString(),
            ],
            'categories' => ReportCategory::options(),
            'today' => now()->toDateString(),
        ]);
    }
}
