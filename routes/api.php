<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\ReadingController;
use Illuminate\Support\Facades\Route;

// Notes (TuNotes, modul Reeyhan)
Route::apiResource('notes', NoteController::class)
    ->only(['index', 'store', 'show', 'update', 'destroy']);

Route::apiResource('categories', CategoryController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->middleware('auth:sanctum');

// Readings (modul Afifa)
Route::get('readings/board', [ReadingController::class, 'board'])
    ->middleware('auth:sanctum')
    ->name('api.readings.board');

Route::apiResource('readings', ReadingController::class)
    ->names('api.readings')
    ->middleware('auth:sanctum');

// Study List / mata kuliah (modul Naufal)
// Privat: wajib login, dan controller hanya mengembalikan data milik user tersebut.
Route::apiResource('study-list', \App\Http\Controllers\Api\CourseController::class)
    ->parameters(['study-list' => 'course'])
    ->middleware('auth:sanctum');

// Detail Study List: catatan & tugas per mata kuliah (modul Naufal)
Route::apiResource('study-list.entries', \App\Http\Controllers\Api\CourseEntryController::class)
    ->parameters(['study-list' => 'course'])
    ->middleware('auth:sanctum');

Route::apiResource('semesters', \App\Http\Controllers\Api\SemesterController::class)
    ->only(['index', 'store'])
    ->middleware('auth:sanctum');

// Admin: Manajemen Notifikasi (modul Naufal)
Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::apiResource('notifications', \App\Http\Controllers\Api\Admin\NotificationController::class);
});
