<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeywordExplorerController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('keywords', KeywordExplorerController::class)
        ->middleware('throttle:30,1')
        ->name('keywords');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
