<?php

use App\Http\Controllers\SusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:mahasiswa,penilai'])
    ->group(function (): void {
        Route::get('/sus', [SusController::class, 'index'])->name('sus.index');
        Route::post('/sus', [SusController::class, 'store'])->name('sus.store');
    });
