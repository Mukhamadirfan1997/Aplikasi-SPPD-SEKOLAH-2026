<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\EksporController;
use App\Http\Controllers\Api\PegawaiController;
use App\Http\Controllers\Api\SekolahSettingController;
use App\Http\Controllers\Api\ServerInfoController;
use App\Http\Controllers\Api\SppdController;
use App\Http\Controllers\Api\SuratTugasController;
use App\Http\Controllers\Api\TujuanController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Endpoint publik: health check untuk sidecar dan first-run setup.
 */
Route::get('/ping', function (Request $request) {
    return response()->json([
        'status' => 'ok',
        'waktu' => now()->toIso8601String(),
    ]);
});

Route::get('/register/status', [AuthController::class, 'status']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

/*
 * Seluruh endpoint lain memerlukan token Sanctum.
 */
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/ganti-password', [AuthController::class, 'gantiPassword']);
    Route::put('/akun', [AuthController::class, 'perbaruiAkun']);

    Route::get('/pengaturan-sekolah', [SekolahSettingController::class, 'index']);
    Route::put('/pengaturan-sekolah', [SekolahSettingController::class, 'update']);
    Route::post('/pengaturan-sekolah/logo', [SekolahSettingController::class, 'unggahGambar']);

    // Didaftarkan sebelum apiResource agar tidak tertangkap route {pegawai}.
    Route::get('/pegawai/template', [PegawaiController::class, 'template']);
    Route::post('/pegawai/import', [PegawaiController::class, 'import']);
    Route::apiResource('/pegawai', PegawaiController::class);

    // Master Tempat Tujuan (Fase 9b). Didaftarkan sebelum apiResource
    // agar /tujuan/template dan /tujuan/import tidak dianggap {tujuan}.
    Route::get('/tujuan/template', [TujuanController::class, 'template']);
    Route::post('/tujuan/import', [TujuanController::class, 'import']);
    Route::apiResource('/tujuan', TujuanController::class);

    Route::apiResource('/surat-tugas', SuratTugasController::class)
        ->parameters(['surat-tugas' => 'surat_tugas']);
    Route::post('/surat-tugas/{surat_tugas}/buat-sppd', [SuratTugasController::class, 'buatSppd']);
    Route::get('/surat-tugas/{surat_tugas}/laporan', [SuratTugasController::class, 'laporan']);
    Route::put('/surat-tugas/{surat_tugas}/laporan', [SuratTugasController::class, 'simpanLaporan']);
    Route::get('/surat-tugas/{surat_tugas}/cetak', [SuratTugasController::class, 'cetak']);

    Route::apiResource('/sppd', SppdController::class);

    // Cadangan .zip: GET dipertahankan untuk kompatibilitas, POST dipakai UI baru.
    Route::match(['get', 'post'], '/backup', [BackupController::class, 'backup']);
    Route::get('/backup/daftar', [BackupController::class, 'daftar']);
    Route::post('/restore', [BackupController::class, 'restore']);

    // Alamat LAN komputer host untuk halaman Pengaturan.
    Route::get('/server-info', [ServerInfoController::class, 'index']);

    // Ekspor PDF/Word (Fase 8) dari template cetak yang sama dengan pratinjau.
    Route::get('/surat-tugas/{surat_tugas}/ekspor/pdf', [EksporController::class, 'pdf']);
    Route::get('/surat-tugas/{surat_tugas}/ekspor/docx', [EksporController::class, 'docx']);
});
