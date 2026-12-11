<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\IndicatorController;
use App\Http\Controllers\Admin\RecommendationController;
use App\Http\Controllers\Admin\RuleController;
use App\Http\Controllers\Admin\SusReportController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/indicators', [IndicatorController::class, 'index'])->name('indicators.index');
        Route::put('/indicators/{indicator}', [IndicatorController::class, 'update'])->name('indicators.update');

        Route::get('/rules', [RuleController::class, 'index'])->name('rules.index');
        Route::post('/rules', [RuleController::class, 'store'])->name('rules.store');
        Route::put('/rules/{rule}', [RuleController::class, 'update'])->name('rules.update');
        Route::delete('/rules/{rule}', [RuleController::class, 'destroy'])->name('rules.destroy');
        Route::post('/rules/clone', [RuleController::class, 'cloneVersion'])->name('rules.clone');
        Route::post('/rules/{version}/activate', [RuleController::class, 'activateVersion'])->name('rules.activate');
        Route::post('/rules/{version}/freeze', [RuleController::class, 'freezeVersion'])->name('rules.freeze');
        Route::post('/rules/simulate', [RuleController::class, 'simulate'])->name('rules.simulate');

        Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
        Route::post('/recommendations', [RecommendationController::class, 'store'])->name('recommendations.store');
        Route::put('/recommendations/{recommendation}', [RecommendationController::class, 'update'])->name('recommendations.update');
        Route::delete('/recommendations/{recommendation}', [RecommendationController::class, 'destroy'])->name('recommendations.destroy');

        Route::get('/exports/validation-csv', [ExportController::class, 'validationCsv'])->name('exports.validation-csv');

        Route::get('/sus', [SusReportController::class, 'index'])->name('sus.index');
        Route::get('/sus/export', [SusReportController::class, 'exportCsv'])->name('sus.export');
    });
