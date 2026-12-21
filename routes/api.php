<?php

use App\Http\Controllers\Api\AttemptController;
use App\Http\Controllers\Api\InferController;
use App\Http\Controllers\Api\MetricsController;
use App\Http\Controllers\Api\ModelController;
use App\Http\Controllers\Api\SignController;
use App\Http\Controllers\Api\SrsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/signs', [SignController::class, 'index']);
    Route::get('/models', [ModelController::class, 'index']);

    Route::get('/attempts', [AttemptController::class, 'index']);
    Route::post('/attempts', [AttemptController::class, 'store']);
    Route::get('/attempts/{attempt}', [AttemptController::class, 'show']);

    Route::post('/srs/review', [SrsController::class, 'review']);
    Route::get('/srs/due', [SrsController::class, 'due']);

    Route::get('/metrics/me', [MetricsController::class, 'me']);

    Route::post('/infer/static', [InferController::class, 'static'])->middleware('throttle:30,1');
    Route::post('/infer/sequence', [InferController::class, 'sequence'])->middleware('throttle:30,1');
});
