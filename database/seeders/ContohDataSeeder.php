<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data contoh untuk menguji tampilan cetak.
 * Jalankan manual: php artisan db:seed --class=ContohDataSeeder
 */
class ContohDataSeeder extends Seeder
{
    /**
     * Isi pengaturan sekolah, pegawai, satu surat tugas, SPPD, dan laporan.
     */
    public function run(): void
    {
        $this->call([
            SekolahSettingSeeder::class,
            PegawaiSeeder::class,
            TujuanSeeder::class,
            SuratTugasSeeder::class,
        ]);
    }
}
