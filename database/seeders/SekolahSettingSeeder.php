<?php

namespace Database\Seeders;

use App\Models\SekolahSetting;
use Illuminate\Database\Seeder;

class SekolahSettingSeeder extends Seeder
{
    /**
     * Isi pengaturan instansi contoh (satu baris).
     */
    public function run(): void
    {
        SekolahSetting::firstOrCreate(
            ['nama_sekolah' => 'SDN PATUGURAN I REJOSO'],
            [
                'nama_pemda' => 'PEMERINTAH KABUPATEN PASURUAN',
                'nama_dinas' => 'DINAS PENDIDIKAN',
                'alamat' => 'Jl. Raya Patuguran No. 12',
                'email' => 'sdn.patuguran1.rejoso@gmail.com',
                'telepon' => '0343-123456',
                'kecamatan' => 'Rejoso',
                'kabupaten' => 'Pasuruan',
                'kota_penandatanganan' => 'Rejoso',
                'tempat_dikeluarkan' => 'Rejoso',
                'tampilkan_stempel' => false,
                'tampilkan_paraf' => false,
                'tampilkan_lembar_kode' => false,
                'kepala_sekolah_nama' => 'H. M. SAMSUDI, S.Pd., M.M.',
                'kepala_sekolah_nip' => '196512311992031007',
                'bendahara_nama' => null,
                'bendahara_nip' => null,
                'tembusan_default' => 'Kepala Koordinator Pendidikan Kecamatan Rejoso',
                'teks_perhatian_sppd' => 'Perjalanan dinas ini dilaksanakan dengan penuh tanggung jawab '
                    . 'dan semata-mata untuk kepentingan jabatan serta sesuai ketentuan yang berlaku.',
                'tampilkan_gaji_pokok' => false,
                'tampilkan_tingkat_biaya' => false,
            ]
        );
    }
}
