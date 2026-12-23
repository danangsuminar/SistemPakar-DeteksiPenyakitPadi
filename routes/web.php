<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DiagnosisController;
use App\Http\Controllers\KnowledgeBaseController;
use Illuminate\Support\Facades\Route;

// Rute Publik (Petani & Tamu — tanpa login)
Route::get('/', [DiagnosisController::class, 'index'])->name('home');
Route::get('/diagnosis/form', [DiagnosisController::class, 'create'])->name('diagnosis.form');
Route::post('/diagnosis/proses', [DiagnosisController::class, 'store'])->name('diagnosis.store');
Route::get('/diagnosis/belum-terdeteksi', [DiagnosisController::class, 'inconclusive'])->name('diagnosis.inconclusive');
Route::get('/diagnosis/hasil/{id}', [DiagnosisController::class, 'show'])->name('diagnosis.show');
Route::get('/diagnosis/hasil/{id}/rincian', [DiagnosisController::class, 'details'])->name('diagnosis.details');
Route::get('/riwayat', [DiagnosisController::class, 'history'])->name('diagnosis.history');

// Rute Autentikasi (Admin / Pakar & Developer)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Rute Kelola Basis Pengetahuan (Admin / Pakar & Developer)
Route::middleware(['auth', 'role:admin,developer'])
    ->prefix('admin/basis-pengetahuan')
    ->name('admin.knowledge-base.')
    ->group(function () {
        Route::get('/', [KnowledgeBaseController::class, 'index'])->name('index');
        Route::post('/gejala', [KnowledgeBaseController::class, 'storeGejala'])->name('gejala.store');
        Route::post('/penyakit', [KnowledgeBaseController::class, 'storePenyakit'])->name('penyakit.store');
        Route::post('/obat', [KnowledgeBaseController::class, 'storeObat'])->name('obat.store');
    });

// Rute Hapus Riwayat Diagnosis (Khusus Developer)
Route::middleware(['auth', 'role:developer'])->group(function () {
    Route::delete('/riwayat/{id}', [DiagnosisController::class, 'destroy'])->name('diagnosis.destroy');
    Route::delete('/riwayat', [DiagnosisController::class, 'destroyAll'])->name('diagnosis.destroyAll');
});
