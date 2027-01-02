<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MineController;
use App\Http\Controllers\NameController;
use App\Http\Controllers\PictureController;
use App\Http\Controllers\SentController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\WriteController;
use App\Http\Middleware\NeverStore;
use Illuminate\Support\Facades\Route;

Route::view('/privacy', 'privacy');

// No route changes a confession, on purpose, and only Onin's own page can delete one.
// There is no limit on sending either.
Route::middleware(NeverStore::class)->group(function (): void {
    // Nobody logs in here. What a browser can open depends on the keys in its own cookie.
    Route::get('/', WelcomeController::class);
    Route::get('/name', [NameController::class, 'show']);
    Route::post('/name', [NameController::class, 'store']);
    Route::get('/write', [WriteController::class, 'show']);
    Route::post('/write', [WriteController::class, 'store']);
    Route::get('/sent', SentController::class);
    Route::get('/mine', [MineController::class, 'show']);
    Route::post('/mine/hide', [MineController::class, 'hide']);

    Route::get('/pictures/{picture}', PictureController::class)->whereUuid('picture');

    // Onin's pages. There is no way to register or to reset a password.
    Route::prefix('admin')->group(function (): void {
        Route::middleware('guest')->group(function (): void {
            Route::get('/login', [LoginController::class, 'show']);
            Route::post('/login', [LoginController::class, 'store']);
        });

        Route::middleware('auth')->group(function (): void {
            Route::get('/', [AdminController::class, 'show']);
            Route::post('/switch', [AdminController::class, 'accept']);
            Route::post('/delete', [AdminController::class, 'delete']);
            Route::get('/csv', [AdminController::class, 'csv']);
            Route::post('/logout', [LoginController::class, 'destroy']);
        });
    });
});
