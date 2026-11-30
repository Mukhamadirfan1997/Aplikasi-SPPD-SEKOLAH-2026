<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\SekolahSetting;
use App\Models\Sppd;
use App\Models\SuratTugas;
use App\Support\Terbilang;
use Illuminate\Support\Collection;

/**
 * Satu-satunya tempat menghitung nilai SPPD yang diturunkan dari Surat Tugas.
 * Dipakai oleh API Resource, pratinjau Blade, ekspor PDF, dan EksporWord.
 */
class SppdDataTurunan
{
    /**
     * Hitung nilai efektif (override ?? turunan) untuk satu SPPD.
     *
     * @return array<string, mixed>
     */
    public function nilai(Sppd $sppd): array
    {
        $sppd->loadMissing(['suratTugas.tujuanTugas', 'suratTugas.pegawai', 'tujuanTugas', 'pegawaiBersama']);
        $sekolah = SekolahSetting::first() ?? new SekolahSetting();

        $surat = $sppd->suratTugas;
        $tujuan = $sppd->tujuanTugas;

        $daftarTujuan = $surat?->tujuanTugas ?? collect();
        $urutanOtomatis = $this->urutanOtomatis($surat, $sppd);
        $daftarPegawai = $this->pegawaiEfektif($sppd, $surat, $tujuan, $daftarTujuan);

        $tanggalBerangkat = $sppd->tanggal_berangkat
            ?? $surat?->tanggal_pelaksanaan;
        $tanggalKembali = $sppd->tanggal_kembali
            ?? ($surat?->tanggal_selesai ?? $surat?->tanggal_pelaksanaan);

        $lamaHari = 1;
        if ($tanggalBerangkat && $tanggalKembali) {
            try {
                $lamaHari = Terbilang::lamaHari($tanggalBerangkat, $tanggalKembali);
            } catch (\Throwable) {
                $lamaHari = 1;
            }
        }

        $nomorTurunan = trim((string) ($surat?->nomor_surat_tugas ?? ''));
        $nomorEfektif = filled($sppd->nomor_sppd) ? (string) $sppd->nomor_sppd : $nomorTurunan;

        $pejabatNama = $tujuan?->pejabat_nama ?? $surat?->pejabat_tujuan_nama;
        $pejabatNip = $tujuan?->pejabat_nip ?? $surat?->pejabat_tujuan_nip;
        $pejabatJabatan = $tujuan?->pejabat_jabatan ?: 'Kepala Sekolah';

        $peringatan = [];

        if ($nomorTurunan === '' && ! filled($sppd->nomor_sppd)) {
            $peringatan[] = 'Nomor Surat Tugas belum diisi.';
        }

        $bentrok = $this->lembarBentrok($surat, $sppd, $urutanOtomatis);
        if ($bentrok !== null) {
            $peringatan[] = 'Lembar ke '.$bentrok.' bentrok dengan SPPD lain pada surat tugas ini.';
        }

        return [
            'nomor_sppd' => $nomorEfektif,
            'lembar_ke' => filled($sppd->lembar_ke) ? (string) $sppd->lembar_ke : (string) $urutanOtomatis,
            'urutan_otomatis' => $urutanOtomatis,
            'tempat_tujuan' => $tujuan?->nama_tempat ?? $sppd->tempat_tujuan,
            'pejabat_nama' => $pejabatNama,
            'pejabat_nip' => $pejabatNip,
            'pejabat_jabatan' => $pejabatJabatan,
            'maksud' => $surat?->maksud ?? '',
            'tanggal_berangkat' => $tanggalBerangkat,
            'tanggal_kembali' => $tanggalKembali,
            'lama_perjalanan_hari' => $lamaHari,
            'lama_perjalanan_teks' => Terbilang::lamaPerjalanan($lamaHari),
            'tempat_berangkat' => filled($sppd->tempat_berangkat) ? $sppd->tempat_berangkat : ($sekolah->nama_sekolah ?: ''),
            'tempat_dikeluarkan' => filled($sppd->tempat_dikeluarkan) ? $sppd->tempat_dikeluarkan : ($sekolah->tempat_dikeluarkan ?: ''),
            'tanggal_dikeluarkan' => $sppd->tanggal_dikeluarkan ?? $surat?->tanggal_surat,
            'tembusan_sppd' => filled($sppd->tembusan_sppd) ? $sppd->tembusan_sppd : ($sekolah->tembusan_default ?: ''),
            'pegawai' => $daftarPegawai,
            'pejabat_pemberi_perintah_nama' => $sekolah->kepala_sekolah_nama ?? '',
            'pejabat_pemberi_perintah_nip' => $sekolah->kepala_sekolah_nip ?? '',
            'tujuan_id' => $sppd->surat_tugas_tujuan_id,
            'nama_tujuan' => $tujuan?->nama_tempat,
            'override' => [
                'nomor_sppd' => filled($sppd->nomor_sppd),
                'lembar_ke' => filled($sppd->lembar_ke),
                'tanggal_berangkat' => $sppd->tanggal_berangkat !== null,
                'tanggal_kembali' => $sppd->tanggal_kembali !== null,
                'tempat_berangkat' => filled($sppd->tempat_berangkat),
                'tempat_dikeluarkan' => filled($sppd->tempat_dikeluarkan),
                'tanggal_dikeluarkan' => $sppd->tanggal_dikeluarkan !== null,
            ],
            'peringatan' => $peringatan,
        ];
    }

    /**
     * Nomor lembar otomatis berdasarkan urutan tujuan yang punya SPPD.
     */
    private function urutanOtomatis(?SuratTugas $surat, Sppd $sppd): int
    {
        if (! $surat) {
            return 1;
        }

        $idTujuanBerSppd = Sppd::query()
            ->where('surat_tugas_id', $surat->id)
            ->whereNotNull('surat_tugas_tujuan_id')
            ->pluck('surat_tugas_tujuan_id')
            ->unique()
            ->all();

        $nomor = 0;
        foreach ($surat->tujuanTugas->sortBy('urutan') as $baris) {
            if (! in_array($baris->id, $idTujuanBerSppd, true)) {
                continue;
            }

            $nomor++;

            if ((int) $baris->id === (int) $sppd->surat_tugas_tujuan_id) {
                return $nomor;
            }
        }

        return 1;
    }

    /**
     * Deteksi bentrok lembar ke akibat override pengguna.
     */
    private function lembarBentrok(?SuratTugas $surat, Sppd $sppd, int $urutanOtomatis): ?string
    {
        if (! $surat) {
            return null;
        }

        $lembarSendiri = filled($sppd->lembar_ke) ? (string) $sppd->lembar_ke : (string) $urutanOtomatis;

        $saudara = Sppd::query()
            ->where('surat_tugas_id', $surat->id)
            ->where('id', '!=', $sppd->id)
            ->get(['id', 'lembar_ke', 'surat_tugas_tujuan_id']);

        foreach ($saudara as $lain) {
            // Nomor otomatis saudara dihitung dengan urutan yang sama.
            $otomatisLain = $this->urutanUntukTujuan($surat, $lain->surat_tugas_tujuan_id);
            $lembarLain = filled($lain->lembar_ke) ? (string) $lain->lembar_ke : (string) $otomatisLain;

            if ($lembarLain === $lembarSendiri) {
                return $lembarSendiri;
            }
        }

        return null;
    }

    /**
     * Nomor urut tujuan tertentu di antara tujuan yang punya SPPD.
     */
    private function urutanUntukTujuan(SuratTugas $surat, ?int $tujuanId): int
    {
        $idTujuanBerSppd = Sppd::query()
            ->where('surat_tugas_id', $surat->id)
            ->whereNotNull('surat_tugas_tujuan_id')
            ->pluck('surat_tugas_tujuan_id')
            ->unique()
            ->all();

        $nomor = 0;
        foreach ($surat->tujuanTugas->sortBy('urutan') as $baris) {
            if (! in_array($baris->id, $idTujuanBerSppd, true)) {
                continue;
            }

            $nomor++;

            if ((int) $baris->id === (int) $tujuanId) {
                return $nomor;
            }
        }

        return 1;
    }

    /**
     * Pegawai SPPD diambil dari pivot surat tugas sesuai tujuan SPPD.
     * Pivot tanpa tujuan dianggap tujuan pertama (utama).
     *
     * @return Collection<int, Pegawai>
     */
    private function pegawaiEfektif(Sppd $sppd, ?SuratTugas $surat, $tujuan, Collection $daftarTujuan): Collection
    {
        if (! $surat) {
            return $sppd->pegawaiBersama->isNotEmpty()
                ? $sppd->pegawaiBersama
                : collect(array_filter([$sppd->pegawai]));
        }

        $idTujuan = $tujuan?->id;
        $idUtama = $daftarTujuan->first()?->id;

        $hasil = $surat->pegawai->filter(function (Pegawai $pegawai) use ($idTujuan, $idUtama): bool {
            $pivotTujuan = $pegawai->pivot->surat_tugas_tujuan_id ?? null;

            if ($idTujuan === null) {
                return true;
            }

            if ($pivotTujuan === null) {
                return (int) $idTujuan === (int) $idUtama;
            }

            return (int) $pivotTujuan === (int) $idTujuan;
        })->values();

        // Data lama yang belum punya pivot tujuan tetap ditampilkan.
        if ($hasil->isEmpty() && $sppd->pegawaiBersama->isNotEmpty()) {
            return $sppd->pegawaiBersama;
        }

        return $hasil;
    }
}
