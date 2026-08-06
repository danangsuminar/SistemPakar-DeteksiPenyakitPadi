<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DiagnosisController;

Route::get('/', [DiagnosisController::class, 'index'])->name('home');
Route::get('/diagnosis/form', [DiagnosisController::class, 'create'])->name('diagnosis.form');
Route::post('/diagnosis/proses', [DiagnosisController::class, 'store'])->name('diagnosis.store');
Route::get('/diagnosis/hasil/{id}', [DiagnosisController::class, 'show'])->name('diagnosis.show');
Route::get('/diagnosis/hasil/{id}/rincian', [DiagnosisController::class, 'details'])->name('diagnosis.details');
Route::get('/riwayat', [DiagnosisController::class, 'history'])->name('diagnosis.history');
Route::delete('/riwayat/{id}', [DiagnosisController::class, 'destroy'])->name('diagnosis.destroy');
Route::delete('/riwayat', [DiagnosisController::class, 'destroyAll'])->name('diagnosis.destroyAll');
