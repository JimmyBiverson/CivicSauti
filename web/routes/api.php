<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\ReportController;
use App\Models\Report;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('api.v1.auth.register');
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('api.v1.auth.login');

    Route::get('/categories', fn () => response()->json([
        'data' => Report::CATEGORIES,
    ]))->name('api.v1.categories');

    Route::post('/anonymous/reports', [ReportController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('api.v1.anonymous-reports.store');
    Route::post('/anonymous/reports/track', [ReportController::class, 'track'])
        ->middleware('throttle:10,1')
        ->name('api.v1.anonymous-reports.track');
    Route::get('/discussions', [DiscussionController::class, 'index'])
        ->name('api.v1.discussions.index');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->middleware('abilities:auth:logout')
            ->name('api.v1.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])
            ->middleware('abilities:profile:read')
            ->name('api.v1.auth.me');
        Route::get('/reports/mine', [ReportController::class, 'mine'])
            ->middleware('abilities:reports:read')
            ->name('api.v1.reports.mine');
        Route::post('/reports', [ReportController::class, 'store'])
            ->middleware(['abilities:reports:write', 'throttle:5,1'])
            ->name('api.v1.reports.store');
        Route::post('/discussions', [DiscussionController::class, 'store'])
            ->middleware(['abilities:discussions:write', 'throttle:5,1'])
            ->name('api.v1.discussions.store');
    });
});
