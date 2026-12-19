<?php

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\PolicyController;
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

// Panduan & Kebijakan Platform (modul Admin)
// Route utama memakai URI & nama sesuai spesifikasi; alias slug disediakan
// agar mudah dipanggil dari aplikasi/UI tanpa spasi dan karakter khusus.
Route::get('Panduan & Kebijakan', [PolicyController::class, 'index'])
    ->name('Panduan & Kebijakan.index');
Route::post('Panduan & Kebijakan', [PolicyController::class, 'store'])
    ->name('Panduan & Kebijakan.store');
Route::get('Panduan & Kebijakan/{policy}', [PolicyController::class, 'show'])
    ->name('Panduan & Kebijakan.show');
Route::match(['put', 'patch'], 'Panduan & Kebijakan/{policy}', [PolicyController::class, 'update'])
    ->name('Panduan & Kebijakan.update');
Route::delete('Panduan & Kebijakan/{policy}', [PolicyController::class, 'destroy'])
    ->name('Panduan & Kebijakan.destroy');

// Alias slug: URI yang sama tanpa spasi/karakter khusus untuk aplikasi & UI.
Route::get('panduan-kebijakan', [PolicyController::class, 'index'])
    ->name('panduan-kebijakan.index');
Route::post('panduan-kebijakan', [PolicyController::class, 'store'])
    ->name('panduan-kebijakan.store');
Route::get('panduan-kebijakan/{policy}', [PolicyController::class, 'show'])
    ->name('panduan-kebijakan.show');
Route::match(['put', 'patch'], 'panduan-kebijakan/{policy}', [PolicyController::class, 'update'])
    ->name('panduan-kebijakan.update');

// Penghitung baca untuk halaman panduan pengguna (dipanggil saat dokumen dibuka).
Route::post('panduan-baca/{policy}', [PolicyController::class, 'markRead'])
    ->name('panduan-baca.read');

// Jumlah panduan aktif yang belum dibaca user login (badge ikon pesan).
Route::get('panduan-belum-dibaca', [PolicyController::class, 'unreadCount'])
    ->middleware('auth:sanctum')
    ->name('panduan-belum-dibaca.index');

// Panduan aktif untuk user login, lengkap dengan status baca dan flag pop-up awal.
Route::get('panduan-pengguna', [PolicyController::class, 'userPolicies'])
    ->middleware('auth:sanctum')
    ->name('panduan-pengguna.index');

// Tandai pop-up Panduan & Kebijakan pertama sudah pernah ditampilkan.
Route::post('panduan-intro-dilihat', [PolicyController::class, 'markIntroSeen'])
    ->middleware('auth:sanctum')
    ->name('panduan-intro-dilihat.store');
Route::delete('panduan-kebijakan/{policy}', [PolicyController::class, 'destroy'])
    ->name('panduan-kebijakan.destroy');

// Profil pengguna (modul Afifa): hanya profil milik user yang login
Route::apiResource('profiles', \App\Http\Controllers\Api\ProfileController::class)
    ->middleware('auth:sanctum');

// Admin: Badge & Reward (modul Afifa)
Route::middleware(['auth:sanctum', 'admin'])->controller(\App\Http\Controllers\Api\AdminManagementController::class)->group(function () {
    Route::get('badges', 'badges')->name('badges.index');
    Route::post('badges', 'storeBadge')->name('badges.store');
    Route::get('badges/{badge}', 'showBadge')->name('badges.show');
    Route::match(['put', 'patch'], 'badges/{badge}', 'updateBadge')->name('badges.update');
    Route::delete('badges/{badge}', 'destroyBadge')->name('badges.destroy');
});
