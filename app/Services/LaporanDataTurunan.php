<?php

namespace App\Services;

use App\Models\LaporanPerjalanan;
use App\Models\SekolahSetting;
use App\Models\SuratTugas;
use App\Support\Terbilang;

/**
 * Satu-satunya tempat menghitung nilai Laporan yang diturunkan dari Surat Tugas.
 */
class LaporanDataTurunan
{
    /**
     * Hitung nilai efektif (override ?? turunan) untuk laporan perjalanan.
     *
     * @return array<string, mixed>
     */
    public function nilai(?SuratTugas $surat, ?LaporanPerjalanan $laporan, ?SekolahSetting $sekolah = null): array
    {
        $sekolah ??= SekolahSetting::first() ?? new SekolahSetting();
        $surat?->loadMissing(['pegawai', 'tujuanTugas']);

        $nomor = trim((string) ($surat?->nomor_surat_tugas ?? ''));
        $nomorTampil = $nomor !== '' ? $nomor : '....................';
        $tanggalSurat = $surat?->tanggal_surat ? Terbilang::tanggal($surat->tanggal_surat) : '';

        $dasarSuratTurunan = 'Surat Tugas Kepala '.($sekolah->nama_sekolah ?? '')
            .' Nomor '.$nomorTampil.' tanggal '.$tanggalSurat;

        $maksudTurunan = (string) ($surat?->maksud ?? '');

        $waktuTurunan = '';
        if ($surat?->tanggal_pelaksanaan) {
            $waktuTurunan = Terbilang::rentangTanggal($surat->tanggal_pelaksanaan, $surat->tanggal_selesai);
            $jam = trim((string) ($surat->jam ?? ''));
            if ($jam !== '') {
                $waktuTurunan .= ', jam '.$jam;
            }
        }

        $daerahTurunan = $surat?->tujuanTugas
            ? $surat->tujuanTugas
                ->pluck('nama_tempat')
                ->map(fn ($nilai) => trim((string) $nilai))
                ->filter()
                ->unique()
                ->implode(', ')
            : '';

        $peringatan = [];
        if ($nomor === '') {
            $peringatan[] = 'Nomor Surat Tugas belum diisi.';
        }

        return [
            'dasar_surat' => filled($laporan?->dasar_surat) ? $laporan->dasar_surat : $dasarSuratTurunan,
            'maksud_tujuan' => filled($laporan?->maksud_tujuan) ? $laporan->maksud_tujuan : $maksudTurunan,
            'waktu_pelaksanaan' => filled($laporan?->waktu_pelaksanaan) ? $laporan->waktu_pelaksanaan : $waktuTurunan,
            'daerah_tujuan' => filled($laporan?->daerah_tujuan) ? $laporan->daerah_tujuan : $daerahTurunan,
            'hadir_dalam_pertemuan' => $laporan?->hadir_dalam_pertemuan,
            'petunjuk_arahan' => $laporan?->petunjuk_arahan,
            'masalah_temuan' => $laporan?->masalah_temuan,
            'saran_tindakan' => $laporan?->saran_tindakan,
            'lain_lain' => $laporan?->lain_lain,
            'tanggal_laporan' => $laporan?->tanggal_laporan,
            'pegawai' => $surat?->pegawai ?? collect(),
            'kota_penandatanganan' => $sekolah->kota_penandatanganan,
            'nomor_surat_tugas' => $nomor,
            'override' => [
                'dasar_surat' => filled($laporan?->dasar_surat),
                'maksud_tujuan' => filled($laporan?->maksud_tujuan),
                'waktu_pelaksanaan' => filled($laporan?->waktu_pelaksanaan),
                'daerah_tujuan' => filled($laporan?->daerah_tujuan),
            ],
            'turunan' => [
                'dasar_surat' => $dasarSuratTurunan,
                'maksud_tujuan' => $maksudTurunan,
                'waktu_pelaksanaan' => $waktuTurunan,
                'daerah_tujuan' => $daerahTurunan,
            ],
            'peringatan' => $peringatan,
        ];
    }
}
