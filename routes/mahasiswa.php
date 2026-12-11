<?php

use App\Http\Controllers\Mahasiswa\DashboardController;
use App\Http\Controllers\Mahasiswa\EvaluationController;
use App\Http\Controllers\Mahasiswa\EvidenceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:mahasiswa'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::post('/evidences/{indicator}', [EvidenceController::class, 'store'])->name('evidences.store');
        Route::get('/evaluations', [EvaluationController::class, 'show'])->name('evaluations.show');
        Route::post('/evaluations/run', [EvaluationController::class, 'run'])->name('evaluations.run');
    });
