<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use Illuminate\Database\Seeder;

class PegawaiSeeder extends Seeder
{
    /**
     * Isi delapan pegawai contoh untuk uji cetak SPPD.
     */
    public function run(): void
    {
        $pegawai = [
            ['nama' => 'Drs. A. SUPARDI, M.Pd.', 'nip' => '197501012003111003', 'pangkat_golongan' => 'Penata Muda Tk. I, III/b', 'jabatan' => 'Guru', 'gaji_pokok' => 3250000, 'tingkat_biaya' => 'III'],
            ['nama' => 'SITI RAHMAWATI, S.Pd.', 'nip' => '198203042006042012', 'pangkat_golongan' => 'Penata Muda, III/a', 'jabatan' => 'Guru', 'gaji_pokok' => 2950000, 'tingkat_biaya' => 'III'],
            ['nama' => 'MOH. ALI, S.Pd.I.', 'nip' => '197909152005011008', 'pangkat_golongan' => 'Penata Muda Tk. I, III/b', 'jabatan' => 'Guru PAI', 'gaji_pokok' => 3250000, 'tingkat_biaya' => 'III'],
            ['nama' => 'DEWI SARTIKA, S.Pd.', 'nip' => '198607232010012019', 'pangkat_golongan' => 'Penata Muda, III/a', 'jabatan' => 'Guru Kelas', 'gaji_pokok' => 2950000, 'tingkat_biaya' => 'III'],
            ['nama' => 'HENDRA WIJAYA, S.Pd.', 'nip' => '198011052007121004', 'pangkat_golongan' => 'Penata Muda Tk. I, III/b', 'jabatan' => 'Guru PJOK', 'gaji_pokok' => 3250000, 'tingkat_biaya' => 'III'],
            ['nama' => 'NUR HIDAYAH, S.Pd.', 'nip' => '199002142012032007', 'pangkat_golongan' => 'Penata Muda, III/a', 'jabatan' => 'Guru Kelas', 'gaji_pokok' => 2950000, 'tingkat_biaya' => 'III'],
            ['nama' => 'AGUS PRASETYO, S.Pd.', 'nip' => '197703192004031011', 'pangkat_golongan' => 'Penata, III/c', 'jabatan' => 'Guru', 'gaji_pokok' => 3600000, 'tingkat_biaya' => 'III'],
            ['nama' => 'RINA WULANDARI, S.Pd.', 'nip' => '198512062009022015', 'pangkat_golongan' => 'Penata Muda, III/a', 'jabatan' => 'Guru Kelas', 'gaji_pokok' => 2950000, 'tingkat_biaya' => 'III'],
        ];

        foreach ($pegawai as $data) {
            Pegawai::firstOrCreate(['nip' => $data['nip']], $data + ['aktif' => true]);
        }
    }
}
