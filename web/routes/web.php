<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\DiscussionModerationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportModerationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'loginPage'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/register', [AuthController::class, 'registerPage'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/discussions', [DiscussionController::class, 'index'])->name('discussions.index');
Route::post('/discussions', [DiscussionController::class, 'store'])
    ->middleware(['auth', 'throttle:5,1'])
    ->name('discussions.store');
Route::post('/reports', [ReportController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('reports.store');
Route::get('/reports/track', [ReportController::class, 'trackingPage'])
    ->name('reports.track');
Route::post('/reports/track', [ReportController::class, 'track'])
    ->middleware('throttle:10,1')
    ->name('reports.lookup');
Route::get('/my-reports', [ReportController::class, 'mine'])
    ->middleware('auth')
    ->name('reports.mine');
Route::middleware(['auth', 'can:review-reports'])
    ->prefix('moderation')
    ->name('moderation.')
    ->group(function (): void {
        Route::get('/discussions', [DiscussionModerationController::class, 'index'])
            ->name('discussions.index');
        Route::patch('/discussions/{discussion}/status', [DiscussionModerationController::class, 'update'])
            ->name('discussions.status');
        Route::get('/reports', [ReportModerationController::class, 'index'])
            ->name('reports.index');
        Route::patch('/reports/{report}/status', [ReportModerationController::class, 'update'])
            ->name('reports.status');
    });
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
