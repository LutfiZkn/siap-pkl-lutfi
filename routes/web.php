<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Admin\AdminManagementController;
use App\Http\Controllers\Admin\AdminAccountHistoryController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\FieldManagementController;
use App\Http\Controllers\Admin\ApplicationManagementController;
use App\Http\Controllers\Admin\SuperAdminDashboardController;
use App\Http\Controllers\Peserta\ApplicationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        Route::get('/admin/dashboard', [SuperAdminDashboardController::class, 'index'])
            ->name('admin.dashboard');

        Route::post('/admin/logout', [AdminAuthController::class, 'logout'])
            ->name('admin.logout');

        //pengelolaan pengajuan PKL
        Route::get('/admin/applications', [ApplicationManagementController::class, 'index'])
            ->name('admin.applications.index');

        Route::get('/admin/applications/{application}', [ApplicationManagementController::class, 'show'])
            ->name('admin.applications.show');

        Route::get('admin/applications/{application}/documents/{document}', [ApplicationManagementController::class, 'downloadDocument'])
            ->name('admin.applications.documents.download');

        Route::patch('/admin/applications/{application}/status', [ApplicationManagementController::class, 'updateStatus'])
            ->name('admin.applications.update-status');

        // Pindahkan anggota pengajuan
        Route::patch('/admin/applications/{application}/move-members', [ApplicationManagementController::class, 'moveMembers'])
            ->name('admin.applications.move-members');

        //admin instansi/super admin bisa mengubah kuota
        Route::patch('/admin/fields/{field}/quota', [FieldManagementController::class, 'updateQuota'])
            ->name('admin.fields.update-quota');

        Route::get('/admin/fields', [FieldManagementController::class, 'index'])
            ->name('admin.fields.quota-index');
    });

//Manajemen Admin (Super Admin Only)
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/admins', [AdminManagementController::class, 'index'])
            ->name('admins.index');

        Route::get('/admins/create', [AdminManagementController::class, 'create'])
            ->name('admins.create');

        Route::post('/admins', [AdminManagementController::class, 'store'])
            ->name('admins.store');
        
        Route::get('/admins/{admin}/edit', [AdminManagementController::class, 'edit'])
            ->name('admins.edit');

        Route::put('/admins/{admin}', [AdminManagementController::class, 'update'])
            ->name('admins.update');

        Route::patch('/admins/{admin}/status', [AdminManagementController::class, 'toggleStatus'])
            ->name('admins.toggle-status');

        Route::delete('/admins/{admin}', [AdminManagementController::class,'destroy'])
            ->name('admins.destroy');

        Route::get('/admin-histories', [AdminAccountHistoryController::class, 'index'])
            ->name('histories.index');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');

        // Kelola Bidang
        Route::get('/fields', [FieldManagementController::class, 'index'])
            ->name('fields.index');

        Route::get('/fields/create', [FieldManagementController::class, 'create'])
            ->name('fields.create');

        Route::post('/fields', [FieldManagementController::class, 'store'])
            ->name('fields.store');

        Route::get('/fields/{field}/edit', [FieldManagementController::class, 'edit'])
            ->name('fields.edit');

        Route::put('/fields/{field}', [FieldManagementController::class, 'update'])
            ->name('fields.update');

        Route::patch('/fields/{field}/status', [FieldManagementController::class, 'toggleStatus'])
            ->name('fields.toggle-status');

        Route::delete('/fields/{field}', [FieldManagementController::class, 'destroy'])
            ->name('fields.destroy');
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

//Logout Peserta
Route::post('/logout', function (Request $request) {
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

//pengajuan PKL peserta
Route::middleware(['auth', 'role:peserta'])
    ->prefix('peserta')
    ->name('peserta.')
    ->group(function () {
        Route::get('/applications', [ApplicationController::class, 'index'])
            ->name('applications.index');

        Route::get('/applications/create', [ApplicationController::class, 'create'])
            ->name('applications.create');

        Route::post('/applications', [ApplicationController::class, 'store'])
            ->name('applications.store');

        Route::get('/applications/{application}', [ApplicationController::class, 'show'])
            ->name('applications.show');

        Route::get('/applications/{application}/edit', [ApplicationController::class, 'edit'])
            ->name('applications.edit');

        Route::put('/applications/{application}', [ApplicationController::class, 'update'])
            ->name('applications.update');
    });