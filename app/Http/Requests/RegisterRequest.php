<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Pendaftaran hanya tersedia selama tabel users masih kosong.
     */
    public function authorize(): bool
    {
        return User::count() === 0;
    }

    /**
     * Aturan validasi pendaftaran akun pertama beserta data sekolah.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],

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
            'nama' => 'nama akun',
            'username' => 'nama pengguna',
            'password' => 'kata sandi',
            'nama_pemda' => 'nama pemda',
            'nama_dinas' => 'nama dinas',
            'nama_sekolah' => 'nama sekolah',
            'alamat' => 'alamat',
            'email' => 'email',
            'telepon' => 'telepon',
            'kecamatan' => 'kecamatan',
            'kabupaten' => 'kabupaten',
            'kota_penandatanganan' => 'kota penandatanganan',
            'tempat_dikeluarkan' => 'tempat dikeluarkan',
            'kepala_sekolah_nama' => 'nama kepala sekolah',
            'kepala_sekolah_nip' => 'NIP kepala sekolah',
            'bendahara_nama' => 'nama bendahara',
            'bendahara_nip' => 'NIP bendahara',
            'tembusan_default' => 'tembusan',
            'teks_perhatian_sppd' => 'teks perhatian SPPD',
        ];
    }

    /**
     * Pesan validasi khusus Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.unique' => 'Nama pengguna sudah digunakan.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
