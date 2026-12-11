<?php

use App\Http\Controllers\Pakar\BlindValidationController;
use App\Http\Controllers\Pakar\RuleReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:pakar'])
    ->prefix('pakar')
    ->name('pakar.')
    ->group(function (): void {
        Route::get('/dashboard', [BlindValidationController::class, 'index'])->name('dashboard');
        Route::get('/cases/{caseId}', [BlindValidationController::class, 'show'])->name('cases.show');
        Route::post('/cases/{caseId}/judgment', [BlindValidationController::class, 'storeJudgment'])->name('cases.judgment');
        Route::post('/cases/{caseId}/discrepancy-notes', [BlindValidationController::class, 'storeDiscrepancyNotes'])->name('cases.discrepancy');
        Route::get('/cases/{caseId}/evidences/{indicatorCode}/download', [BlindValidationController::class, 'downloadSnapshot'])->name('cases.download');

        Route::get('/rules', [RuleReviewController::class, 'index'])->name('rules.index');
        Route::post('/rules/{version}/approve', [RuleReviewController::class, 'approve'])->name('rules.approve');
    });
