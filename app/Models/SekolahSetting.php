<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SekolahSetting extends Model
{
    /**
     * Nama tabel pengaturan tidak mengikuti aturan jamak Laravel.
     *
     * @var string
     */
    protected $table = 'sekolah_settings';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_pemda',
        'nama_dinas',
        'nama_sekolah',
        'alamat',
        'email',
        'telepon',
        'kecamatan',
        'kabupaten',
        'kota_penandatanganan',
        'tempat_dikeluarkan',
        'logo_path',
        'stempel_path',
        'tampilkan_stempel',
        'tampilkan_paraf',
        'tampilkan_lembar_kode',
        'kepala_sekolah_nama',
        'kepala_sekolah_nip',
        'bendahara_nama',
        'bendahara_nip',
        'tembusan_default',
        'teks_perhatian_sppd',
        'tampilkan_gaji_pokok',
        'tampilkan_tingkat_biaya',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tampilkan_stempel' => 'boolean',
            'tampilkan_paraf' => 'boolean',
            'tampilkan_lembar_kode' => 'boolean',
            'tampilkan_gaji_pokok' => 'boolean',
            'tampilkan_tingkat_biaya' => 'boolean',
        ];
    }
}
