<?php

use App\Http\Controllers\SegmentGeoJsonController;
use Illuminate\Support\Facades\Route;

Route::get('/segments', [SegmentGeoJsonController::class, 'index'])->name('api.segments.index');
