<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleAuthController;

//Main Page
Route::get('/', function () {
    return view('home');
})->name('home');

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