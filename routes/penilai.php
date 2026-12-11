<?php

use App\Http\Controllers\Penilai\DashboardController;
use App\Http\Controllers\Penilai\VerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:penilai'])
    ->prefix('penilai')
    ->name('penilai.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/evidences/{evidence}', [VerificationController::class, 'show'])->name('evidences.show');
        Route::post('/evidences/{evidence}/verify', [VerificationController::class, 'verify'])->name('evidences.verify');
        Route::post('/evidences/{evidence}/return', [VerificationController::class, 'returnForRevision'])->name('evidences.return');
        Route::post('/students/{student}/evaluate', [VerificationController::class, 'evaluateStudent'])->name('students.evaluate');
    });
