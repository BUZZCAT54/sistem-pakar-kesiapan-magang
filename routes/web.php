<?php

use App\Http\Controllers\EvidenceDownloadController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::post('/preferences/reduced-motion', [PreferenceController::class, 'updateReducedMotion'])
    ->name('preferences.reduced-motion');

Route::get('/dashboard', function (Request $request) {
    return redirect($request->user()->dashboardPath());
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/evidences/{evidence}/download', EvidenceDownloadController::class)
        ->name('evidences.download');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

foreach (['mahasiswa', 'penilai', 'pakar', 'admin', 'sus'] as $module) {
    $routeFile = __DIR__."/{$module}.php";
    if (file_exists($routeFile)) {
        require $routeFile;
    }
}

require __DIR__.'/auth.php';
