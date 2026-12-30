<?php

use App\Http\Controllers\AccessibilityReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapController;
use App\Http\Middleware\LimitReportSubmissionSize;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/peta', [MapController::class, 'index'])->name('map.index');
Route::post('/laporan', [AccessibilityReportController::class, 'store'])
    ->middleware([LimitReportSubmissionSize::class, 'throttle:report-submissions'])
    ->name('reports.store');
