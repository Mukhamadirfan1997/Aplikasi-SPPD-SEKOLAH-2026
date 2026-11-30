<?php

namespace Database\Seeders;

use App\Models\LaporanPerjalanan;
use App\Models\Pegawai;
use App\Models\SekolahSetting;
use App\Models\Sppd;
use App\Models\SuratTugas;
use App\Models\SuratTugasTujuan;
use App\Models\Tujuan;
use Illuminate\Database\Seeder;

class SuratTugasSeeder extends Seeder
{
    /**
     * Isi surat tugas contoh dengan dua tujuan, SPPD turunan per tujuan,
     * dan laporan yang nilainya mengikuti Surat Tugas.
     */
    public function run(): void
    {
        $sekolah = SekolahSetting::firstOrFail();
        $this->call(TujuanSeeder::class);

        $tujuanKecamatan = Tujuan::cariNama('Kantor Kecamatan Rejoso');
        $tujuanSmp = Tujuan::cariNama('SMP Negeri 1 Rejoso');
        $tujuanUtama = $tujuanKecamatan->nama_tempat;

        $suratTugas = SuratTugas::updateOrCreate(
            ['nomor_surat_tugas' => '421.3/021/DPD/2026'],
            [
                'tanggal_surat' => '2026-04-18',
                'maksud' => 'Sosialisasi SINDARA',
                'hari' => 'Sabtu',
                'tanggal_pelaksanaan' => '2026-04-18',
                'tanggal_selesai' => null,
                'jam' => '09.00 s/d selesai',
                // Kolom lama dipertahankan sebagai snapshot tujuan utama.
                'tempat' => $tujuanUtama,
                'tembusan' => $sekolah->tembusan_default,
                'pejabat_tujuan_nama' => $tujuanKecamatan->pejabat_nama,
                'pejabat_tujuan_nip' => $tujuanKecamatan->pejabat_nip,
                'status' => 'draf',
            ]
        );

        $barisKecamatan = SuratTugasTujuan::updateOrCreate(
            ['surat_tugas_id' => $suratTugas->id, 'urutan' => 1],
            [
                'tujuan_id' => $tujuanKecamatan->id,
                'nama_tempat' => $tujuanKecamatan->nama_tempat,
                'pejabat_nama' => $tujuanKecamatan->pejabat_nama,
                'pejabat_nip' => $tujuanKecamatan->pejabat_nip,
                'pejabat_jabatan' => $tujuanKecamatan->pejabat_jabatan,
            ]
        );

        $barisSmp = SuratTugasTujuan::updateOrCreate(
            ['surat_tugas_id' => $suratTugas->id, 'urutan' => 2],
            [
                'tujuan_id' => $tujuanSmp->id,
                'nama_tempat' => $tujuanSmp->nama_tempat,
                'pejabat_nama' => $tujuanSmp->pejabat_nama,
                'pejabat_nip' => $tujuanSmp->pejabat_nip,
                'pejabat_jabatan' => $tujuanSmp->pejabat_jabatan,
            ]
        );

        $tugas = [
            'Guru Kelas',
            'Guru Kelas',
            'Guru PAI',
            'Guru Kelas',
            'Guru PJOK',
            'Guru Kelas',
            'Guru',
            'Guru Kelas',
        ];

        $daftarPegawai = Pegawai::orderBy('id')->get();
        $pivot = [];

        foreach ($daftarPegawai as $index => $pegawai) {
            // Lima pegawai ke Kecamatan, tiga pegawai ke SMP.
            $tujuanPegawai = $index < 5 ? $barisKecamatan : $barisSmp;

            $pivot[$pegawai->id] = [
                'tugas' => $tugas[$index] ?? 'Guru',
                'urutan' => $index + 1,
                'tempat_tujuan' => $tujuanPegawai->nama_tempat,
                'surat_tugas_tujuan_id' => $tujuanPegawai->id,
            ];
        }

        $suratTugas->pegawai()->sync($pivot);

        // SPPD lama tanpa tujuan dihapus agar contoh tidak dobel; data pengguna
        // tidak pernah dihapus oleh tombol Buat SPPD.
        $suratTugas->sppd()->delete();

        foreach ([$barisKecamatan, $barisSmp] as $baris) {
            $anggota = $daftarPegawai->filter(
                fn (Pegawai $pegawai) => ($pivot[$pegawai->id]['surat_tugas_tujuan_id'] ?? null) === $baris->id
            );

            Sppd::create([
                'surat_tugas_id' => $suratTugas->id,
                'surat_tugas_tujuan_id' => $baris->id,
                'pegawai_id' => $anggota->first()?->id,
                'nomor_sppd' => null,
                'lembar_ke' => null,
                'kode_no' => null,
                'alat_angkut' => 'Sepeda Motor',
                'tempat_berangkat' => null,
                'tempat_tujuan' => $baris->nama_tempat,
                'tanggal_berangkat' => null,
                'tanggal_kembali' => null,
                'lama_perjalanan_hari' => 1,
                'instansi_beban' => $sekolah->nama_sekolah,
                'mata_anggaran' => 'BOSP',
                'keterangan_lain' => null,
                'tempat_dikeluarkan' => null,
                'tanggal_dikeluarkan' => null,
                'tembusan_sppd' => "1. {$sekolah->tembusan_default}\n2. ....................\n3. ....................",
            ]);
        }

        LaporanPerjalanan::updateOrCreate(
            ['surat_tugas_id' => $suratTugas->id],
            [
                // Nilai turunan dibiarkan NULL agar selalu mengikuti Surat Tugas.
                'dasar_surat' => null,
                'maksud_tujuan' => null,
                'waktu_pelaksanaan' => null,
                'daerah_tujuan' => null,
                'hadir_dalam_pertemuan' => 'Camat Rejoso dan perangkat kecamatan',
                'petunjuk_arahan' => 'Menindaklanjuti hasil sosialisasi di masing-masing sekolah',
                'masalah_temuan' => '-',
                'saran_tindakan' => 'Mengkoordinasikan kembali jadwal pendampingan',
                'lain_lain' => '-',
                'tanggal_laporan' => '2026-04-20',
            ]
        );
    }
}
