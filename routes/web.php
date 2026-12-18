<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Models\User;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/notes', function () {
    if (! Auth::check()) {
        Auth::login(User::first());
    }
    return view('notes');
});

Route::get('/profile', function () {
    if (! Auth::check()) {
        Auth::login(User::first());
    }
    return view('profile');
});

Route::get('/admin', function () {
    if (! Auth::check()) {
        Auth::login(User::first());
    }
    return view('admin');
});

