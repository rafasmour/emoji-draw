<?php

use App\Http\Controllers\Admin\AdminOverviewController;
use App\Http\Controllers\Admin\AdminSessionController;
use Illuminate\Support\Facades\Route;

// Deliberately outside `ensure.authenticated`: the admin pages must never create a guest user.
// Every route 404s while ADMIN_KEY is empty (see EnsureAdminKey).
Route::middleware('ensure.admin:enabled')->group(function () {
    Route::get('admin', [AdminSessionController::class, 'create'])->name('admin');
    Route::post('admin/login', [AdminSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('admin.login');
    Route::post('admin/logout', [AdminSessionController::class, 'destroy'])->name('admin.logout');
});

Route::get('admin/overview', AdminOverviewController::class)
    ->middleware('ensure.admin')
    ->name('admin.overview');
