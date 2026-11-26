<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PegawaiRequest extends FormRequest
{
    /**
     * Akses sudah dilindungi middleware autentikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi data pegawai.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'pangkat_golongan' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'gaji_pokok' => ['nullable', 'numeric', 'min:0'],
            'tingkat_biaya' => ['nullable', 'string', 'max:50'],
            'aktif' => ['boolean'],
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
            'nama' => 'nama pegawai',
            'nip' => 'NIP',
            'pangkat_golongan' => 'pangkat/golongan',
            'jabatan' => 'jabatan',
            'gaji_pokok' => 'gaji pokok',
            'tingkat_biaya' => 'tingkat biaya',
            'aktif' => 'status aktif',
        ];
    }
}
