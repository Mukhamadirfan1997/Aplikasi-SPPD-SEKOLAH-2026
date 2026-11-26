<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SekolahSettingRequest extends FormRequest
{
    /**
     * Akses sudah dilindungi middleware autentikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pengaturan sekolah.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_pemda' => ['required', 'string', 'max:255'],
            'nama_dinas' => ['required', 'string', 'max:255'],
            'nama_sekolah' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'kecamatan' => ['nullable', 'string', 'max:255'],
            'kabupaten' => ['nullable', 'string', 'max:255'],
            'kota_penandatanganan' => ['nullable', 'string', 'max:255'],
            'tempat_dikeluarkan' => ['nullable', 'string', 'max:255'],
            'kepala_sekolah_nama' => ['required', 'string', 'max:255'],
            'kepala_sekolah_nip' => ['nullable', 'string', 'max:30'],
            'bendahara_nama' => ['nullable', 'string', 'max:255'],
            'bendahara_nip' => ['nullable', 'string', 'max:30'],
            'tembusan_default' => ['nullable', 'string'],
            'teks_perhatian_sppd' => ['nullable', 'string'],
            'tampilkan_stempel' => ['boolean'],
            'tampilkan_paraf' => ['boolean'],
            'tampilkan_lembar_kode' => ['boolean'],
            'tampilkan_gaji_pokok' => ['boolean'],
            'tampilkan_tingkat_biaya' => ['boolean'],
        ];
    }

    /**
     * Nama field yang tampil di pesan validasi.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama_pemda' => 'nama pemda',
            'nama_dinas' => 'nama dinas',
            'nama_sekolah' => 'nama sekolah',
            'kepala_sekolah_nama' => 'nama kepala sekolah',
            'kepala_sekolah_nip' => 'NIP kepala sekolah',
        ];
    }
}
