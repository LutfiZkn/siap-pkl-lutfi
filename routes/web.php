<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\AdminAuthController;

//Main Page
Route::get('/', function () {
    return view('home');
    })->name('home');

//Proses Login Admin
Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->name('admin.login.submit');

//Dashboard Peserta
Route::view('/dashboard', 'dashboard')
    ->middleware('auth')
    ->name('dashboard');

//Dashboard Admin
Route::middleware(['auth', 'role:admin_instansi,super_admin'])
    ->group(function () {
        Route::view('/admin/dashboard', 'admin/dashboard')
            ->name('admin.dashboard');

        Route::post('/admin/logout', [AdminAuthController::class, 'logout'])
            ->name('admin.logout');
    });

//Login Peserta
Route::get('/login', function() {
    return view('auth.login');
})->name('login');

//Login Admin
Route::get('/admin/login', function() {
    return view('auth.admin_login');
})->name('admin.login');

//GOAuth Peserta
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
    ->name('google.redirect');
    
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->name('google.callback');