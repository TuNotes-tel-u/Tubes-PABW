<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotePageController;
use App\Models\Course;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');

    Route::view('/notes', 'notes.index')->name('notes.page');
    Route::get('/notes/upload', [NotePageController::class, 'create'])->name('notes.upload');
    Route::get('/notes/category/{category}', fn(string $category) => view('notes.category', [
        'category' => $category,
    ]))->name('notes.category');
    Route::get('/notes/{note}/edit', [NotePageController::class, 'edit'])->name('notes.edit');

    // Halaman Study List (modul Naufal)
    Route::view('/study-list', 'study-list.index')->name('study-list.page');

    // Halaman Detail Study List: hanya pemilik mata kuliah, selain itu 404
    Route::get('/study-list/{course}', function (string $course) {
        $course = Course::where('user_id', auth()->id())->findOrFail($course);

        return view('study-list.show', ['courseId' => $course->id]);
    })->whereNumber('course')->name('study-list.detail');

    // Halaman Notes Read (modul Afifa)
    Route::view('/readings', 'readings.index')->name('readings.index');

    // Halaman Admin: Manajemen Notifikasi (modul Naufal)
    Route::view('/admin/notifications', 'admin.notifications')
        ->middleware('admin')
        ->name('admin.notifications.page');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
