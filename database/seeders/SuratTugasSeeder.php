<?php

namespace Database\Seeders;

use App\Models\LaporanPerjalanan;
use App\Models\Pegawai;
use App\Models\SekolahSetting;
use App\Models\Sppd;
use App\Models\SuratTugas;
use Illuminate\Database\Seeder;

class SuratTugasSeeder extends Seeder
{
    /**
     * Isi satu surat tugas contoh beserta SPPD dan laporannya.
     */
    public function run(): void
    {
        $sekolah = SekolahSetting::firstOrFail();

        $suratTugas = SuratTugas::firstOrCreate(
            ['nomor_surat_tugas' => '421.3/021/DPD/2026'],
            [
                'tanggal_surat' => '2026-04-18',
                'maksud' => 'Sosialisasi SINDARA',
                'hari' => 'Sabtu',
                'tanggal_pelaksanaan' => '2026-04-18',
                'tanggal_selesai' => null,
                'jam' => '09.00 s/d selesai',
                'tempat' => 'Kantor Kecamatan Rejoso',
                'tembusan' => $sekolah->tembusan_default,
                'pejabat_tujuan_nama' => 'CAMAT REJOSO',
                'pejabat_tujuan_nip' => '197001011998031002',
                'status' => 'draf',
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
            $pivot[$pegawai->id] = [
                'tugas' => $tugas[$index] ?? 'Guru',
                'urutan' => $index + 1,
            ];
        }

        $suratTugas->pegawai()->sync($pivot);

        foreach ($daftarPegawai as $pegawai) {
            Sppd::firstOrCreate(
                [
                    'surat_tugas_id' => $suratTugas->id,
                    'pegawai_id' => $pegawai->id,
                ],
                [
                    'nomor_sppd' => '090/SPPD/'.str_pad((string) $pegawai->id, 3, '0', STR_PAD_LEFT).'/2026',
                    'lembar_ke' => null,
                    'kode_no' => null,
                    'alat_angkut' => 'Sepeda Motor',
                    'tempat_berangkat' => $sekolah->nama_sekolah,
                    'tempat_tujuan' => $suratTugas->tempat,
                    'tanggal_berangkat' => $suratTugas->tanggal_pelaksanaan,
                    'tanggal_kembali' => $suratTugas->tanggal_selesai ?? $suratTugas->tanggal_pelaksanaan,
                    'lama_perjalanan_hari' => 1,
                    'instansi_beban' => $sekolah->nama_sekolah,
                    'mata_anggaran' => 'BOSP',
                    'keterangan_lain' => null,
                    'tempat_dikeluarkan' => $sekolah->tempat_dikeluarkan,
                    'tanggal_dikeluarkan' => $suratTugas->tanggal_surat,
                    'tembusan_sppd' => "1. {$sekolah->tembusan_default}\n2. ....................\n3. ....................",
                ]
            );
        }

        LaporanPerjalanan::firstOrCreate(
            ['surat_tugas_id' => $suratTugas->id],
            [
                'dasar_surat' => 'Surat Tugas Kepala '.$sekolah->nama_sekolah,
                'maksud_tujuan' => $suratTugas->maksud,
                'waktu_pelaksanaan' => '18 April 2026',
                'daerah_tujuan' => $suratTugas->tempat,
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
