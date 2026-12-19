<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotePageController;
use App\Http\Controllers\PolicyPageController;
use App\Models\Course;
use App\Models\Note;
use App\Models\Reading;
use App\Models\Semester;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return redirect()->route(Auth::user()->isAdmin() ? 'admin.policies.page' : 'dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    // Route login di atas dipakai oleh aplikasi ini (AuthController).
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    // Admin dan Super Admin diarahkan ke halaman admin, bukan Home User.
    Route::get('/dashboard', function () {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.policies.page');
        }

        // Statistik Home hanya menghitung data milik user yang sedang login.
        $stats = [
            'courses' => Course::where('user_id', $user->id)->count(),
            'notes' => Note::where('user_id', $user->id)->where('status', 'active')->count(),
            'read' => Reading::where('user_id', $user->id)
                ->where(function ($query) {
                    $query->where('progress', '>=', 100)
                        ->orWhereIn('status', ['completed', 'selesai', 'done']);
                })->count(),
            'semesters' => Semester::where('user_id', $user->id)->count(),
        ];

        return view('dashboard', [
            'stats' => $stats,
        ]);
    })->name('dashboard');

    // Halaman Admin: Manajemen Panduan & Kebijakan Platform.
    Route::middleware('admin')->group(function () {
        Route::redirect('/admin', '/admin/panduan-kebijakan')->name('admin.dashboard');
        Route::view('/admin/panduan-kebijakan', 'admin.policies')->name('admin.policies.page');
    });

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

    // Halaman pengguna: Panduan & Kebijakan yang dibuat Admin
    Route::get('/panduan-kebijakan', [PolicyPageController::class, 'index'])->name('policies.page');

    // Halaman Notes Read (modul Afifa)
    Route::view('/readings', 'readings.index')->name('readings.index');

    // Halaman Admin: Manajemen Notifikasi (modul Naufal)
    Route::view('/admin/notifications', 'admin.notifications')
        ->middleware('admin')
        ->name('admin.notifications.page');

    // Halaman Profil (modul Afifa)
    Route::view('/profile', 'profile')->name('profile.page');

    // Halaman Admin: Badge & Reward (modul Afifa)
    Route::view('/admin/badges', 'admin')->middleware('admin')->name('admin.badges.page');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
