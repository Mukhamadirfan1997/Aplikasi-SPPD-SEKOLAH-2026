<?php

use App\Http\Controllers\CetakController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
 * Pratinjau/cetak dokumen (Fase 7). URL bertanda tangan sementara dibuat
 * oleh endpoint API /surat-tugas/{id}/cetak, sehingga tidak perlu token
 * Sanctum di halaman browser.
 */
Route::get('/cetak/surat-tugas/{suratTugas}', [CetakController::class, 'pratinjau'])
    ->middleware('signed')
    ->name('cetak.pratinjau');
