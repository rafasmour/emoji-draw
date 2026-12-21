<?php

use App\Http\Controllers\Settings\AvatarController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Guests may change their nickname; everything else is account-only.
Route::middleware('auth')->group(function () {
    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'ensure.not.guest'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('settings/avatar', [AvatarController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('avatar.update');
    Route::delete('settings/avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');
    Route::get('/settings/preferences', [PreferencesController::class, 'edit'])
        ->name('settings.preferences');
    Route::get('settings/appearance', function () {
        return Inertia::render('settings/appearance');
    })->name('appearance.edit');
});

// Guests are real users, so they can keep their sound preferences too.
Route::middleware('auth')->group(function () {
    Route::patch('settings/preferences', [PreferencesController::class, 'update'])
        ->name('preferences.update');
});
