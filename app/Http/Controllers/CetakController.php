<?php

namespace App\Http\Controllers;

use App\Models\SekolahSetting;
use App\Models\SuratTugas;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pratinjau/cetak dokumen (Fase 7). Route dilindungi tanda tangan URL
 * sementara yang dibuat oleh endpoint API /surat-tugas/{id}/cetak.
 */
class CetakController extends Controller
{
    /**
     * Render pratinjau Surat Tugas, SPPD (depan/belakang), dan Laporan.
     */
    public function pratinjau(Request $request, SuratTugas $suratTugas): View
    {
        $suratTugas->load(['tujuanTugas', 'pegawai', 'sppd.pengikut', 'sppd.pegawaiBersama', 'sppd.tujuanTugas', 'laporanPerjalanan']);
        $sekolah = SekolahSetting::first() ?? new SekolahSetting();

        // Pilihan awal dokumen, mis. ?dokumen=sppd atau ?dokumen=laporan.
        $dokumen = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('dokumen', '')))));

        return view('cetak.pratinjau', [
            'surat' => $suratTugas,
            'sekolah' => $sekolah,
            'dokumenTerpilih' => $dokumen ?: ['surat_tugas', 'sppd', 'laporan'],
        ]);
    }
}
