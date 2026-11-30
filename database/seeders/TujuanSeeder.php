<?php

namespace Database\Seeders;

use App\Models\Tujuan;
use Illuminate\Database\Seeder;

class TujuanSeeder extends Seeder
{
    /**
     * Isi master Tempat Tujuan contoh.
     */
    public function run(): void
    {
        $daftar = [
            [
                'nama_tempat' => 'Kantor Kecamatan Rejoso',
                'alamat' => 'Jl. Raya Rejoso No. 1',
                'pejabat_nama' => 'CAMAT REJOSO',
                'pejabat_nip' => '197001011998031002',
                'pejabat_jabatan' => 'Camat',
            ],
            [
                'nama_tempat' => 'SMP Negeri 1 Rejoso',
                'alamat' => 'Jl. Pendidikan No. 8, Rejoso',
                'pejabat_nama' => 'KEPALA SMP NEGERI 1 REJOSO',
                'pejabat_nip' => '197505102000031004',
                'pejabat_jabatan' => 'Kepala Sekolah',
            ],
        ];

        foreach ($daftar as $data) {
            Tujuan::updateOrCreate(
                ['nama_tempat' => $data['nama_tempat']],
                $data + ['aktif' => true],
            );
        }
    }
}
