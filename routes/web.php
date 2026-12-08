<?php

use App\Http\Controllers\AhpController;
use App\Http\Controllers\AlternativeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CriterionController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SensitivityController;
use App\Http\Controllers\TopsisController;
use App\Models\Alternative;
use App\Models\Criterion;
use Illuminate\Support\Facades\Route;

// ===== Halaman pengguna (tanpa login) =====
Route::get('/', [RecommendationController::class, 'index'])->name('home');
Route::post('/rekomendasi', [RecommendationController::class, 'store'])->name('recommendation.store');
Route::get('/rekomendasi/{log}', [RecommendationController::class, 'show'])->name('recommendation.show');
Route::get('/rekomendasi/{log}/pdf', [ReportController::class, 'pdf'])->name('recommendation.pdf');
Route::get('/rekomendasi/{log}/cetak', [ReportController::class, 'print'])->name('recommendation.print');

// ===== Login & logout =====
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ===== Halaman admin: semua WAJIB login (middleware 'auth') =====
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', function () {
        return view('admin.dashboard', [
            'alternativeCount' => Alternative::count(),
            'criterionCount'   => Criterion::count(),
        ]);
    })->name('dashboard');

    // CRUD iPhone
    Route::resource('alternatives', AlternativeController::class)->except(['show']);

    // CRUD kriteria
    Route::resource('criteria', CriterionController::class)
        ->except(['show'])
        ->parameters(['criteria' => 'criterion']);

    // Modul AHP
    Route::get('/ahp', [AhpController::class, 'index'])->name('ahp.index');
    Route::post('/ahp', [AhpController::class, 'store'])->name('ahp.store');

    // Modul TOPSIS
    Route::get('/topsis', [TopsisController::class, 'index'])->name('topsis.index');

    // Analisis sensitivitas bobot
    Route::get('/sensitivity', [SensitivityController::class, 'index'])->name('sensitivity.index');

    // Laporan (riwayat rekomendasi)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
});
