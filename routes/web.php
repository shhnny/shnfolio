<?php

use App\Http\Controllers\Dashboard\ExpertiseController;
use App\Http\Controllers\Dashboard\ProjectController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', PortfolioController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    // Expertise management
    Route::middleware('portfolio.owner')
        ->prefix('dashboard/expertises')
        ->name('dashboard.expertises.')
        ->controller(ExpertiseController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/reorder', 'reorder')->name('reorder');
            Route::put('/{expertise}', 'update')->name('update');
            Route::delete('/{expertise}', 'destroy')->name('destroy');
        });

    // Project management
    Route::middleware('portfolio.owner')
        ->prefix('dashboard/projects')
        ->name('dashboard.projects.')
        ->controller(ProjectController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/reorder', 'reorder')->name('reorder');
            Route::put('/{project}', 'update')->name('update');
            Route::delete('/{project}', 'destroy')->name('destroy');
        });
});

require __DIR__.'/settings.php';
