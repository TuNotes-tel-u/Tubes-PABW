<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReadingController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\AdminManagementController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('readings/board', [ReadingController::class, 'board']);
    Route::apiResource('readings', ReadingController::class);

    Route::apiResource('profiles', ProfileController::class);

    Route::get('badges', [AdminManagementController::class, 'badges']);
    Route::get('badges/{badge}', [AdminManagementController::class, 'showBadge']);
    Route::post('badges', [AdminManagementController::class, 'storeBadge']);
    Route::put('badges/{badge}', [AdminManagementController::class, 'updateBadge']);
    Route::patch('badges/{badge}', [AdminManagementController::class, 'updateBadge']);
    Route::delete('badges/{badge}', [AdminManagementController::class, 'destroyBadge']);
});
