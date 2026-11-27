<?php

use App\Http\Controllers\CetakController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
 * Halaman utama diarahkan ke aplikasi Vue. Sebelumnya route ini menampilkan
 * halaman selamat datang Laravel, sehingga perangkat LAN yang membuka
 * http://IP-HOST:PORT melihat halaman bawaan, bukan aplikasi SPPD.
 */
Route::get('/', fn () => redirect('/app/'));

/*
 * Cadangan gambar (logo/stempel) bila symlink public/storage tidak tersedia
 * (umum di Windows tanpa hak khusus). Route ini hanya melayani baca berkas di
 * dalam storage/app/public.
 */
Route::get('/storage/{jalur}', function (string $jalur) {
    if ($jalur === '' || str_contains($jalur, "\0") || preg_match('#(^|/)\.\.(/|$)#', $jalur)) {
        abort(404);
    }

    $disk = Storage::disk('public');
    if (! $disk->exists($jalur)) {
        abort(404);
    }

    $akar = realpath($disk->path(''));
    $berkas = realpath($disk->path($jalur));

    if ($akar === false || $berkas === false || ! str_starts_with($berkas, $akar)) {
        abort(404);
    }

    return response()->file($berkas, ['Cache-Control' => 'public, max-age=3600']);
})->where('jalur', '.*')->name('storage.lokal');

/*
 * Pratinjau/cetak dokumen (Fase 7). URL bertanda tangan sementara dibuat
 * oleh endpoint API /surat-tugas/{id}/cetak, sehingga tidak perlu token
 * Sanctum di halaman browser.
 */
Route::get('/cetak/surat-tugas/{suratTugas}', [CetakController::class, 'pratinjau'])
    ->middleware('signed')
    ->name('cetak.pratinjau');
