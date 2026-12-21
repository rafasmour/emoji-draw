<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Profile\PlayerProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['ensure.authenticated'])->group(function () {
    Route::get('/', function () {
        return Inertia::render('welcome');
    })->name('home');

    Route::get('profile/{user}', [PlayerProfileController::class, 'show'])->name('profile.show');
});
$serverIp = gethostbyname(php_uname('n'));
Route::redirect('/app/*', "wss://{$serverIp}:8080/app");

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store'])
        ->name('register.store');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('ensure.not.guest')
        ->name('logout');
});

require __DIR__.'/settings.php';
require __DIR__.'/room.php';
require __DIR__.'/admin.php';
