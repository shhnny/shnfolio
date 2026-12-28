<?php

use App\Http\Controllers\ContactSubmissionController;
use App\Http\Controllers\Dashboard\ExpertiseController;
use App\Http\Controllers\Dashboard\InboxController;
use App\Http\Controllers\Dashboard\OverviewController;
use App\Http\Controllers\Dashboard\ProjectController;
use App\Http\Controllers\GitHubActivityController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', PortfolioController::class)->name('home');
Route::get('/github-activity', GitHubActivityController::class)
    ->name('github.activity');
Route::post('/contact', [ContactSubmissionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', OverviewController::class)
        ->middleware('portfolio.owner')
        ->name('dashboard');

    Route::middleware('portfolio.owner')
        ->prefix('dashboard/inbox')
        ->name('dashboard.inbox.')
        ->controller(InboxController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('/{contact}/read', 'markAsRead')->name('read');
        });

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

    // project management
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
